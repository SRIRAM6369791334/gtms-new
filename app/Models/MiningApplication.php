<?php

namespace App\Models;

use App\Models\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MiningApplication extends Model
{
    use \App\Models\Traits\HasApplicationCustomer;
    use HasFactory, SoftDeletes, BelongsToBranch;

    protected $fillable = [
        'common_id',
        'application_no',
        'customer_id',
        'lease_application_id',
        'nature_of_work_id',
        'other_nature_of_work_name',
        'stockyard_customer_name',
        'stockyard_mineral_name',
        'parent_plan_id',
        'applicant_type_id',
        'district_id',
        'mineral_id',
        'other_mineral_name',
        'plan_type_id',
        'taluk',
        'village',
        'survey_numbers_text',
        'area_extent_ha',
        'start_date',
        'end_date',
        'validity_years',
        'validity_unit',
        'stage',
        'current_step',
        'status',
        'rqp_name',
        'rqp_reg_no',
        'safety_distance_meters',
        'assigned_inspector_id',
        'approval_order_no',
        'approval_date',
        'approval_file',
        'kml_file_path',
        'product_value',
        'paid_amount',
        'pending_amount',
        'payment_status',
        'payment_remark',
        'waived_amount',
        'waiver_reason',
        'waived_by',
        'waived_at',
        'branch_id',
        'created_by',
        'status_notes',
        'master_project_id',
        // PPT revision loop
        'revision_ppt_id', 'revision_reason', 'revision_opened_at',
    ];

    protected $casts = [
        'area_extent_ha' => 'string',
        'product_value' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'pending_amount' => 'decimal:2',
        'waived_amount' => 'decimal:2',
        'waived_at' => 'datetime',
        'safety_distance_meters' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'approval_date' => 'date',
        'validity_years' => 'integer',
        'revision_opened_at' => 'datetime',
    ];

    /**
     * Formatted lease tenure label (e.g. "5 Years" or "6 Months").
     */
    public function getValidityDisplayAttribute(): string
    {
        $val = (int) ($this->validity_years ?? 5);
        $unit = ($this->validity_unit ?? 'years') === 'months' ? 'months' : 'years';
        $label = $unit === 'months'
            ? ($val === 1 ? 'Month' : 'Months')
            : ($val === 1 ? 'Year' : 'Years');

        return "{$val} {$label}";
    }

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

    /**
     * Mineral name(s) to show in lists/headers. Stockyard applications use the
     * manually typed mineral; others use the selected master minerals.
     * Null when nothing is set (views supply their own fallback text).
     */
    public function getMineralLabelAttribute(): ?string
    {
        if (strtolower(trim($this->natureOfWork?->name ?? '')) === 'stockyard') {
            return filled($this->stockyard_mineral_name) ? $this->stockyard_mineral_name : null;
        }
        if ($this->minerals && $this->minerals->isNotEmpty()) {
            return $this->minerals->pluck('name')->implode(', ');
        }
        return $this->mineral?->name;
    }

    /**
     * Ready for Approve (6.3) / Reports (6.4): at least one file uploaded, every
     * uploaded file validated (none waiting for review, none flagged), and every
     * mandatory document uploaded. Empty optional slots do not block.
     */
    public function isReadyForApproval(): bool
    {
        $withFile = $this->documents->filter(fn ($d) => filled($d->file_path));
        return $withFile->isNotEmpty()
            && $withFile->every(fn ($d) => $d->status === 'validated')
            && $this->documents->where('status', 'revision_required')->isEmpty()
            && $this->missingMandatoryDocuments()->isEmpty();
    }

    /**
     * Once Stage 6.3 (Approved) or 6.4 (Completed) is reached, document uploads,
     * removals, and Mandatory/Optional changes are locked.
     */
    /**
     * Only a "Mining Plan" (2.1) goes on to Environment Clearance. Every other
     * nature of work (Stockyard, Mine Closure Plan, ...) ends at Mining.
     */
    public function canMoveToEnvironment(): bool
    {
        return strtolower(trim($this->natureOfWork?->name ?? '')) === 'mining plan';
    }

    public function isChecklistLocked(): bool
    {
        // A Super Admin may still correct an approved / completed plan
        return $this->isCompleted() && !\App\Support\CompletedEdit::allowed();
    }

    /** Approved (6.3) or completed (6.4): locked for staff, open to a Super Admin. */
    public function isCompleted(): bool
    {
        return in_array((string) $this->stage, ['6.3', '6.4'], true) || $this->status === 'approved';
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

    public function handlers(): HasMany
    {
        return $this->hasMany(ApplicationHandler::class, 'application_id')->where('application_type', 'mining')->orderBy('sort_order');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function natureOfWork(): BelongsTo
    {
        return $this->belongsTo(NatureOfWork::class);
    }

    public function leaseApplication(): BelongsTo
    {
        return $this->belongsTo(LeaseApplication::class);
    }

    public function parentPlan(): BelongsTo
    {
        return $this->belongsTo(MiningApplication::class, 'parent_plan_id');
    }

    public function revisedPlans(): HasMany
    {
        return $this->hasMany(MiningApplication::class, 'parent_plan_id');
    }

    public function applicantType(): BelongsTo
    {
        return $this->belongsTo(ApplicantType::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function mineral(): BelongsTo
    {
        return $this->belongsTo(Mineral::class);
    }

    public function minerals(): BelongsToMany
    {
        return $this->belongsToMany(Mineral::class, 'mining_application_minerals');
    }

    public function planType(): BelongsTo
    {
        return $this->belongsTo(PlanType::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_inspector_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function boundaryPoints(): HasMany
    {
        return $this->hasMany(MiningBoundaryPoint::class);
    }

    public function productionSchedules(): HasMany
    {
        return $this->hasMany(MiningProductionSchedule::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MiningDocument::class);
    }

    public function environmentProjects(): HasMany
    {
        return $this->hasMany(EnvironmentProject::class);
    }

    public function masterProject(): BelongsTo
    {
        return $this->belongsTo(MasterProject::class, 'master_project_id');
    }

    /** PPT application that sent this record back for revision (open revision), if any. */
    public function revisionPpt(): BelongsTo
    {
        return $this->belongsTo(PptApplication::class, 'revision_ppt_id');
    }

    public function hasOpenRevision(): bool
    {
        return !empty($this->revision_ppt_id);
    }
}
