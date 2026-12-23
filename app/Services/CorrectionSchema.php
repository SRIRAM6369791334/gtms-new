<?php

namespace App\Services;

use App\Models\Nabet\NabetApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Application input only. Never derive writable columns from a request or fillable. */
final class CorrectionSchema
{
    public const MAIN = [
        'lease' => 'applicant_type_id category_id other_category_rule district_id taluk village site_details area_extent_ha lease_period_years lease_period start_date end_date contact_person contact_mobile secondary_contact_person secondary_contact_mobile go_number go_date',
        'mining' => 'nature_of_work_id other_nature_of_work_name plan_type_id applicant_type_id district_id taluk village survey_numbers_text area_extent_ha validity_years validity_unit lease_period start_date end_date rqp_name rqp_reg_no safety_distance_meters stockyard_customer_name stockyard_mineral_name approval_order_no approval_date',
        'environment' => 'project_name district_id location taluk village survey_numbers area_extent_ha mineral_id other_mineral_name lease_tenure_value lease_tenure_unit approved_mining_plan_no go_number contact_name contact_phone contact_email secondary_contact_person secondary_phone parivesh_email parivesh_password email_password public_hearing_date',
        'ppt' => 'project_name district_id taluk_village mineral_id other_mineral_name rqp_attending company_rep_attending rep_mobile rep_secondary_mobile parivesh_email parivesh_password email_password',
        'ec_certificate' => 'ec_ref_no applicant_name parivesh_app_no parivesh_email parivesh_password email_password issue_date validity_years communication_type recipient_email recipient_phone communication_note conditions_summary',
        'ec_compliance' => 'project_name district_id taluk_village mineral_id other_mineral_name primary_contact_person primary_phone secondary_contact_person secondary_phone compliance_period compliance_year submission_due_date submission_date parivesh_uploaded_date monitoring_date nabl_lab_name nabl_certificate_no parivesh_app_no parivesh_acknowledgement_no',
        'dgps' => 'field_book_no location survey_date lease_area_ha surveyed_area_ha area_discrepancy_ha survey_team_notes instrument_model instrument_serial_no',
        'drone' => 'location lease_area flight_date drone_pilot_name pilot_rpc_no drone_uin_no drone_model altitude_meters gsd_cm_px',
        'nabet' => 'category_code organization_name accreditation_ref headquarters_location organization_details_html',
    ];

    public const CUSTOMER = 'customer_name company_name mimas_no mimas_number mimas_status mobile_num secondary_contact_person secondary_mobile_num email parivesh_email address pan aadhaar_no gstin applicant_type_id district_id mineral_id area';

    public const PARCEL = 'district_id taluk village survey_number patta land_type lease_year hectares';

    public const FLIGHT = 'flight_date drone_pilot_name pilot_rpc_no drone_uin_no drone_model altitude_meters gsd_cm_px';

    public const ROWS = [
        'lease' => [
            'mimas_credentials' => ['MIMAS', 'user_id password email contact_number mimas_ack_no ack_date'],
            'lease_survey_numbers' => ['Survey', 'survey_no extent_ha classification pattadar_name'],
            'lease_application_land_parcels' => ['Land parcel', self::PARCEL],
        ],
        'mining' => [
            'mining_boundary_points' => ['Boundary point', 'pillar_id latitude longitude elevation remarks'],
            'mining_production_schedules' => ['Production', 'year_number production_target waste_removal'],
        ],
        'ppt' => [
            'ppt_application_land_parcels' => ['Land parcel', self::PARCEL],
            'ppt_agendas' => ['Agenda', 'committee_type meeting_no item_no meeting_date'],
        ],
        'dgps' => ['dgps_points' => ['Survey point', 'pillar_no latitude longitude elevation']],
        'drone' => [
            'drone_survey_flights' => ['Flight', self::FLIGHT],
            'drone_survey_extractions' => ['Material', 'material_type mineral_name volume_cbm bulk_density'],
        ],
        'nabet' => [
            'nabet_employees' => ['Employee', 'employee_name designation'],
            'nabet_assessment_records' => ['Assessment', 'label remarks'],
            'nabet_nc_records' => ['Non-conformity', 'nc_code title description raised_date replied_date verified_date'],
        ],
    ];

