<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoalAccountsItem extends Model
{
    protected $table = 'goal_accounts_items';

    protected $fillable = [
        'goal_loan_case_id', 'goal_disbursement_id', 'status',
        'bank_invoice_status', 'company_invoice_status', 'payin_status',
        'payout_request_status', 'referral_pct', 'referral_name', 'referral_note', 'payout_request_note',
        'payout_requested_at', 'payout_requested_by', 'payout_released_at', 'payout_released_by',
        'bank_invoice_number', 'bank_invoice_date', 'bank_invoice_path', 'bank_loan_amount',
        'payin_pct_verified', 'gst_pct', 'gst_amount',
        'invoice_taxable_amount', 'invoice_total_amount',
        'bank_invoice_verified_at', 'bank_invoice_verified_by',
        'company_invoice_number', 'company_invoice_date', 'company_invoice_path',
        'company_invoice_sent_at', 'company_invoice_sent_by', 'company_invoice_to',
        'company_invoice_delivery_status', 'workspace_meta',
        'report_number', 'report_date', 'report_document_path', 'remarks',
        'submitted_by', 'submitted_for_approval_at',
        'updated_by', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'report_date' => 'date',
        'bank_invoice_date' => 'date',
        'company_invoice_date' => 'date',
        'bank_loan_amount' => 'decimal:2',
        'payin_pct_verified' => 'decimal:4',
        'gst_pct' => 'decimal:4',
        'gst_amount' => 'decimal:2',
        'invoice_taxable_amount' => 'decimal:2',
        'invoice_total_amount' => 'decimal:2',
        'referral_pct' => 'decimal:4',
        'bank_invoice_verified_at' => 'datetime',
        'company_invoice_sent_at' => 'datetime',
        'payout_requested_at' => 'datetime',
        'payout_released_at' => 'datetime',
        'submitted_for_approval_at' => 'datetime',
        'approved_at' => 'datetime',
        'workspace_meta' => 'array',
    ];

    public function loanCase()
    {
        return $this->belongsTo(GoalLoanCase::class, 'goal_loan_case_id');
    }

    public function disbursement()
    {
        return $this->belongsTo(GoalDisbursement::class, 'goal_disbursement_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function bankInvoiceVerifier()
    {
        return $this->belongsTo(User::class, 'bank_invoice_verified_by');
    }

    public function companyInvoiceSender()
    {
        return $this->belongsTo(User::class, 'company_invoice_sent_by');
    }

    public function payoutRequester()
    {
        return $this->belongsTo(User::class, 'payout_requested_by');
    }

    public function payoutReleaser()
    {
        return $this->belongsTo(User::class, 'payout_released_by');
    }

    public function payinCompleted(): bool
    {
        return $this->payin_status === 'Completed';
    }

    public function payoutRequestAwaitingBm(): bool
    {
        return $this->payinCompleted() && ! $this->payoutRequestRaised();
    }

    public function payoutRequestRaised(): bool
    {
        return in_array((string) $this->payout_request_status, ['Requested', 'Released'], true);
    }

    public function payoutRequestReleased(): bool
    {
        return $this->payout_request_status === 'Released';
    }

    public function payout()
    {
        return $this->hasOne(GoalPayout::class, 'goal_disbursement_id', 'goal_disbursement_id');
    }

    public function payinReceipts()
    {
        return $this->hasMany(GoalAccountsPayinReceipt::class, 'goal_accounts_item_id');
    }

    public function hasReportNumber(): bool
    {
        return filled($this->report_number);
    }

    public function isApproved(): bool
    {
        return $this->status === 'Approved' && $this->hasReportNumber();
    }

    public function bankInvoiceReceived(): bool
    {
        return $this->bank_invoice_status === 'Received' && filled($this->bank_invoice_number);
    }

    public function companyInvoiceSent(): bool
    {
        return $this->company_invoice_status === 'Sent';
    }

    public function displayPayoutStatus(): string
    {
        return match ($this->payout?->status) {
            'Paid' => 'Completed',
            'Eligible', 'Processing' => 'Processing',
            default => 'Pending',
        };
    }
}
