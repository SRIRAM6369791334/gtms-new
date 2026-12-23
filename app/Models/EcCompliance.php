<?php

namespace App\Models;

use App\Models\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EcCompliance extends Model
{
    use \App\Models\Traits\HasApplicationCustomer;
    use HasFactory, SoftDeletes, BelongsToBranch;

    protected $table = 'ec_compliances';

    protected $fillable = [
        'compliance_no',
        'customer_id',
        'primary_contact_person',
        'primary_phone',
        'secondary_contact_person',
        'secondary_phone',
        'environment_project_id',
        'environment_project_name',
        'ec_certificate_id',
        'ec_certificate_file',
        'ec_certificate_name',
        'project_name',
        'district_id',
        'taluk_village',
        'mineral_id',
        'other_mineral_name',
        'compliance_period',
        'compliance_year',
        'submission_due_date',
        'submission_date',
        'parivesh_app_no',
        'parivesh_acknowledgement_no',
        'parivesh_uploaded_date',
        'nabl_lab_name',
        'nabl_certificate_no',
        'monitoring_date',
        'status',
        'status_notes',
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
    ];

    protected $casts = [
        'submission_due_date'    => 'date',
        'submission_date'        => 'date',
        'parivesh_uploaded_date' => 'date',
        'monitoring_date'        => 'date',
        'product_value'          => 'decimal:2',
        'paid_amount'            => 'decimal:2',
        'pending_amount'         => 'decimal:2',
        'waived_amount'          => 'decimal:2',
        'waived_at'              => 'datetime',
    ];

    /** Wizard not finished yet (saved with "Save Draft"). */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /** Completed records are locked for staff; only a Super Admin can correct them. */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFree(): bool
    {
        return $this->payment_status === 'free';
    }

    public function waivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    /** public/uploads/ec_compliance/{compliance no} */
    public function uploadDir(): string
    {
        return 'uploads/ec_compliance/' . (preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $this->compliance_no) ?: 'draft');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function environmentProject(): BelongsTo
    {
        return $this->belongsTo(EnvironmentProject::class)->withTrashed();
    }

    public function ecCertificate(): BelongsTo
    {
        return $this->belongsTo(EcCertificate::class)->withTrashed();
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function mineral(): BelongsTo
    {
        return $this->belongsTo(Mineral::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EcComplianceDocument::class, 'ec_compliance_id');
    }

    public function handlers(): HasMany
    {
        return $this->hasMany(ApplicationHandler::class, 'application_id')
            ->where('application_type', 'ec_compliance')
            ->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ApplicationPayment::class, 'application_id')
            ->where('application_type', 'ec_compliance');
    }
}
