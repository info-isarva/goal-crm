<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GoalLoanCase extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'goal_loan_cases';

    protected $fillable = [
        'case_no', 'goal_loan_lead_id', 'goal_party_id', 'goal_org_unit_id', 'owner_id', 'status',
        'customer_name', 'mobile', 'product', 'loan_amount', 'lender_name', 'application_ref',
        'customer_details', 'bm_reco', 'collateral', 'existing_loans', 'branch_mis', 'banking_editors',
        'bank_query', 'bank_query_due', 'sanction_amount', 'sanction_date', 'rejection_reason',
    ];

    protected $casts = [
        'loan_amount' => 'decimal:2',
        'sanction_amount' => 'decimal:2',
        'customer_details' => 'array',
        'bm_reco' => 'array',
        'collateral' => 'array',
        'existing_loans' => 'array',
        'branch_mis' => 'array',
        'banking_editors' => 'array',
        'bank_query_due' => 'date',
        'sanction_date' => 'date',
    ];

    protected static function booted(): void
    {
        // Remember the banker entered on the Recommendation under its master bank.
        static::saved(function (self $case) {
            if (! $case->wasChanged('bm_reco') && ! $case->wasRecentlyCreated) {
                return;
            }
            $br = is_array($case->bm_reco) ? $case->bm_reco : [];
            try {
                GoalBankBanker::rememberFromReco($br, auth()->id());
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
    public function lead()
    {
        return $this->belongsTo(GoalLoanLead::class, 'goal_loan_lead_id');
    }

    public function enteredCustomerName(): string
    {
        $applicant = trim((string) data_get($this->customer_details, 'applicant.name', ''));
        if ($applicant !== '') {
            return $applicant;
        }

        $name = trim((string) $this->customer_name);
        if ($name === '' || strcasecmp($name, 'New Customer') === 0) {
            return '';
        }

        return $name;
    }

    public function party()
    {
        return $this->belongsTo(GoalCustomerParty::class, 'goal_party_id');
    }

    public function orgUnit()
    {
        return $this->belongsTo(GoalOrgUnit::class, 'goal_org_unit_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function disbursements()
    {
        return $this->hasMany(GoalDisbursement::class, 'goal_loan_case_id');
    }

    public function tasks()
    {
        return $this->hasMany(GoalCaseTask::class, 'goal_loan_case_id');
    }

    public function pmsItems()
    {
        return $this->hasMany(GoalPmsItem::class, 'goal_loan_case_id');
    }

    public function hasPmsRejected(): bool
    {
        if ($this->relationLoaded('pmsItems')) {
            return $this->pmsItems->contains(fn ($item) => $item->status === 'Rejected');
        }

        return $this->pmsItems()->where('status', 'Rejected')->exists();
    }

    public function hasPmsInReview(): bool
    {
        if ($this->relationLoaded('pmsItems')) {
            return $this->pmsItems->contains(
                fn ($item) => in_array($item->status, GoalPmsItem::REVIEW_STATUSES, true)
            );
        }

        return $this->pmsItems()->whereIn('status', GoalPmsItem::REVIEW_STATUSES)->exists();
    }

    public function hasPmsVerified(): bool
    {
        if ($this->relationLoaded('pmsItems')) {
            return $this->pmsItems->contains(
                fn ($item) => in_array($item->status, ['Verified', 'Closed'], true)
            );
        }

        return $this->pmsItems()->whereIn('status', ['Verified', 'Closed'])->exists();
    }

    /**
     * Loan-list / hero label when PMS queue drives the visible stage.
     */
    public function pmsProgressLabel(): ?string
    {
        // Active PMS cycle first.
        if ($this->hasPmsInReview()) {
            return 'PMS Review Progress';
        }
        // Terminal outcomes stay under PMS Review tab, with clear labels.
        if ($this->hasPmsVerified()) {
            return 'Verified';
        }
        if ($this->hasPmsRejected()) {
            return 'PMS Rejected';
        }
        if ($this->status === 'PMS') {
            return 'PMS Review Progress';
        }

        return null;
    }

    /**
     * Display label for the case source (same labels as the case page).
     */
    public function sourceLabel(): string
    {
        $cd = is_array($this->customer_details) ? $this->customer_details : [];
        if (filled($cd['case_source_label'] ?? null)) {
            return (string) $cd['case_source_label'];
        }
        $raw = ($cd['case_source'] ?? null) ?: (($cd['lead_source'] ?? null) ?: $this->lead?->source);
        if (! filled($raw)) {
            return '—';
        }
        $map = [
            'direct_case' => 'Direct Source',
            'direct_source' => 'Direct Source',
            'connector_source' => 'Connector Source',
            'distributor_source' => 'Distribution/Aggregator Source',
            'vrm' => 'VRM Calling',
            'vrm_calling' => 'VRM Calling',
            'walk_in' => 'Walk-in',
            'referral' => 'Referral',
            'partner' => 'Partner',
            'digital' => 'Digital',
        ];

        return $map[strtolower((string) $raw)] ?? \Illuminate\Support\Str::title(str_replace('_', ' ', (string) $raw));
    }

    /**
     * Whether this loan case is a Direct Source case (no external payout applicable).
     */
    public function isDirectSource(): bool
    {
        $cd = is_array($this->customer_details) ? $this->customer_details : [];
        $candidates = [
            $cd['case_source'] ?? null,
            $cd['lead_source'] ?? null,
            $this->lead?->source ?? null,
        ];
        foreach ($candidates as $val) {
            $src = strtolower(trim((string) $val));
            if ($src !== '' && str_contains($src, 'direct')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether this loan case is a VRM Source case (no external payout applicable).
     */
    public function isVrmSource(): bool
    {
        $cd = is_array($this->customer_details) ? $this->customer_details : [];
        $candidates = [
            $cd['case_source'] ?? null,
            $cd['lead_source'] ?? null,
            $this->lead?->source ?? null,
        ];
        foreach ($candidates as $val) {
            $src = strtolower(trim((string) $val));
            if ($src !== '' && str_contains($src, 'vrm')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Direct Source and VRM Source cases do not have external connector payouts.
     */
    public function isNoPayoutSource(): bool
    {
        return $this->isDirectSource() || $this->isVrmSource();
    }

    /**
     * Loan-list / hero label when Accounts workspace is the active stage.
     */
    public function accountsProgressLabel(): ?string
    {
        $items = $this->relationLoaded('accountsItems')
            ? $this->accountsItems
            : $this->accountsItems()->with('payout')->get();

        if ($items->isEmpty()) {
            return null;
        }

        /** @var GoalAccountsItem $item */
        $item = $items->sortByDesc('id')->first();
        $payoutStatus = (string) ($item->payout?->status ?: '');

        if ($payoutStatus === 'Paid') {
            return 'Payout Completed';
        }
        if (in_array($payoutStatus, ['Eligible', 'Processing'], true)) {
            return $payoutStatus === 'Processing' ? 'Payout Processing' : 'Payout Eligible';
        }
        if ($item->payoutRequestReleased()) {
            return 'Accounts Released Payout';
        }
        if ($item->payout_request_status === 'Requested') {
            return 'Awaiting Accounts Release';
        }
        if ($item->payinCompleted()) {
            return $this->isNoPayoutSource() ? 'Completed (No Payout)' : 'Awaiting BM Payout Request';
        }
        if ($item->payin_status === 'Partial') {
            return 'Pay-in Partial';
        }
        if ($item->companyInvoiceSent()) {
            return 'Accounts · Company Invoice Sent';
        }
        if ($item->bankInvoiceReceived() || filled($item->report_number) || in_array((string) $item->status, ['Report Entered', 'Approved'], true)) {
            return 'Accounts In Progress';
        }

        return 'Accounts Queue';
    }

    /**
     * Visible loan-case stage. PMS review stays current until that review finishes.
     */
    public function listStageLabel(): ?string
    {
        if ($this->isJourneyCompleted()) {
            if ($this->isNoPayoutSource() && ! $this->payoutIsPaid()) {
                return 'Completed (No Payout)';
            }

            return $this->payoutIsPaid() ? 'Case Completed' : 'Payout Released';
        }

        if ($this->hasPmsInReview() || $this->hasPmsRejected() || $this->status === 'PMS') {
            return $this->pmsProgressLabel();
        }

        return $this->accountsProgressLabel() ?: $this->pmsProgressLabel();
    }

    public function latestAccountsItem(): ?GoalAccountsItem
    {
        $items = $this->relationLoaded('accountsItems')
            ? $this->accountsItems
            : $this->accountsItems()->with('payout')->get();

        return $items->sortByDesc('id')->first();
    }

    public function payoutIsPaid(): bool
    {
        if ($this->relationLoaded('payouts')) {
            if ($this->payouts->contains(fn ($p) => $p->status === 'Paid')) {
                return true;
            }
        } elseif ($this->payouts()->where('status', 'Paid')->exists()) {
            return true;
        }

        $item = $this->latestAccountsItem();

        return $item && (string) ($item->payout?->status ?: '') === 'Paid';
    }

    /**
     * Case is done once Accounts releases payout (or payout is already Paid).
     */
    public function isJourneyCompleted(): bool
    {
        $item = $this->latestAccountsItem();
        if ($item && $item->payoutRequestReleased()) {
            return true;
        }
        if ($item && $item->payinCompleted() && $this->isNoPayoutSource()) {
            return true;
        }

        return $this->payoutIsPaid();
    }

    public function scopeJourneyCompleted($query)
    {
        return $query->where(function ($q) {
            $q->whereHas('accountsItems', fn ($a) => $a->where('payout_request_status', 'Released'))
                ->orWhereHas('payouts', fn ($p) => $p->where('status', 'Paid'))
                ->orWhere(function ($dq) {
                    $dq->whereHas('accountsItems', fn ($a) => $a->where('payin_status', 'Completed'))
                        ->where(function ($src) {
                            $src->whereRaw("LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(customer_details, '$.case_source')), '')) LIKE '%direct%'")
                                ->orWhereRaw("LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(customer_details, '$.lead_source')), '')) LIKE '%direct%'")
                                ->orWhereRaw("LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(customer_details, '$.case_source')), '')) LIKE '%vrm%'")
                                ->orWhereRaw("LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(customer_details, '$.lead_source')), '')) LIKE '%vrm%'")
                                ->orWhereHas('lead', fn ($l) => $l->whereRaw("LOWER(COALESCE(source, '')) LIKE '%direct%'")->orWhereRaw("LOWER(COALESCE(source, '')) LIKE '%vrm%'"));
                        });
                });
        });
    }

    public function scopeJourneyActive($query)
    {
        return $query->where('status', '!=', 'Closed')
            ->where(function ($q) {
                $q->whereDoesntHave('accountsItems', fn ($a) => $a->where('payout_request_status', 'Released'))
                    ->whereDoesntHave('payouts', fn ($p) => $p->where('status', 'Paid'))
                    ->whereNot(function ($dq) {
                        $dq->whereHas('accountsItems', fn ($a) => $a->where('payin_status', 'Completed'))
                            ->where(function ($src) {
                                $src->whereRaw("LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(customer_details, '$.case_source')), '')) LIKE '%direct%'")
                                    ->orWhereRaw("LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(customer_details, '$.lead_source')), '')) LIKE '%direct%'")
                                    ->orWhereRaw("LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(customer_details, '$.case_source')), '')) LIKE '%vrm%'")
                                    ->orWhereRaw("LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(customer_details, '$.lead_source')), '')) LIKE '%vrm%'")
                                    ->orWhereHas('lead', fn ($l) => $l->whereRaw("LOWER(COALESCE(source, '')) LIKE '%direct%'")->orWhereRaw("LOWER(COALESCE(source, '')) LIKE '%vrm%'"));
                            });
                    });
            });
    }

    /** True when payout is Paid or Accounts released — case must not be Closed / Lost. */
    public function isPayoutSettled(): bool
    {
        if ($this->payoutIsPaid()) {
            return true;
        }

        $item = $this->relationLoaded('accountsItems')
            ? $this->accountsItems->sortByDesc('id')->first()
            : $this->latestAccountsItem();

        return $item && $item->payoutRequestReleased();
    }

    public function accountsItems()
    {
        return $this->hasMany(GoalAccountsItem::class, 'goal_loan_case_id');
    }

    public function payouts()
    {
        return $this->hasMany(GoalPayout::class, 'goal_loan_case_id');
    }

    public function bankApplications()
    {
        return $this->hasMany(GoalBankApplication::class, 'goal_loan_case_id');
    }

    public function bankQueries()
    {
        return $this->hasMany(GoalBankQuery::class, 'goal_loan_case_id');
    }

    public function sanctions()
    {
        return $this->hasMany(GoalSanction::class, 'goal_loan_case_id');
    }

    public function events()
    {
        return $this->hasMany(GoalCaseEvent::class, 'goal_loan_case_id');
    }

    /** @return list<int> */
    public function bankingEditorIds(): array
    {
        $raw = is_array($this->banking_editors) ? $this->banking_editors : [];
        $ids = [];
        foreach ($raw as $id) {
            $n = (int) $id;
            if ($n > 0) {
                $ids[$n] = $n;
            }
        }

        return array_values($ids);
    }

    public function hasBankingEditor(?int $userId): bool
    {
        $userId = (int) $userId;

        return $userId > 0 && in_array($userId, $this->bankingEditorIds(), true);
    }

    public function grantBankingEditor(int $userId): void
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return;
        }
        $ids = $this->bankingEditorIds();
        if (! in_array($userId, $ids, true)) {
            $ids[] = $userId;
            $this->banking_editors = $ids;
        }
    }

    public function revokeBankingEditor(int $userId): void
    {
        $userId = (int) $userId;
        $this->banking_editors = array_values(array_filter(
            $this->bankingEditorIds(),
            static fn ($id) => (int) $id !== $userId
        ));
    }

    /**
     * Aggregate case status rule (approved): case.status is authoritative for the
     * progress tracker and is advanced only via validated transitions. Lender
     * applications keep independent statuses. When deriving a summary badge for
     * multi-app cases, use furthest_non_rejected_application among apps; never
     * auto-mutate case.status from that derivation.
     */
    public function aggregateApplicationStatus(): ?string
    {
        $rank = [
            'Rejected' => 0,
            'Bank Login' => 1,
            'Bank Query' => 2,
            'Processing' => 3,
            'Sanctioned' => 4,
            'Disbursed' => 5,
        ];
        $best = null;
        $bestRank = -1;
        foreach ($this->bankApplications as $app) {
            if (($app->status ?? '') === 'Rejected') {
                continue;
            }
            $r = $rank[$app->status] ?? -1;
            if ($r > $bestRank) {
                $bestRank = $r;
                $best = $app->status;
            }
        }

        return $best;
    }
}