    private const LOOKUPS = [
        'district_id' => 'districts', 'category_id' => 'lease_categories', 'mineral_id' => 'minerals', 'mineral_ids' => 'minerals',
        'applicant_type_id' => 'applicant_types', 'plan_type_id' => 'plan_types', 'nature_of_work_id' => 'nature_of_works',
    ];

    private const CHOICES = [
        'communication_type' => ['Grant', 'Rejection', 'ToR'], 'compliance_period' => ['April - September', 'October - March'],
        'lease_tenure_unit' => ['years', 'months', 'days'], 'validity_unit' => ['years', 'months'],
        'committee_type' => ['SEAC', 'SEIAA'], 'material_type' => ['extracted', 'dumped'],
    ];

    private array $choices = [];

    public function __construct(private string $module) {}

    public function field(string $column, ?string $value): array
    {
        $options = [];
        if (isset(self::LOOKUPS[$column])) {
            $table = self::LOOKUPS[$column];
            $options = $this->choices[$table] ??= DB::table($table)->where('status', 1)->orderBy('name')->orderBy('id')->pluck('name', 'id')->all();
        } elseif ($column === 'category_code') {
            $options = NabetApplication::CATEGORIES;
        } elseif (isset(self::CHOICES[$column])) {
            $options = array_combine(self::CHOICES[$column], self::CHOICES[$column]);
        }
        $type = match (true) {
            $column === 'mineral_ids' => 'multiple',
            isset(self::LOOKUPS[$column]) || isset(self::CHOICES[$column]) || $column === 'category_code' => 'select',
            str_ends_with($column, 'password') => 'password',
            str_ends_with($column, 'email') => 'email',
            str_ends_with($column, '_date') => 'date',
            str_contains($column, 'phone'),str_contains($column, 'mobile'),$column === 'contact_number' => 'tel',
            in_array($column, ['organization_details_html', 'site_details']) => 'html',
            in_array($column, ['location', 'address', 'survey_numbers_text', 'survey_numbers', 'communication_note', 'conditions_summary', 'survey_team_notes', 'description', 'remarks', 'notes']) => 'textarea',
            default => 'text',
        };
        $max = match ($column) {
            'pan' => 10,'gstin' => 15,'aadhaar_no' => 20,'compliance_year' => 4,'accreditation_ref','designation' => 120,
            'employee_name' => 150,'label' => 64,'nc_code' => 32,'address','notes' => 500,'communication_note' => 1000,
            'conditions_summary' => 2000,'organization_details_html','site_details' => 60000,
            'area','area_extent_ha','surveyed_area_ha','lease_area_ha','area_discrepancy_ha','lease_area','hectares','mimas_no','pillar_id','pillar_no','meeting_no','item_no','lease_period' => 50,
            'ec_ref_no','parivesh_app_no','approved_mining_plan_no','go_number','parivesh_acknowledgement_no','classification','mimas_number','mimas_status','survey_no','rqp_reg_no','approval_order_no','field_book_no','land_type','nabl_certificate_no','instrument_model','instrument_serial_no','pilot_rpc_no','drone_uin_no','drone_model','mimas_ack_no' => 100,
            default => $type === 'textarea' ? ($this->module === 'environment' ? 1000 : 5000) : 255,
        };
        $label = [
            'mineral_ids' => 'Minerals', 'customer_name' => 'Customer name', 'category_id' => 'Lease category', 'mobile_num' => 'Mobile number',
            'user_id' => 'MIMAS user ID', 'password' => 'New MIMAS password', 'parivesh_password' => 'New PARIVESH password',
            'email_password' => 'New email password', 'organization_details_html' => 'Organization details', 'survey_no' => 'Survey number',
            'rqp_reg_no' => 'RQP registration number', 'rqp_name' => 'RQP name', 'area_extent_ha' => 'Area (ha)',
            'validity_years' => $this->module === 'mining' ? 'Validity period' : 'Validity (years)',
            'aadhaar_no' => 'Aadhaar number', 'pan' => 'PAN', 'gstin' => 'GSTIN', 'mimas_no' => 'MIMAS ID', 'ec_ref_no' => 'EC reference number',
        ][$column] ?? Str::headline(preg_replace('/_id$/', '', $column));
        if ($type === 'password') {
            $value = null;
        }

        return compact('type', 'value', 'column', 'label', 'max', 'options');
    }

