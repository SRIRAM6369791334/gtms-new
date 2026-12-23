<?php

namespace App\Services;

use App\Models\Nabet\NabetApplication;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CorrectionFields
{
    public array $fields = [];

    public array $groups = [];

    public CorrectionDocuments $documents;

    private CorrectionSchema $schema;

    private array $rows = [];

    private array $sources = [];

    private array $customerChanges = [];

    private array $versions = [];

    public function __construct(private string $module, private Model $record)
    {
        $this->schema = new CorrectionSchema($module);
        $this->documents = new CorrectionDocuments($module, $record);
        $this->versions[] = $record->getRawOriginal();
        $this->columns('Application details', 'main', CorrectionSchema::MAIN[$module], $record->getRawOriginal());
        if ($module !== 'nabet' && $record->customer_id) {
            $master = $record->customer()->withoutTrashed()->lockForUpdate()->first();
            if ($master) {
                $customer = $record->applicationCustomer($master);
                $this->customerChanges = array_diff_assoc($customer->getAttributes(), $master->getAttributes());
                $this->columns('Customer · only this application', 'customer', CorrectionSchema::CUSTOMER, $customer->getAttributes());
            }
        }
        if (in_array($module, ['lease', 'mining'])) {
            $ids = DB::table($module.'_application_minerals')->where($module.'_application_id', $record->id)
                ->orderBy('id')->lockForUpdate()->pluck('mineral_id')->all();
            if (! $ids && $record->mineral_id) {
                $ids[] = $record->mineral_id;
            }
            $this->columns('Application details', 'main', 'mineral_ids other_mineral_name',
                ['mineral_ids' => implode(',', $ids), 'other_mineral_name' => $record->other_mineral_name]);
        }

        // Only server-selected rows belonging to the locked application can be edited.
        foreach (CorrectionSchema::ROWS[$module] ?? [] as $table => [$group,$columns]) {
            $owner = [$record->getForeignKey() => $record->id];
            $query = DB::table($table)->where($owner);
            if (in_array($table, ['nabet_employees', 'nabet_nc_records'])) {
                $query->whereNull('deleted_at');
            }
            if (in_array($table, ['lease_application_land_parcels', 'ppt_application_land_parcels', 'drone_survey_flights', 'drone_survey_extractions'])) {
                $query->orderBy('sort_order');
            }
            $rows = $query->orderBy('id')->lockForUpdate()->get();
            foreach ($rows as $i => $row) {
                $this->row($table, $group.' '.($i + 1), $columns, (array) $row, $owner, $i);
                if ($table === 'ppt_agendas') {
                    $this->documents->agenda($row, $i + 1);
                }
            }
            if ($table === 'drone_survey_extractions' && ! $rows->contains('material_type', 'extracted')) {
                $this->columns('Application details', 'main', 'extracted_volume_cbm', $record->getRawOriginal());
            }
            if (($table === 'lease_survey_numbers' && $rows->isEmpty()) || ($table === 'mimas_credentials' && $rows->isEmpty())) {
                $this->row($table, 'Add '.$group, $columns, [], $owner, $rows->count());
            }
        }
        $this->documents->authorizeAttachments();
        if ($module !== 'nabet') {
            foreach ($record->handlers()->lockForUpdate()->get() as $i => $row) {
                $this->row('application_handlers', 'Handler '.($i + 1), 'name role notes', $row->getRawOriginal(),
                    ['application_type' => $row->application_type, 'application_id' => $record->id], $i);
            }
        }
    }

    private function row(string $table, string $group, string $columns, array $row, array $owner, int $index): void
    {
        $source = $table.'_'.($row['id'] ?? 'new');
        $this->rows[$source] = compact('owner', 'table', 'row', 'index');
        if ($table === 'drone_survey_flights' && $index === 0) {
            // The list uses the first flight's values copied to the survey.
            foreach (explode(' ', $columns) as $column) {
                $this->fields[$column]['value'] = isset($row[$column]) ? (string) $row[$column] : null;
                $this->sources[$column] = $source;
            }

            return;
        }
        $this->columns($group, $source, $columns, $row);
    }

    private function columns(string $group, string $source, string $columns, array $row): void
    {
        foreach (explode(' ', $columns) as $column) {
            $key = match (true) {
                $source === 'main' => $column,
                $column === 'survey_no' => 'survey_'.($row['id'] ?? 'new'),
                $column === 'survey_number' => 'parcel_'.$row['id'],
                default => $source.'_'.$column,
            };
            $this->groups[$group][] = $key;
            $this->sources[$key] = $source;
            $this->fields[$key] = $this->schema->field($column, isset($row[$column]) ? (string) $row[$column] : null) + ['group' => $group];
        }
    }

    public function fingerprint(): string
    {
        return hash('sha256', json_encode([$this->versions, $this->fields, $this->rows, $this->documents->slots], JSON_THROW_ON_ERROR));
    }

    public function validate(array $input, bool $draft): array
    {
        $rules = [];
        foreach ($input as $key => $value) {
            if (! isset($this->fields[$key])) {
                throw ValidationException::withMessages(['fields' => 'This field cannot be corrected.']);
            }
            $field = $this->fields[$key];
            if ($field['type'] === 'password' && ($draft || blank($value))) {
                unset($input[$key]);

                continue;
            }
            if ($field['type'] === 'html' && is_string($value)) {
                $input[$key] = HtmlSanitizer::clean($value);
                if (! $draft && HtmlSanitizer::isBlank($input[$key])) {
                    throw ValidationException::withMessages([$key => 'Enter the details before submitting.']);
                }
            }
            $rules[$key] = $this->schema->rules($field, $draft);
            if ($key === 'ec_ref_no') {
                $rules[$key][] = Rule::unique('ec_certificates', 'ec_ref_no')->ignore($this->record->id);
            }
            if ($key === 'mineral_ids') {
                $ids = is_string($value) ? explode(',', $value) : [];
                if (! $ids || count(array_unique($ids)) !== count($ids) || array_diff($ids, array_keys($field['options']))) {
                    throw ValidationException::withMessages([$key => 'Choose valid minerals from the list.']);
                }
            }
        }
        $values = validator($input, $rules, [], array_map(fn ($field) => $field['label'], $this->fields))->validate();
        if ($draft) {
            return $values;
        }
        $all = $values + array_map(fn ($field) => $field['value'], $this->fields);
        foreach (['contact_mobile' => 'secondary_contact_mobile', 'contact_phone' => 'secondary_phone', 'primary_phone' => 'secondary_phone',
            'rep_mobile' => 'rep_secondary_mobile', 'customer_mobile_num' => 'customer_secondary_mobile_num'] as $primary => $secondary) {
            if (array_intersect([$primary, $secondary], array_keys($values)) && filled($all[$primary] ?? null) && $all[$primary] === ($all[$secondary] ?? null)) {
                throw ValidationException::withMessages([$secondary => 'Primary and secondary phone numbers must be different.']);
            }
        }
        if (array_intersect(['start_date', 'end_date'], array_keys($values)) && filled($all['start_date']) && filled($all['end_date']) && $all['end_date'] < $all['start_date']) {
            throw ValidationException::withMessages(['end_date' => 'End date must be on or after the start date.']);
        }
        if ($this->module === 'mining' && array_intersect(['validity_unit', 'validity_years'], array_keys($values))
            && $all['validity_years'] > ($all['validity_unit'] === 'months' ? 600 : 50)) {
            throw ValidationException::withMessages(['validity_years' => 'Validity is limited to 50 years or 600 months.']);
        }

        return $values;
    }

    public function apply(array $values, array $files, array $newDocument, object $grant): array
    {
        $writes = $changes = [];
        foreach ($values as $key => $value) {
            $field = $this->fields[$key];
            $source = $this->sources[$key];
            if ($field['value'] === $value) {
                continue;
            }
            $secret = $field['type'] === 'password';
            $changes[$key] = ['label' => $field['group'].' / '.$field['label'], 'before' => $secret ? 'Hidden' : $field['value'], 'after' => $secret ? 'Replaced' : $value];
            $writes[$source][$field['column']] = $secret ? Crypt::encryptString($value) : $value;
        }
        $updates = $writes['main'] ?? [];
        if (isset($writes['customer'])) {
            $updates['customer_corrections'] = encrypt(['id' => $this->record->customer_id, 'fields' => $writes['customer'] + $this->customerChanges]);
        }
        if (isset($updates['mineral_ids'])) {
            $ids = explode(',', $updates['mineral_ids']);
            $this->record->minerals()->sync($ids);
            $updates['mineral_id'] = $ids[0];
            unset($updates['mineral_ids']);
        }
        if (isset($updates['category_code'])) {
            $updates['category_name'] = NabetApplication::CATEGORIES[$updates['category_code']];
        }
        if ($this->module === 'lease' && array_key_exists('area_extent_ha', $updates)) {
            $clone = clone $this->record;
            $clone->area_extent_ha = $updates['area_extent_ha'];
            $updates['area_extent_acres'] = $clone->area_extent_numeric ? number_format($clone->area_extent_numeric * 2.47105, 2).' Acres' : null;
        }
        if ($this->module === 'ec_certificate' && (isset($updates['validity_years']) || isset($updates['issue_date']))) {
            $updates['expiry_date'] = Carbon::parse($updates['issue_date'] ?? $this->record->issue_date)
                ->addYears((int) ($updates['validity_years'] ?? $this->record->validity_years))->toDateString();
        }
        $volumes = false;
        foreach ($this->rows as $key => ['table' => $table,'owner' => $owner,'row' => $row,'index' => $index]) {
            if (! isset($writes[$key])) {
                continue;
            }
            $data = $writes[$key];
            if (! $row) {
                $required = $table === 'mimas_credentials' ? ['user_id', 'password'] : ['survey_no'];
                foreach ($required as $name) {
                    if (blank($data[$name] ?? null)) {
                        throw ValidationException::withMessages([$key => 'Complete the new '.($table === 'mimas_credentials' ? 'MIMAS user ID and password.' : 'survey number.')]);
                    }
                }
                DB::table($table)->insert($owner + $data + ['created_at' => now(), 'updated_at' => now()]);

                continue;
            }
            if ($table === 'drone_survey_flights' && $index === 0) {
                $updates += $data;
            }
            if ($table === 'drone_survey_extractions') {
                $volumes = true;
                $merged = $data + $row;
                $data['volume_mt'] = isset($merged['bulk_density'],$merged['volume_cbm']) ? round($merged['volume_cbm'] * $merged['bulk_density'], 3) : null;
                if ($data['volume_mt'] >= 1e13) {
                    throw ValidationException::withMessages([$key => 'Calculated weight exceeds the allowed range.']);
                }
            }
            if (str_ends_with($table, 'land_parcels') && $index === 0) {
                if (isset($data['district_id'])) {
                    $updates['district_id'] = $data['district_id'];
                } elseif (isset($updates['district_id'])) {
                    $data['district_id'] = $updates['district_id'];
                }
            }
            DB::table($table)->where($owner)->where('id', $row['id'])->update($data + ['updated_at' => now()]);
        }
        if (isset($updates['district_id']) && in_array($this->module, ['lease', 'ppt'])) {
            $parcels = DB::table($this->module.'_application_land_parcels')->where($this->record->getForeignKey(), $this->record->id);
            $first = (clone $parcels)->orderBy('sort_order')->orderBy('id')->value('id');
            if ($first) {
                $parcels->where('id', $first)->update(['district_id' => $updates['district_id'], 'updated_at' => now()]);
            }
        }
        if ($volumes) {
            $updates['extracted_volume_cbm'] = round(DB::table('drone_survey_extractions')->where('drone_survey_id', $this->record->id)->where('material_type', 'extracted')->sum('volume_cbm'), 2);
            if ($updates['extracted_volume_cbm'] >= 1e12) {
                throw ValidationException::withMessages(['volume' => 'Total extracted volume exceeds the allowed range.']);
            }
        }
        $changes += $this->documents->apply($files, $newDocument, $grant, $updates);
        if (! $changes) {
            throw ValidationException::withMessages(['fields' => 'Change at least one field before submitting.']);
        }
        // No intake side effects (automatic invoices, payment synchronization, transfers).
        DB::table($this->record->getTable())->where('id',$this->record->id)->update($updates + ['updated_at' => now()]);

        return $changes;
    }
}
