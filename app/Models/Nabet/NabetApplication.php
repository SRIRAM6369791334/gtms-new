<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NabetApplication extends Model
{
    use SoftDeletes;

    protected $table = 'nabet_applications';

    public const CATEGORIES = [
        'EIA' => 'QCI–NABET EIA Consultant Organization',
        'AEA' => 'AEA Category',
    ];

    public const APPLICATION_DOC_CATEGORIES = [
        'resume_ih'       => ['num' => '4.1', 'title' => 'Resume – IH Employee'],
        'resume_emp'      => ['num' => '4.2', 'title' => 'Resume – Empaneled Employee'],
        'certs_appt'      => ['num' => '4.3', 'title' => 'Certificates & Appointment Orders'],
        'personal_resume' => ['num' => '4.4', 'title' => 'Personal Resume'],
        'eia_resume'      => ['num' => '4.5', 'title' => 'EIA Resume'],
        'field_photos'    => ['num' => '4.6', 'title' => 'Field Photos'],
        'field_log'       => ['num' => '4.7', 'title' => 'Field Log Data'],
    ];

    protected $fillable = [
        'application_no',
        'common_id',
        'category_code',
        'category_name',
        'organization_name',
        'accreditation_ref',
        'headquarters_location',
        'organization_details_html',
        'selected_assessment_id',
        'applicable_amount',
        'paid_amount',
        'payment_mode',
        'payment_status',
        'transaction_ref',
        'transaction_date',
        'payment_remarks',
        'current_step',
        'status',
        'declaration_accepted',
        'submitted_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'applicable_amount'    => 'decimal:2',
        'paid_amount'          => 'decimal:2',
        'transaction_date'     => 'date',
        'current_step'         => 'integer',
        'declaration_accepted' => 'boolean',
        'submitted_at'         => 'datetime',
    ];

    public function assessmentRecords(): HasMany
    {
        return $this->hasMany(NabetAssessmentRecord::class, 'nabet_application_id')->orderBy('record_type')->orderBy('serial_number');
    }

    public function raRecords(): HasMany
    {
        return $this->hasMany(NabetAssessmentRecord::class, 'nabet_application_id')->where('record_type', 'RA')->orderBy('serial_number');
    }

    public function saRecords(): HasMany
    {
        return $this->hasMany(NabetAssessmentRecord::class, 'nabet_application_id')->where('record_type', 'SA')->orderBy('serial_number');
    }

    public function selectedAssessment(): BelongsTo
    {
        return $this->belongsTo(NabetAssessmentRecord::class, 'selected_assessment_id');
    }

    public function ncRecords(): HasMany
    {
        return $this->hasMany(NabetNcRecord::class, 'nabet_application_id')->orderByDesc('id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(NabetEmployee::class, 'nabet_application_id')->orderBy('sort_order')->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(NabetDocument::class, 'nabet_application_id');
    }

    public function applicationDocuments(): HasMany
    {
        return $this->hasMany(NabetDocument::class, 'nabet_application_id')->where('section', NabetDocument::SECTION_APPLICATION);
    }

    public function repositoryDocuments(): HasMany
    {
        return $this->hasMany(NabetDocument::class, 'nabet_application_id')->where('section', NabetDocument::SECTION_REPOSITORY);
    }

    public function invoiceDocDocuments(): HasMany
    {
        return $this->hasMany(NabetDocument::class, 'nabet_application_id')->where('section', NabetDocument::SECTION_INVOICE_DOC);
    }

    public function resultCertificates(): HasMany
    {
        return $this->hasMany(NabetDocument::class, 'nabet_application_id')->where('section', NabetDocument::SECTION_RESULT);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(NabetActivityLog::class, 'nabet_application_id')->latest();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(NabetInvoice::class, 'nabet_application_id')->latest();
    }

    public function paymentRecords(): HasMany
    {
        return $this->hasMany(NabetPaymentRecord::class, 'nabet_application_id')->orderBy('transaction_date')->orderBy('id');
    }
}