    public function rules(array $field, bool $draft): array
    {
        ['column' => $column,'type' => $type,'max' => $max] = $field;
        $rules = ['nullable', 'string', 'max:'.$max];
        if (! in_array($type, ['html', 'password'])) {
            $rules[] = 'not_regex:/[<>]/u';
        }
        if ($type === 'select') {
            $rules[] = Rule::in(array_keys($field['options']));
        }
        if ($draft) {
            return $rules;
        }

        if ($type === 'date') {
            $rules[] = 'date_format:Y-m-d';
        }
        if ($type === 'tel') {
            $rules[] = 'regex:/^[6-9][0-9]{9}$/D';
        }
        if ($type === 'email') {
            $rules[] = 'email';
        }
        if (in_array($column, ['customer_name', 'mobile_num', 'applicant_name', 'organization_name', 'user_id', 'survey_no', 'ec_ref_no', 'issue_date', 'validity_years', 'communication_type', 'compliance_period', 'compliance_year', 'category_code', 'name', 'role', 'employee_name', 'title', 'label', 'nc_code', 'pillar_id', 'pillar_no', 'latitude', 'longitude', 'year_number', 'production_target', 'committee_type', 'meeting_date', 'meeting_no', 'item_no', 'material_type'])
            || ($column === 'project_name' && $this->module === 'ec_compliance')
            || ($column === 'district_id' && in_array($this->module, ['lease', 'ec_compliance', 'ppt']) && filled($field['value']))
            || ($type === 'html' && filled($field['value']))) {
            $rules[] = 'required';
        }
        $extra = match ($column) {
            'pan' => ['regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/D'],
            'aadhaar_no' => ['regex:/^[2-9][0-9]{3}[ -]?[0-9]{4}[ -]?[0-9]{4}$/D'],
            'gstin' => ['regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/D'],
            'compliance_year' => ['regex:/^20\d{2}$/D'],
            'area','area_extent_ha','lease_area','lease_area_ha','surveyed_area_ha','hectares' => ['regex:/^\d+(?:\.\d+){0,2}$/D'],
            'lease_year' => ['digits:4'],
            'lease_period_years' => ['integer', 'between:1,99'],
            'lease_tenure_value' => ['integer', 'between:1,999999'],
            'validity_years' => ['integer', 'between:1,'.($this->module === 'ec_certificate' ? 30 : 999)],
            'year_number' => ['integer', 'between:1,127'],
            'latitude' => ['numeric', 'decimal:0,8', 'between:-90,90'],
            'longitude' => ['numeric', 'decimal:0,8', 'between:-180,180'],
            'elevation' => ['numeric', 'decimal:0,2', 'between:-999999.99,999999.99'],
            'production_target','waste_removal' => ['numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'gsd_cm_px' => ['numeric', 'decimal:0,2', 'between:0,9999.99'],
            'altitude_meters','safety_distance_meters' => ['numeric', 'decimal:0,2', 'between:0,999999.99'],
            'extent_ha','bulk_density' => ['numeric', 'decimal:0,4', 'between:0,999999.9999'],
            'extracted_volume_cbm' => ['numeric', 'decimal:0,2', 'between:0,999999999999.99'],
            'volume_cbm' => ['numeric', 'decimal:0,3', 'between:0,99999999999.999'],
            default => [],
        };
        if (array_intersect(['integer', 'numeric'], $extra)) {
            unset($rules[2]);
        }

        return array_merge($rules,$extra);
    }
}
