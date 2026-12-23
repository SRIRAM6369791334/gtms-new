<?php

namespace App\Models;

use App\Models\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class EnvironmentProject extends Model
{
    use \App\Models\Traits\HasApplicationCustomer;
    use HasFactory, SoftDeletes, BelongsToBranch;

    protected $table = 'environment_projects';

    protected $fillable = [
        'report_approved_at',
        'report_approved_by',
        'project_code',
        'customer_id',
        'mining_application_id',
        'lease_application_id',
        'category',
        'sub_category',
        'b1_stage',
        'ppt_stage_1_id',
        'ppt_stage_2_id',
        'project_name',
        'district_id',
        'location',
        'taluk',
        'village',
        'survey_numbers',
        'area_extent_ha',
        'mineral_id',
        'other_mineral_name',
        'lease_tenure_value',
        'lease_tenure_unit',
        'approved_mining_plan_no',
        'go_number',
        'contact_name',
        'secondary_contact_person',
        'contact_phone',
        'secondary_phone',
        'contact_email',
        'parivesh_email',
        'parivesh_password',
        'email_password',
        'public_hearing_date',
        'public_hearing_minutes_file',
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
        'branch_id',
        'created_by',
        'common_id',
        'master_project_id',
        // PPT revision loop
        'revision_ppt_id', 'revision_reason', 'revision_opened_at',
    ];

    public function isFree(): bool
    {
        return $this->payment_status === 'free';
    }

    public function waivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    /**
     * Returns human-readable sub category label.
     * B1/SC1 → 'Sub Category 1 (Site & Mining Documentation)'
     * B1/SC2 → 'Sub Category 2 (EIA & TNPCB Submission)'
     * B2     → null
     */
    public function getSubCategoryLabelAttribute(): ?string
    {
        if ($this->category === 'B1') {
            return match ($this->sub_category) {
                'TOR', 'SC1' => 'TOR — Site & Mining Documentation',
                'EIA', 'ETA', 'SC2' => 'EIA — EIA & TNPCB Submission',
                default => null,
            };
        }
        return null;
    }

    /**
     * Returns the folder names for this project based on category + sub_category.
     * Used to build dynamic folder tab views.
     */
    public function getFolderNamesAttribute(): array
    {
        return self::folderNamesFor($this->category, $this->sub_category);
    }

    /**
     * B2-only signed copies in the Signed Reports folder (hidden from B1).
     * B1 also uses Mining Plan Approved Letter, Approved Mining Plan, 500m Radius Letter and KML.
     */
    public const B2_SIGNED_REPORT_FIELDS = [
        'NABET Certificate',
        'Baseline Studies Report',
        'Hydrogeological Report',
        'VAO Letter',
    ];

    /**
     * Checklist documents a category does not use, although they sit in a
     * folder it shares with another category: category => folder => field names.
     * Keyed by folder because the same name can live in several folders.
     */
    public const EXCLUDED_FIELDS = [
        'B1' => [
            'Documents'      => ['School CER Letter', 'NOC Letters (Revenue / Forest / Panchayat)'],
            'Report'         => [
                'Checklist for Category B2 Appraisal',
                'Baseline Environmental Study Report',
                'Hydrogeological Report & Water Balance',
                'Checklist for Category B1 Appraisal',
            ],
            'Signed Reports' => [
                ...self::B2_SIGNED_REPORT_FIELDS,
                'Checklist for Category B2 Appraisal',
                'Baseline Environmental Study Report',
                'Location Details & Site Description',
                'Hydrogeological Report & Water Balance',
                'Checklist for Category B1 Appraisal',
                'Approval Letter',
            ],
        ],
        'B2' => [
            'Report' => [
                'Request for Terms of Reference (ToR)',
                'Executive Summary',
                'Checklist for Category B1 Appraisal',
            ],
            // B2 Signed Reports shows only the signed-reports checklist (FIELD_ORDER below)
            'Signed Reports' => [
                'Request for Terms of Reference (ToR)',
                'Checklist for Category B1 Appraisal',
                'Upload Signed Reports & Certifications',
                'Location Details & Site Description',
                'Executive Summary',
                'Baseline Environmental Study Report',
                'Hydrogeological Report & Water Balance',
                'Draft Checklist',
                'Approval Letter',
                'Observation & Preparation Sheet',
                'Preparation Sheet',
            ],
        ],
    ];

    /**
     * Display order of a folder's checklist for a category, where it differs from the shared
     * sort_order: category => folder => field names. Names not listed follow, in their own order.
     */
    public const FIELD_ORDER = [
        'B2' => [
            // B2 Signed Reports checklist
            'Signed Reports' => [
                'Work Order',
                'Front Page & Title Sheet',
                'Covering Letter',
                'NABET Certificate',
                'Form-1 Application',
                'Pre-Feasibility Report (PFR)',
                'Baseline Studies Report',
                'Mining Plan Approved Letter',
                'Approved Mining Plan',
                '500m Radius Letter',
                'Hydrogeological Report',
                'VAO Letter',
                'Statutory Undertaking Affidavit',
                'Checklist',
                'Checklist for Category B2 Appraisal',
                'SEAC Defense PPT Presentation',
                'KML',
            ],
        ],
    ];

    /**
     * Document names a category shows in a folder instead of the shared field name
     * (the fields are shared with B1, so the fields themselves keep their names):
     * category => folder => field name => shown name.
     */
    public const FIELD_LABELS = [
        'B2' => [
            // as written on the B2 Signed Reports checklist
            'Signed Reports' => [
                'Work Order'                          => 'Work order',
                'Front Page & Title Sheet'            => 'Front Page',
                'Covering Letter'                     => 'Covering Letter',
                'NABET Certificate'                   => 'NABET Certificate',
                'Form-1 Application'                  => 'Form -1',
                'Pre-Feasibility Report (PFR)'        => 'Pre-feasibility report',
                'Baseline Studies Report'             => 'Baseline studies report',
                'Mining Plan Approved Letter'         => 'Mining Plan Approved Letter',
                'Approved Mining Plan'                => 'Approved Mining Plan',
                '500m Radius Letter'                  => '500m radius letter',
                'Hydrogeological Report'              => 'Hydrogeological report',
                'VAO Letter'                          => 'VAO Letter',
                'Statutory Undertaking Affidavit'     => 'Affidavit',
                'Checklist'                           => 'Checklist',
                'Checklist for Category B2 Appraisal' => 'Checklist B2 Category',
                'SEAC Defense PPT Presentation'       => 'PPT',
                'KML'                                 => 'KML',
            ],
        ],
    ];

    /** The name a checklist field shows under for a category in a folder (its own name when none is set). */
    public static function fieldLabelFor(?string $category, ?string $folderName, string $fieldName): string
    {
        return self::FIELD_LABELS[$category ?: 'B2'][$folderName][$fieldName] ?? $fieldName;
    }

    /**
     * Put a folder's documents (anything with a document_name) in the category's display order.
     * Documents not in the order list keep their own order, after the listed ones.
     * A document matches by its field name or its shown name (FIELD_LABELS).
     */
    public static function sortFolderDocuments(?string $category, ?string $folderName, \Illuminate\Support\Collection $docs): \Illuminate\Support\Collection
    {
        $order = self::FIELD_ORDER[$category ?: 'B2'][$folderName] ?? null;
        if (!$order) {
            return $docs->values();
        }
        $rank = [];
        foreach ($order as $i => $fieldName) {
            $rank[mb_strtolower($fieldName)] = $i;
            $rank[mb_strtolower(self::fieldLabelFor($category, $folderName, $fieldName))] = $i;
        }
        return $docs->values()
            ->map(fn ($doc, $i) => [$rank[mb_strtolower(trim((string) $doc->document_name))] ?? count($rank) + $i, $doc])
            ->sortBy(fn ($pair) => $pair[0])
            ->map(fn ($pair) => $pair[1])
            ->values();
    }

    /** Folders of the Report approval: once the Report is approved its files are copied to Signed Reports. */
    public const REPORT_FOLDER = 'Report';
    public const SIGNED_FOLDER = 'Signed Reports';

    /** Does this project's checklist have both a Report and a Signed Reports folder (B1 ToR / B2)? */
    public function hasReportApproval(): bool
    {
        $names = $this->folder_names;
        return in_array(self::REPORT_FOLDER, $names, true) && in_array(self::SIGNED_FOLDER, $names, true);
    }

    /**
     * Is the "Report Approved?" switch shown (copies the Report files to Signed Reports)?
     * B1 ToR only: B2 uploads its own signed copies.
     */
    public function showsReportApproval(): bool
    {
        return $this->category === 'B1' && $this->hasReportApproval();
    }

    /**
     * Excluded field names per folder name for a category (B2 when none yet).
     */
    public static function excludedFieldsFor(?string $category): array
    {
        return self::EXCLUDED_FIELDS[$category ?: 'B2'] ?? [];
    }

    /**
     * Excluded field names of one folder for a category.
     */
    public static function excludedFieldNamesFor(?string $category, string $folderName): array
    {
        return self::excludedFieldsFor($category)[$folderName] ?? [];
    }

    /**
     * EC folder names for a category / sub category (B2 when none yet).
     */
    public static function folderNamesFor(?string $category, ?string $subCategory = null): array
    {
        if ($category === 'B1' && in_array($subCategory, ['EIA', 'ETA', 'SC2'], true)) {
            return [
                'Documents (ToR Letter)',
                'Baseline Study',
                'Draft (12 Chapters)',
                'TNPCB Draft Submission',
                'Final EIA Report',
                'Uploading File',
            ];
        }
        if ($category === 'B1') {
            return ['Documents', 'Report', 'GIS & Maps', 'Signed Reports', 'PARIVESH Acknowledgements'];
        }
        return [
            'Documents',
            'Site Photographs',
            'Report',
            'GIS & Maps',
            'Signed Reports',
            'PARIVESH Acknowledgements',
        ];
    }

    /**
     * An intake draft (from the EC wizard's Save Draft, or moved from a Mining
     * Plan) is not completed yet: it carries an ENV-DRAFT-* code.
     */
    public function getIsIntakeDraftAttribute(): bool
    {
        return str_starts_with((string) $this->project_code, 'ENV-DRAFT-');
    }

    /**
     * Returns the display badge label for category + sub_category.
     */
    public function getCategoryBadgeAttribute(): string
    {
        if ($this->category === 'B1') {
            $sc = in_array($this->sub_category, ['EIA', 'ETA', 'SC2']) ? 'EIA' : 'TOR';
            return "B1 · {$sc}";
        }
        return 'B2';
    }

    /** Final EC approved (project completed): locked for staff; only a Super Admin can correct it. */
    public function isCompleted(): bool
    {
        return empty($this->revision_ppt_id) && $this->b1_stage === 'completed';
    }

    protected $casts = [
        'report_approved_at' => 'datetime',
        'parivesh_password' => \App\Casts\EncryptedOrPlain::class,
        'email_password' => \App\Casts\EncryptedOrPlain::class,
        'public_hearing_date' => 'date',
        'product_value'       => 'decimal:2',
        'paid_amount'         => 'decimal:2',
        'pending_amount'      => 'decimal:2',
        'waived_amount'       => 'decimal:2',
        'waived_at'           => 'datetime',
        'revision_opened_at' => 'datetime',
    ];

    public function handlers(): HasMany
    {
        return $this->hasMany(ApplicationHandler::class, 'application_id')->where('application_type', 'environment')->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ApplicationPayment::class, 'application_id')->where('application_type', 'environment');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function miningApplication(): BelongsTo
    {
        return $this->belongsTo(MiningApplication::class);
    }

    public function leaseApplication(): BelongsTo
    {
        return $this->belongsTo(LeaseApplication::class);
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

    public function documents(): HasMany
    {
        return $this->hasMany(EnvironmentDocument::class);
    }

    /** Issued certificates only — a wizard draft is not an issued EC. */
    public function ecCertificates(): HasMany
    {
        return $this->hasMany(EcCertificate::class)->where('status', '!=', 'draft');
    }

    public function pptApplications(): HasMany
    {
        return $this->hasMany(PptApplication::class);
    }

    public function pptStage1(): BelongsTo
    {
        return $this->belongsTo(PptApplication::class, 'ppt_stage_1_id');
    }

    public function pptStage2(): BelongsTo
    {
        return $this->belongsTo(PptApplication::class, 'ppt_stage_2_id');
    }

    public function masterProject(): BelongsTo
    {
        return $this->belongsTo(MasterProject::class, 'master_project_id');
    }

    public function dgpsSurveys(): HasMany
    {
        return $this->hasMany(DgpsSurvey::class, 'environment_project_id');
    }

    public function dgpsSurvey(): HasOne
    {
        return $this->hasOne(DgpsSurvey::class, 'environment_project_id')->latestOfMany();
    }

    public function activities()
    {
        return $this->morphMany(ActivityLog::class, 'loggable')->latest();
    }

    public function getTalukNameAttribute(): ?string
    {
        return $this->taluk ?: ($this->miningApplication?->taluk ?: ($this->leaseApplication?->taluk ?: null));
    }

    public function getVillageNameAttribute(): ?string
    {
        return $this->village ?: ($this->miningApplication?->village ?: ($this->leaseApplication?->village ?: null));
    }

    public function getSurveyNumbersListAttribute(): ?string
    {
        if (!empty($this->survey_numbers)) {
            return $this->survey_numbers;
        }
        if ($this->miningApplication && !empty($this->miningApplication->survey_numbers_text)) {
            return $this->miningApplication->survey_numbers_text;
        }
        if ($this->leaseApplication && $this->leaseApplication->surveyNumbers && $this->leaseApplication->surveyNumbers->isNotEmpty()) {
            return $this->leaseApplication->surveyNumbers->pluck('survey_number')->implode(', ');
        }
        return null;
    }

    public function getPrimaryMineralNameAttribute(): string
    {
        if ($this->mineral) {
            return $this->other_mineral_name
                ? ($this->mineral->name . ' (' . $this->other_mineral_name . ')')
                : $this->mineral->name;
        }
        if ($this->miningApplication && $this->miningApplication->mineral) {
            return $this->miningApplication->other_mineral_name
                ? ($this->miningApplication->mineral->name . ' (' . $this->miningApplication->other_mineral_name . ')')
                : $this->miningApplication->mineral->name;
        }
        if ($this->leaseApplication && $this->leaseApplication->mineral) {
            return $this->leaseApplication->other_mineral_name
                ? ($this->leaseApplication->mineral->name . ' (' . $this->leaseApplication->other_mineral_name . ')')
                : $this->leaseApplication->mineral->name;
        }
        return 'Not specified';
    }

    public function getAreaExtentHaDisplayAttribute(): ?string
    {
        return $this->area_extent_ha ?: ($this->miningApplication?->area_extent_ha ?: ($this->leaseApplication?->area_extent_ha ?: null));
    }

    public function getAreaExtentAcresDisplayAttribute(): ?string
    {
        return $this->leaseApplication?->area_extent_acres ?: null;
    }

    public function getApprovedMiningPlanNoAttribute(): ?string
    {
        return ($this->attributes['approved_mining_plan_no'] ?? null) ?: $this->miningApplication?->approval_order_no;
    }

    public function getApprovedMiningPlanDateAttribute()
    {
        return $this->miningApplication?->approval_date;
    }

    public function getGoNumberAttribute(): ?string
    {
        return ($this->attributes['go_number'] ?? null) ?: $this->leaseApplication?->go_number;
    }

    public function getGoDateAttribute()
    {
        return $this->leaseApplication?->go_date;
    }

    public function getLeaseTenureYearsAttribute(): ?int
    {
        if (!empty($this->lease_tenure_value) && ($this->lease_tenure_unit ?? 'years') === 'years') {
            return (int) $this->lease_tenure_value;
        }
        if ($this->miningApplication?->validity_years && ($this->miningApplication->validity_unit ?? 'years') === 'years') {
            return (int) $this->miningApplication->validity_years;
        }
        return $this->leaseApplication?->lease_period_years ?: null;
    }

    public function getLeaseTenureDisplayAttribute(): ?string
    {
        if (!empty($this->lease_tenure_value)) {
            $v = (int) $this->lease_tenure_value;
            $u = strtolower((string) ($this->lease_tenure_unit ?: 'years'));
            $label = match ($u) {
                'days'   => $v === 1 ? 'Day' : 'Days',
                'months' => $v === 1 ? 'Month' : 'Months',
                default  => $v === 1 ? 'Year' : 'Years',
            };
            return "{$v} {$label}";
        }
        if ($this->miningApplication?->validity_years) {
            return $this->miningApplication->validity_display;
        }
        if ($y = $this->leaseApplication?->lease_period_years) {
            $y = (int) $y;
            return $y . ' ' . ($y === 1 ? 'Year' : 'Years');
        }
        return null;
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

    /**
     * Mandatory documents missing an uploaded file for this project.
     */
    public function missingMandatoryDocuments()
    {
        return $this->documents()
            ->with('documentField')
            ->get()
            ->filter(fn ($d) => blank($d->file_path) && $d->isMandatory());
    }

    /**
     * Documents flagged as requiring revision.
     */
    public function flaggedDocuments()
    {
        return $this->documents()
            ->where('status', 'revision_required')
            ->get();
    }

    /**
     * Complete verification readiness:
     * - No missing mandatory documents
     * - No documents flagged for revision
     * - At least one document approved/validated
     */
    public function isReadyForApproval(): bool
    {
        $docs = $this->documents()->with('documentField')->get();
        if ($docs->isEmpty()) {
            return false;
        }

        $hasMissingMandatory = $docs->contains(fn ($d) => blank($d->file_path) && $d->isMandatory());
        if ($hasMissingMandatory) {
            return false;
        }

        $hasFlagged = $docs->contains(fn ($d) => $d->status === 'revision_required');
        if ($hasFlagged) {
            return false;
        }

        return $docs->contains(fn ($d) => in_array($d->status, ['approved', 'validated'], true));
    }
}
