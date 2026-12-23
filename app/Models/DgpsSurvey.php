<?php

namespace App\Models;

use App\Models\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DgpsSurvey extends Model
{
    use \App\Models\Traits\HasApplicationCustomer;
    use HasFactory, SoftDeletes, BelongsToBranch;

    protected $table = 'dgps_surveys';

    protected $fillable = [
        'survey_no',
        'field_book_no',
        'customer_id',
        'lease_application_id',
        'mining_application_id',
        'environment_project_id',
        'ec_certificate_id',
        'lease_area_ha',
        'surveyed_area_ha',
        'area_discrepancy_ha',
        'location',
        'survey_date',
        'surveyor_user_id',
        'survey_team_notes',
        'instrument_model',
        'instrument_serial_no',
        'survey_status',
        'report_status',
        'gtm_report_file',
        'autocad_dwg_file',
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
        'survey_date'         => 'date',
        'lease_area_ha'       => 'string',
        'surveyed_area_ha'    => 'string',
        'area_discrepancy_ha' => 'string',
        'product_value'       => 'decimal:2',
        'paid_amount'         => 'decimal:2',
        'pending_amount'      => 'decimal:2',
        'waived_amount'       => 'decimal:2',
        'waived_at'           => 'datetime',
    ];

    /** Wizard not finished yet (saved with "Save Draft", or moved here from EC). */
    public function isDraft(): bool
    {
        return $this->survey_status === 'draft';
    }

    /** Completed records are locked for staff; only a Super Admin can correct them. */
    public function isCompleted(): bool
    {
        return $this->survey_status === 'completed';
    }

    public function isFree(): bool
    {
        return $this->payment_status === 'free';
    }

    public function waivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    /** public/uploads/dgps/{survey no} */
    public function uploadDir(): string
    {
        return 'uploads/dgps/' . (preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $this->survey_no) ?: 'draft');
    }

    public function getLeaseAreaNumericAttribute(): ?float
    {
        if (empty($this->lease_area_ha)) return null;
        $val = trim((string)$this->lease_area_ha);
        $parts = explode('.', $val);
        if (count($parts) === 3 && is_numeric($parts[0])) {
            return round((float)$parts[0] + ((float)($parts[1] ?? 0) / 100) + ((float)($parts[2] ?? 0) / 10000), 4);
        }
        return is_numeric($val) ? (float)$val : null;
    }

    public function handlers(): HasMany
    {
        return $this->hasMany(ApplicationHandler::class, 'application_id')->where('application_type', 'dgps')->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ApplicationPayment::class, 'application_id')->where('application_type', 'dgps');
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

    public function environmentProject(): BelongsTo
    {
        return $this->belongsTo(EnvironmentProject::class, 'environment_project_id');
    }

    public function ecCertificate(): BelongsTo
    {
        return $this->belongsTo(EcCertificate::class, 'ec_certificate_id');
    }

    public function surveyor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'surveyor_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function points(): HasMany
    {
        return $this->hasMany(DgpsPoint::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DgpsDocument::class);
    }

    public function masterProject(): BelongsTo
    {
        return $this->belongsTo(MasterProject::class, 'master_project_id');
    }

    /** Drone survey created from this DGPS survey (DGPS -> Drone move). */
    public function droneSurvey(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DroneSurvey::class, 'dgps_survey_id')->latestOfMany();
    }

    /**
     * Mandatory documents missing an uploaded file for this DGPS survey.
     */
    public function missingMandatoryDocuments()
    {
        return $this->documents()
            ->where('is_mandatory', true)
            ->whereNull('file_path')
            ->get();
    }
}
