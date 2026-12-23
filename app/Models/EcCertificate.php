<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EcCertificate extends Model
{
    use \App\Models\Traits\HasApplicationCustomer;
    use HasFactory, SoftDeletes;

    protected $table = 'ec_certificates';

    protected $fillable = [
        'ec_ref_no',
        'environment_project_id',
        'customer_id',
        'lease_application_id',
        'parivesh_app_no',
        'parivesh_email',
        'parivesh_password',
        'email_password',
        'applicant_name',
        'issue_date',
        'expiry_date',
        'validity_years',
        'communication_type',
        'recipient_email',
        'recipient_phone',
        'communication_note',
        'certificate_file',
        'conditions_summary',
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
        'created_by',
    ];

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /** Completed records are locked for staff; only a Super Admin can correct them. */
    public function isCompleted(): bool
    {
        return !$this->isDraft();
    }

    public function getFilePathAttribute(): ?string
    {
        return $this->certificate_file;
    }

    public function isFree(): bool
    {
        return $this->payment_status === 'free';
    }

    public function waivedByUser(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    protected $casts = [
        'parivesh_password' => \App\Casts\EncryptedOrPlain::class,
        'email_password' => \App\Casts\EncryptedOrPlain::class,
        'issue_date'     => 'date',
        'expiry_date'    => 'date',
        'validity_years' => 'integer',
        'product_value'  => 'decimal:2',
        'paid_amount'    => 'decimal:2',
        'pending_amount' => 'decimal:2',
        'waived_amount'  => 'decimal:2',
        'waived_at'      => 'datetime',
    ];

    public function handlers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ApplicationHandler::class, 'application_id')->where('application_type', 'ec')->orderBy('sort_order');
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ApplicationPayment::class, 'application_id')->where('application_type', 'ec');
    }

    public function environmentProject(): BelongsTo
    {
        return $this->belongsTo(EnvironmentProject::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function leaseApplication(): BelongsTo
    {
        return $this->belongsTo(LeaseApplication::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Extra documents added on wizard step 2. */
    public function documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EcCertificateDocument::class, 'ec_certificate_id')->orderBy('id');
    }

    public function dgpsSurveys(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DgpsSurvey::class, 'ec_certificate_id');
    }

    public function dgpsSurvey(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DgpsSurvey::class, 'ec_certificate_id')->latestOfMany();
    }

    /**
     * Scope for querying certificates expiring within specified days (90, 60, 30 days).
     */
    public function scopeExpiringWithin(Builder $query, int $days = 90): Builder
    {
        return $query->where('status', 'active')
            ->whereBetween('expiry_date', [now(), now()->addDays($days)]);
    }
}
