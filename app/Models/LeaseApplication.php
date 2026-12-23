<?php

namespace App\Models;

use App\Models\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaseApplication extends Model
{
    use \App\Models\Traits\HasApplicationCustomer;
    use HasFactory, SoftDeletes, BelongsToBranch;

    protected $fillable = [
        'common_id',
        'application_no',
        'customer_id',
        'applicant_type_id',
        'district_id',
        'category_id',
        'other_category_rule',
        'mineral_id',
        'other_mineral_name',
        'taluk',
        'village',
        'site_details',
        'area_extent_ha',
        'area_extent_acres',
        'start_date',
        'end_date',
        'lease_period_years',
        'contact_person',
        'secondary_contact_person',
        'contact_mobile',
        'secondary_contact_mobile',
        'current_step',
        'product_value',
        'paid_amount',
        'pending_amount',
        'payment_status',
        'waived_amount',
        'waiver_reason',
        'payment_remark',
        'waived_by',
        'waived_at',
        'status',
        'go_number',
        'go_date',
        'go_file',
        'rejection_note',
        'assigned_inspector_id',
        'branch_id',
        'created_by',
        'master_project_id',
    ];

    protected $casts = [
        'area_extent_ha' => 'string',
        'product_value' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'pending_amount' => 'decimal:2',
        'waived_amount' => 'decimal:2',
        'waived_at' => 'datetime',
        'start_date' => 'date',
        'end_date' => 'date',
        'go_date' => 'date',
        'current_step' => 'integer',
        'lease_period_years' => 'integer',
    ];

    public function getAreaExtentNumericAttribute(): ?float
    {
        if (empty($this->area_extent_ha)) return null;
        $val = trim($this->area_extent_ha);
        $parts = explode('.', $val);
        if (count($parts) === 3) {
            return round((float)$parts[0] + ((float)$parts[1] / 100) + ((float)$parts[2] / 10000), 4);
        }
        return is_numeric($val) ? (float)$val : null;
    }

    public function handlers(): HasMany
    {
        return $this->hasMany(ApplicationHandler::class, 'application_id')->where('application_type', 'lease')->orderBy('sort_order');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function applicantType(): BelongsTo
    {
        return $this->belongsTo(ApplicantType::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(LeaseCategory::class, 'category_id');
    }

    public function mineral(): BelongsTo
    {
        return $this->belongsTo(Mineral::class);
    }

    public function minerals(): BelongsToMany
    {
        return $this->belongsToMany(Mineral::class, 'lease_application_minerals');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_inspector_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function surveyNumbers(): HasMany
    {
        return $this->hasMany(LeaseSurveyNumber::class);
    }

    /** Step 1 District Jurisdiction rows (district, village, survey no, patta, year, hectares). */
    public function landParcels(): HasMany
    {
        return $this->hasMany(LeaseLandParcel::class, 'lease_application_id')->orderBy('sort_order')->orderBy('id');
    }

    public function mimasCredentials(): HasMany
    {
        return $this->hasMany(MimasCredential::class);
    }

    public function mimasCredential(): HasOne
    {
        return $this->hasOne(MimasCredential::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LeaseDocument::class);
    }

    public function miningApplications(): HasMany
    {
        return $this->hasMany(MiningApplication::class);
    }

    public function environmentProjects(): HasMany
    {
        return $this->hasMany(EnvironmentProject::class);
    }

    public function dgpsSurveys(): HasMany
    {
        return $this->hasMany(DgpsSurvey::class);
    }

    public function droneSurveys(): HasMany
    {
        return $this->hasMany(DroneSurvey::class);
    }

    public function stockpile(): HasOne
    {
        return $this->hasOne(MineralStockpile::class);
    }

    public function masterProject(): BelongsTo
    {
        return $this->belongsTo(MasterProject::class, 'master_project_id');
    }

    /** Fee waived: nothing is chargeable, see waived_amount + waiver_reason. */
    public function isFree(): bool
    {
        return $this->payment_status === 'free';
    }

    public function waivedByUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'waived_by');
    }

    /**
     * Mandatory checklist documents that are not uploaded yet.
     */
    public function missingMandatoryDocuments()
    {
        return $this->documents
            ->filter(fn ($d) => blank($d->file_path) && $d->isMandatory())
            ->values();
    }

    /**
     * Flagged documents that require revision.
     */
    public function flaggedDocuments()
    {
        return $this->documents
            ->filter(fn ($d) => $d->status === 'revision_required')
            ->values();
    }

    /**
     * Stage 6.2 complete / Ready for Approve (6.3):
     * - Every mandatory document uploaded
     * - Every uploaded file validated (none waiting for review, none flagged for revision)
     * - No documents marked revision_required
     * Empty optional slots do not block.
     */
    public function isValidationComplete(): bool
    {
        if ($this->documents->isEmpty()) {
            return true;
        }

        $withFile = $this->documents->filter(fn ($d) => filled($d->file_path));
        return $withFile->isNotEmpty()
            && $withFile->every(fn ($d) => in_array($d->status, ['validated', 'approved'], true))
            && $this->flaggedDocuments()->isEmpty()
            && $this->missingMandatoryDocuments()->isEmpty();
    }

    /**
     * "Village, Taluk, District" of the land, for the survey wizards' location autofill.
     * Uses the main (first) land parcel row — the District Jurisdiction table on the
     * dossier; older applications without parcel rows fall back to the application's
     * own village / taluk / district. Eager-load landParcels.district and district.
     */
    public function surveyLocationLabel(): string
    {
        $main = $this->landParcels->first();
        $parts = $main
            ? [$main->village, $main->taluk, $main->district?->name ?? $this->district?->name]
            : [$this->village, $this->taluk, $this->district?->name];

        return implode(', ', array_values(array_unique(array_filter(array_map(fn ($v) => trim((string) $v), $parts)))));
    }
}
