<?php

namespace App\Models;

use App\Models\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DroneSurvey extends Model
{
    use \App\Models\Traits\HasApplicationCustomer;
    use HasFactory, SoftDeletes, BelongsToBranch;

    protected $table = 'drone_surveys';

    protected $fillable = [
        'survey_no',
        'customer_id',
        'lease_application_id',
        'lease_application_no',
        'mining_application_id',
        'mining_application_no',
        'dgps_survey_id',
        'dgps_survey_no',
        'environment_project_id',
        'ec_certificate_id',
        'lease_area',
        'location',
        'flight_date',
        'drone_pilot_name',
        'pilot_rpc_no',
        'drone_uin_no',
        'drone_model',
        'altitude_meters',
        'gsd_cm_px',
        'extracted_volume_cbm',
        'survey_status',
        'deliverable_files_path',
        'gtms_report_file',
        'product_value',
        'paid_amount',
        'pending_amount',
        'payment_status',
        'payment_remark',
        'payment_notes',
        'waived_amount',
        'waiver_reason',
        'waived_by',
        'waived_at',
        'branch_id',
        'created_by',
        'common_id',
        'master_project_id',
    ];

    protected $casts = [
        'flight_date'          => 'date',
        'lease_area'           => 'string',
        'altitude_meters'      => 'decimal:2',
        'gsd_cm_px'            => 'decimal:2',
        'extracted_volume_cbm' => 'decimal:2',
        'product_value'        => 'decimal:2',
        'paid_amount'          => 'decimal:2',
        'pending_amount'       => 'decimal:2',
        'waived_amount'        => 'decimal:2',
        'waived_at'            => 'datetime',
    ];

    /** Wizard not finished yet (saved with "Save Draft", or moved here from DGPS). */
    public function isDraft(): bool
    {
        return $this->survey_status === 'draft';
    }

    /** Completed records are locked for staff; only a Super Admin can correct them. */
    public function isCompleted(): bool
    {
        return in_array($this->survey_status, ['completed', 'report_signed', 'verified'], true);
    }

    public function isFree(): bool
    {
        return $this->payment_status === 'free';
    }

    public function waivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    public function environmentProject(): BelongsTo
    {
        return $this->belongsTo(EnvironmentProject::class, 'environment_project_id');
    }

    public function ecCertificate(): BelongsTo
    {
        return $this->belongsTo(EcCertificate::class, 'ec_certificate_id');
    }

    public function dgpsSurvey(): BelongsTo
    {
        return $this->belongsTo(DgpsSurvey::class);
    }

    /** Keep generated legacy folders. Free-form references must never become paths. */
    public function uploadDir(): string
    {
        if (preg_match('/\ADRN-[0-9]{4}-[0-9]+\z/', (string) $this->survey_no)) {
            return 'uploads/drone/' . $this->survey_no;
        }

        return 'uploads/drone/by-id/' . $this->getKey();
    }

    public function getLeaseAreaNumericAttribute(): ?float
    {
        if (empty($this->lease_area)) return null;
        $val = trim((string)$this->lease_area);
        $parts = explode('.', $val);
        if (count($parts) === 3 && is_numeric($parts[0])) {
            return round((float)$parts[0] + ((float)($parts[1] ?? 0) / 100) + ((float)($parts[2] ?? 0) / 10000), 4);
        }
        return is_numeric($val) ? (float)$val : null;
    }

    public function handlers(): HasMany
    {
        return $this->hasMany(ApplicationHandler::class, 'application_id')->where('application_type', 'drone')->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ApplicationPayment::class, 'application_id')->where('application_type', 'drone');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function leaseApplication(): BelongsTo
    {
        return $this->belongsTo(LeaseApplication::class);
    }

    public function miningApplication(): BelongsTo
    {
        return $this->belongsTo(MiningApplication::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DroneDocument::class);
    }

    /** Step 3 extracted material rows (mineral, m³, bulk density, MT). */
    public function extractions(): HasMany
    {
        return $this->hasMany(DroneExtraction::class, 'drone_survey_id')
            ->where('material_type', 'extracted')->orderBy('sort_order')->orderBy('id');
    }

    public function dumpedMinerals(): HasMany
    {
        return $this->hasMany(DroneExtraction::class, 'drone_survey_id')
            ->where('material_type', 'dumped')->orderBy('sort_order')->orderBy('id');
    }

    /** Step 2 flights (the first one is also kept in this survey's own columns). */
    public function flights(): HasMany
    {
        return $this->hasMany(DroneFlight::class, 'drone_survey_id')->orderBy('sort_order')->orderBy('id');
    }

    public function masterProject(): BelongsTo
    {
        return $this->belongsTo(MasterProject::class, 'master_project_id');
    }

    /**
     * Mandatory documents missing an uploaded file for this Drone survey.
     */
    public function missingMandatoryDocuments()
    {
        return $this->documents()
            ->where('is_mandatory', true)
            ->whereNull('file_path')
            ->get();
    }
}
