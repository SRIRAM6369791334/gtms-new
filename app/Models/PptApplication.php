<?php

namespace App\Models;

use App\Models\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PptApplication extends Model
{
    use \App\Models\Traits\HasApplicationCustomer;
    use HasFactory, SoftDeletes, BelongsToBranch;

    protected $table = 'ppt_applications';

    protected $fillable = [
        'application_no',
        'customer_id',
        'environment_project_id',
        'presentation_stage',
        'project_name',
        'district_id',
        'taluk_village',
        'mineral_id',
        'other_mineral_name',
        'parivesh_email',
        'parivesh_password',
        'email_password',
        'status',
        'status_notes',
        'product_value',
        'paid_amount',
        'pending_amount',
        'payment_status',
        'payment_remark',
        'waived_amount',
        'waiver_reason',
        'waived_by',
        'waived_at',
        'rqp_attending',
        'company_rep_attending',
        'rep_mobile',
        'rep_secondary_mobile',
        'branch_id',
        'created_by',
        'common_id',
        'master_project_id',
        // PPT revision loop
        'revision_target', 'revision_reason', 'revision_resume_step', 'revision_count', 'revision_sent_at',
    ];

    protected $casts = [
        'parivesh_password' => \App\Casts\EncryptedOrPlain::class,
        'email_password' => \App\Casts\EncryptedOrPlain::class,
        'product_value'  => 'decimal:2',
        'paid_amount'    => 'decimal:2',
        'pending_amount' => 'decimal:2',
        'waived_amount'  => 'decimal:2',
        'waived_at'      => 'datetime',
        'revision_sent_at' => 'datetime',
    ];

    public function isFree(): bool
    {
        return $this->payment_status === 'free';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /** True when this PPT application belongs to a Category B2 EC project. */
    public function isB2Category(): bool
    {
        if ($this->presentation_stage === 'b2_presentation') {
            return true;
        }
        if (strtoupper((string) $this->environmentProject?->category) === 'B2') {
            return true;
        }
        if ($this->master_project_id) {
            return strtoupper((string) EnvironmentProject::where('master_project_id', $this->master_project_id)->value('category')) === 'B2';
        }
        return false;
    }

    /**
     * True when the final statutory document slot should be "Environmental Clearance"
     * (Category B2 and B1 Stage 2 EIA / Final EC), vs "Terms of Reference" (B1 ToR).
     */
    public function usesEnvironmentalClearanceSlot(): bool
    {
        if (in_array($this->presentation_stage, ['b2_presentation', 'final_ec_presentation'], true)) {
            return true;
        }
        return $this->isB2Category();
    }

    /** Completed records are locked for staff; only a Super Admin can correct them. */
    public function isCompleted(): bool
    {
        return in_array(strtolower((string) $this->status), ['approved', 'completed'], true);
    }

    /** Mandatory checklist documents without a file. */
    public function missingMandatoryDocuments()
    {
        return $this->documents->filter(fn ($d) => blank($d->file_path) && $d->isMandatory())->values();
    }

    /**
     * Stage 6.2 done (Mining parity): every mandatory document uploaded, at least
     * one file, and every uploaded file validated (none flagged).
     */
    public function isValidationComplete(): bool
    {
        $withFile = $this->documents->filter(fn ($d) => filled($d->file_path));
        return $withFile->isNotEmpty()
            && $withFile->every(fn ($d) => in_array($d->status, ['validated', 'approved'], true))
            && $this->missingMandatoryDocuments()->isEmpty();
    }

    public function waivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    public function handlers(): HasMany
    {
        return $this->hasMany(ApplicationHandler::class, 'application_id')->where('application_type', 'ppt')->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ApplicationPayment::class, 'application_id')->where('application_type', 'ppt');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function environmentProject(): BelongsTo
    {
        return $this->belongsTo(EnvironmentProject::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function mineral(): BelongsTo
    {
        return $this->belongsTo(Mineral::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function agendas(): HasMany
    {
        return $this->hasMany(PptAgenda::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PptDocument::class);
    }

    /** Step 2 District Jurisdiction rows (district, village, survey no, patta, year, hectares). */
    public function landParcels(): HasMany
    {
        return $this->hasMany(PptLandParcel::class, 'ppt_application_id')->orderBy('sort_order')->orderBy('id');
    }

    public function masterProject(): BelongsTo
    {
        return $this->belongsTo(MasterProject::class, 'master_project_id');
    }

    /** True while the application is with Mining / EC for a revision asked by SEAC / SEIAA. */
    public function isWithRevision(): bool
    {
        return in_array($this->revision_target, ['mining', 'environment'], true);
    }

    public function revisionTargetLabel(): ?string
    {
        return ['mining' => 'Mining Plan', 'environment' => 'Environment Clearance (EC)'][$this->revision_target] ?? null;
    }
}
