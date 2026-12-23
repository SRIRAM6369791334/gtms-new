<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// These are local, descriptive fields only. Never pass correction data through
// intake wizards, which also update customers, billing and downstream stages.
final class CorrectionFields
{
    private const FIELDS = [
        'lease' => ['taluk', 'village', 'contact_person', 'contact_mobile', 'secondary_contact_person', 'secondary_contact_mobile'],
        'mining' => ['taluk', 'village', 'survey_numbers_text', 'rqp_name', 'rqp_reg_no', 'stockyard_customer_name', 'stockyard_mineral_name'],
        'environment' => ['project_name', 'location', 'taluk', 'village', 'survey_numbers', 'contact_name', 'contact_phone', 'contact_email', 'secondary_contact_person', 'secondary_phone'],
        'ppt' => ['project_name', 'taluk_village', 'rqp_attending', 'company_rep_attending', 'rep_mobile', 'rep_secondary_mobile'],
        'ec_certificate' => ['applicant_name', 'parivesh_app_no', 'recipient_email', 'recipient_phone', 'communication_note', 'conditions_summary'],
        'ec_compliance' => ['project_name', 'taluk_village', 'primary_contact_person', 'primary_phone', 'secondary_contact_person', 'secondary_phone', 'nabl_lab_name', 'nabl_certificate_no', 'parivesh_app_no', 'parivesh_acknowledgement_no'],
        'dgps' => ['field_book_no', 'location', 'survey_team_notes', 'instrument_model', 'instrument_serial_no'],
        'drone' => ['location', 'drone_pilot_name', 'pilot_rpc_no', 'drone_uin_no', 'drone_model'],
        'nabet' => ['organization_name', 'accreditation_ref', 'headquarters_location'],
    ];

    public array $fields = [];

    public function __construct(private string $module, private Model $record)
    {
        foreach (self::FIELDS[$module] as $key) {
            $type = match (true) {
                str_ends_with($key, 'email') => 'email',
                str_contains($key, 'phone'),str_contains($key, 'mobile') => 'tel',
                in_array($key, ['location', 'survey_numbers_text', 'survey_numbers', 'communication_note', 'conditions_summary', 'survey_team_notes']) => 'textarea',
                default => 'text',
            };
            $max = match (true) {
                $type === 'tel' => str_contains($key, 'mobile') && $key !== 'rep_secondary_mobile' ? 15 : 20,
                $module === 'environment' && $type === 'textarea' => 1000,
                $type === 'textarea' => 5000,
                $key === 'accreditation_ref' => 120,
                str_ends_with($key, '_no'),str_starts_with($key, 'instrument_'), $key === 'drone_model' => 100,
                default => 255,
            };
            $label = ['survey_numbers_text' => 'Survey numbers', 'rqp_reg_no' => 'RQP registration number', 'rqp_name' => 'RQP name'][$key] ?? Str::headline($key);
            $this->add($key, $label, $record->getRawOriginal($key), $max, $type);
        }
        if ($module === 'lease') {
            // Child IDs come only from the locked parent, never from the request.
            $surveys = $record->surveyNumbers()->orderBy('id')->lockForUpdate()->get();
            foreach ($surveys as $i => $row) {
                $this->add('survey_'.$row->id, 'Survey number '.($i + 1), $row->survey_no, 100);
            }
            if ($surveys->isEmpty()) {
                $this->add('survey_new', 'Survey number', null, 100);
            }
            foreach ($record->landParcels()->lockForUpdate()->get() as $i => $row) {
                $this->add('parcel_'.$row->id, 'Parcel '.($i + 1).' survey number · '.$row->village, $row->survey_number, 255);
            }
        }
    }

    private function add(string $key, string $label, ?string $value, int $max, string $type = 'text'): void
    {
        $this->fields[$key] = compact('label', 'value', 'max', 'type');
    }

    public function fingerprint(): string
    {
        return hash('sha256', json_encode([$this->record->getRawOriginal('updated_at'), $this->fields], JSON_THROW_ON_ERROR));
    }

    public function validate(array $input, bool $draft): array
    {
        $rules = [];
        foreach ($input as $key => $value) {
            if (! isset($this->fields[$key])) {
                throw ValidationException::withMessages(['fields' => 'This field cannot be corrected.']);
            }
            $field = $this->fields[$key];
            $r = ['nullable', 'string', 'max:'.$field['max'], 'not_regex:/[<>]/u'];
            if (! $draft) {
                if (filled($field['value']) || in_array($key, ['applicant_name', 'organization_name']) || ($this->module === 'ec_compliance' && $key === 'project_name')) {
                    $r[] = 'required';
                }
                if ($field['type'] === 'email') {
                    $r[] = 'email';
                }
                if ($field['type'] === 'tel') {
                    $r[] = 'regex:/^[6-9][0-9]{9}$/';
                }
            }
            $rules[$key] = $r;
        }

        $validated = validator($input, $rules, [], array_map(fn ($field) => $field['label'], $this->fields))->validate();
        if (! $draft) {
            foreach (['contact_mobile' => 'secondary_contact_mobile', 'contact_phone' => 'secondary_phone',
                'primary_phone' => 'secondary_phone', 'rep_mobile' => 'rep_secondary_mobile'] as $primary => $secondary) {
                if (! isset($this->fields[$primary]) || ! array_intersect([$primary, $secondary], array_keys($validated))) {
                    continue;
                }
                $phones = $validated + array_map(fn ($field) => $field['value'], $this->fields);
                if (filled($phones[$primary]) && $phones[$primary] === $phones[$secondary]) {
                    throw ValidationException::withMessages([$secondary => 'Primary and secondary phone numbers must be different.']);
                }
            }
        }

        return $validated;
    }

    public function apply(array $values): array
    {
        $updates = $changes = [];
        foreach ($values as $key => $value) {
            $field = $this->fields[$key];
            if ($field['value'] === $value) {
                continue;
            }
            $changes[$key] = ['label' => $field['label'], 'before' => $field['value'], 'after' => $value];
            if (in_array($key, self::FIELDS[$this->module], true)) {
                $updates[$key] = $value;
            } elseif ($key === 'survey_new') {
                $this->record->surveyNumbers()->create(['survey_no' => $value]);
            } elseif (str_starts_with($key, 'survey_')) {
                $this->record->surveyNumbers()->whereKey(substr($key, 7))->update(['survey_no' => $value]);
            } else {
                $this->record->landParcels()->whereKey(substr($key, 7))->update(['survey_number' => $value]);
            }
        }
        if (! $changes) {
            throw ValidationException::withMessages(['fields' => 'Change at least one field before submitting.']);
        }
        DB::table($this->record->getTable())->where('id', $this->record->id)->update($updates + ['updated_at' => now()]);

        return $changes;
    }
}
