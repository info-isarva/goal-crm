<?php

namespace App\Services\Goal;

use App\Models\GoalLoanCase;

/**
 * Branch MIS (Excel "Case detail Branch vise updation") sync + commercial auto-calc.
 *
 * Who fills what:
 * - System / case pipeline: identity, product, status, sanction, disbursement, bank, location
 * - Sales / BM (workspace): LAN, code, sub-product, OTC/PDD, source, GSM, banker, %, remarks, refs,
 *   insurance, PF %, DSA payout, lender bank branch, subvention
 * - Auto-calc: Payin Amt, Payout Amount, Net Revenue, DSA Payout Amount from Disb amt × rates
 */
class GoalBranchMisService
{
    /**
     * PMS "Mail to Bank" sheet labels (order locked to ops vertical template).
     * First label "Code" is the red header row; value is company title.
     *
     * @return list<string>
     */
    public static function bankMailHeadings(): array
    {
        return [
            'Code',
            'GCPL Branch',
            'Application Number',
            'Loan A/c /LOS ID/CBS NO',
            'OTC/PDD',
            'Client Name',
            'Sanction Amount',
            'Disbursed Amount',
            'Product (HL/BL/PL/LAP)',
            'Insurance Amt if any',
            'PF Collected %',
            'DSA Payout%',
            'DSA Payout Amount',
            'Date of Disb',
            'Sales Manager Name',
            'Sales Manager No',
            'Bank Name',
            'Branch',
            'UTR Details',
            'Any Subvention',
        ];
    }

    /**
     * Merge posted MIS fields, sync pipeline values, and recalculate commercials.
     */
    public function apply(GoalLoanCase $case, ?array $incoming = null): array
    {
        $current = is_array($case->branch_mis) ? $case->branch_mis : [];
        $incoming = is_array($incoming) ? $incoming : [];

        // Manual (sales/BM) keys — posted values win when present.
        $manualKeys = [
            'lan_number', 'application_number', 'code', 'sub_product', 'otc_pdd', 'otc_pdd_status',
            'source', 'source_name', 'gsm_name',
            'banker_name', 'banker_contact', 'banker_mail', 'banker_email',
            'payin_pct', 'payout_pct', 'payout_month', 'sm_remark',
            'ref1_name', 'ref1_contact', 'ref2_name', 'ref2_contact',
            'dob_applicant', 'co_applicant',
            'login_date', 'login_amount',
            'insurance_amt', 'pf_collected_pct',
            'dsa_payout_pct', 'bank_branch', 'subvention',
        ];

        foreach ($manualKeys as $key) {
            if (array_key_exists($key, $incoming)) {
                $current[$key] = $this->clean($incoming[$key]);
            }
        }

        // Alias normalization
        if (isset($current['otc_pdd']) && ! isset($current['otc_pdd_status'])) {
            $current['otc_pdd_status'] = $current['otc_pdd'];
        }
        if (isset($current['banker_mail']) && ! isset($current['banker_email'])) {
            $current['banker_email'] = $current['banker_mail'];
        }

        $current = $this->syncFromCase($case, $current);
        $current = $this->recalculate($current);

        return $current;
    }

    /**
     * Pull system-owned fields from the live case / verified disbursement.
     */
    public function syncFromCase(GoalLoanCase $case, ?array $mis = null): array
    {
        $mis = is_array($mis) ? $mis : (is_array($case->branch_mis) ? $case->branch_mis : []);
        $case->loadMissing(['orgUnit', 'disbursements', 'bankApplications', 'owner', 'lead']);

        $verified = $case->disbursements
            ->whereNotNull('verified_at')
            ->sortByDesc('disbursed_on')
            ->first()
            ?? $case->disbursements->sortByDesc('disbursed_on')->first();

        $loginApp = $case->bankApplications->sortBy('login_date')->first();

        $mis['ref_number'] = $case->case_no;
        $mis['customer_name'] = $case->customer_name;
        $mis['customer_contact'] = $case->mobile;
        $mis['product'] = $case->product;
        $mis['status'] = $case->status;
        $mis['location'] = $case->orgUnit?->name;
        $mis['bank_name'] = $case->lender_name
            ?: ($loginApp?->lender_name ?? ($mis['bank_name'] ?? null));

        if ($case->sanction_date) {
            $mis['sanction_date'] = optional($case->sanction_date)->format('Y-m-d');
            $mis['sanction_dt'] = optional($case->sanction_date)->format('d-M-Y');
        }
        if ($case->sanction_amount !== null) {
            $mis['sanction_amount'] = $this->num($case->sanction_amount);
            $mis['sanc_amt'] = $mis['sanction_amount'];
        }

        if ($verified) {
            $mis['disb_date'] = optional($verified->disbursed_on)->format('Y-m-d');
            $mis['disb_amount'] = $this->num($verified->amount);
            $mis['disb_amt'] = $mis['disb_amount'];
            $mis['month'] = optional($verified->disbursed_on)->format('M-Y')
                ?: ($mis['month'] ?? null);
        }

        if (empty($mis['login_date']) && $loginApp?->login_date) {
            $mis['login_date'] = optional($loginApp->login_date)->format('Y-m-d');
        }
        if (empty($mis['login_amount']) && $loginApp?->requested_amount !== null) {
            $mis['login_amount'] = $this->num($loginApp->requested_amount);
        }

        // application_number and lan_number are entered on Report (not Bank Login ID).

        if (empty($mis['gsm_name']) && $case->owner) {
            $mis['gsm_name'] = $case->owner->name;
        }

        if (empty($mis['source']) && $case->lead?->source) {
            $mis['source'] = $case->lead->source;
        }
        if (empty($mis['source_name']) && $case->lead?->channel_partner) {
            $mis['source_name'] = $case->lead->channel_partner;
        }

        // Default commercial % from company Settings (fallback: config/goal.php).
        if ($this->blank($mis['payin_pct'] ?? null)) {
            $mis['payin_pct'] = GoalCommercialRates::payinPct();
        }
        if ($case->isDirectSource()) {
            $mis['payout_pct'] = 0;
        } elseif ($this->blank($mis['payout_pct'] ?? null)) {
            $mis['payout_pct'] = GoalCommercialRates::payoutPct();
        }

        return $mis;
    }

    /**
     * Payin Amt = Disb × PayIn%/100
     * Payout Amount = Disb × Payout%/100
     * Net Revenue = Payin − Payout
     * DSA Payout Amount = Disb × DSA Payout%/100 (separate from commercial payout)
     */
    public function recalculate(array $mis): array
    {
        $disb = $this->num($mis['disb_amount'] ?? $mis['disb_amt'] ?? null);
        $payinPct = $this->num($mis['payin_pct'] ?? null);
        $payoutPct = $this->num($mis['payout_pct'] ?? null);
        $dsaPct = $this->num($mis['dsa_payout_pct'] ?? null);
        $insurance = $this->num($mis['insurance_amt'] ?? null);
        $pfPct = $this->num($mis['pf_collected_pct'] ?? null);

        if ($insurance !== null) {
            $mis['insurance_amt'] = round($insurance, 2);
        }
        if ($pfPct !== null) {
            $mis['pf_collected_pct'] = $pfPct;
        }

        if ($disb !== null && $payinPct !== null) {
            $mis['payin_amt'] = round($disb * ($payinPct / 100), 2);
        }
        if ($disb !== null && $payoutPct !== null) {
            $mis['payout_amount'] = round($disb * ($payoutPct / 100), 2);
        }
        if (isset($mis['payin_amt']) && isset($mis['payout_amount'])) {
            $mis['net_revenue'] = round((float) $mis['payin_amt'] - (float) $mis['payout_amount'], 2);
        }
        if ($disb !== null && $dsaPct !== null) {
            $mis['dsa_payout_pct'] = $dsaPct;
            $mis['dsa_payout_amount'] = round($disb * ($dsaPct / 100), 2);
        } elseif ($this->blank($mis['dsa_payout_pct'] ?? null)) {
            $mis['dsa_payout_amount'] = null;
        }

        return $mis;
    }

    /**
     * Build one PMS Mail-to-Bank row (sheet column order). Empty string when unknown.
     *
     * @return list<string|int|float|null>
     */
    public function bankMailRow(GoalLoanCase $case): array
    {
        $case->loadMissing(['orgUnit', 'owner', 'disbursements']);
        $mis = $this->apply($case, is_array($case->branch_mis) ? $case->branch_mis : []);

        $verified = $case->disbursements
            ->whereNotNull('verified_at')
            ->sortByDesc('disbursed_on')
            ->first()
            ?? $case->disbursements->sortByDesc('disbursed_on')->first();

        $fmtAmt = static function ($v): string {
            if ($v === null || $v === '') {
                return '';
            }
            if (! is_numeric($v)) {
                return (string) $v;
            }

            return number_format((float) $v, 2, '.', '');
        };
        $fmtPct = static function ($v): string {
            if ($v === null || $v === '') {
                return '';
            }
            if (! is_numeric($v)) {
                return (string) $v;
            }

            return rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
        };
        $fmtDate = static function ($v): string {
            if ($v === null || $v === '') {
                return '';
            }
            try {
                return \Illuminate\Support\Carbon::parse($v)->format('d-M-Y');
            } catch (\Throwable $e) {
                return (string) $v;
            }
        };

        $gcplBranch = (string) ($case->orgUnit?->code
            ?: $case->orgUnit?->name
            ?: ($mis['location'] ?? ''));

        $smName = (string) ($case->owner?->name
            ?: ($mis['gsm_name'] ?? ''));
        $smMobile = preg_replace('/\D+/', '', (string) ($case->owner?->mobile ?? '')) ?: '';

        $disbAmt = $mis['disb_amount'] ?? $mis['disb_amt'] ?? ($verified?->amount);
        $disbDate = $mis['disb_date'] ?? optional($verified?->disbursed_on)->format('Y-m-d');
        $sancAmt = $case->sanction_amount ?? ($mis['sanction_amount'] ?? $mis['sanc_amt'] ?? null);
        $utr = (string) ($verified?->bank_reference ?? '');

        $bankName = (string) ($case->lender_name ?: ($mis['bank_name'] ?? ''));
        $bankBranch = (string) ($mis['bank_branch'] ?? '');
        if ($bankBranch === '') {
            $br = is_array($case->bm_reco) ? $case->bm_reco : [];
            $master = \App\Models\GoalBank::resolveForLender(
                (string) ($br['bank_code'] ?? ''),
                $bankName
            );
            $bankBranch = trim((string) ($master?->branch ?? ''));
        }

        // Index 0 "Code" header value = company title (ops template).
        $companyTitle = \App\Exports\GoalPmsBankMailExport::companyHeaderTitle();

        return [
            $companyTitle,
            $gcplBranch,
            (string) ($mis['application_number'] ?? ''),
            (string) ($mis['lan_number'] ?? ''),
            (string) ($mis['otc_pdd_status'] ?? $mis['otc_pdd'] ?? ''),
            (string) ($case->customer_name ?? ''),
            $fmtAmt($sancAmt),
            $fmtAmt($disbAmt),
            (string) ($case->product ?? ($mis['product'] ?? '')),
            $fmtAmt($mis['insurance_amt'] ?? null),
            $fmtPct($mis['pf_collected_pct'] ?? null),
            $fmtPct($mis['dsa_payout_pct'] ?? null),
            $fmtAmt($mis['dsa_payout_amount'] ?? null),
            $fmtDate($disbDate),
            $smName,
            $smMobile,
            $bankName,
            $bankBranch,
            $utr,
            (string) ($mis['subvention'] ?? ''),
        ];
    }

    /**
     * Vertical banker Excel template: [label, value] per row.
     * Values are left empty — bank fills and returns the sheet. Header row keeps company title.
     *
     * @return list<array{0:string,1:string}>
     */
    public function bankMailVerticalPairs(GoalLoanCase $case, bool $emptyForBank = true): array
    {
        $labels = self::bankMailHeadings();
        $values = $emptyForBank
            ? array_fill(0, count($labels), '')
            : $this->bankMailRow($case);

        // Ops template: first row "Code" value is company title (branding), not bank data.
        if ($emptyForBank && isset($labels[0]) && $labels[0] === 'Code') {
            $values[0] = \App\Exports\GoalPmsBankMailExport::companyHeaderTitle();
        }

        $pairs = [];
        foreach ($labels as $i => $label) {
            $pairs[] = [(string) $label, (string) ($values[$i] ?? '')];
        }

        return $pairs;
    }

    protected function clean(mixed $v): mixed
    {
        if ($v === null) {
            return null;
        }
        if (is_string($v)) {
            $v = trim($v);

            return $v === '' ? null : $v;
        }

        return $v;
    }

    protected function blank(mixed $v): bool
    {
        return $v === null || $v === '' || $v === false;
    }

    protected function num(mixed $v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return round((float) $v, 4);
        }
        $clean = preg_replace('/[^\d.\-]/', '', (string) $v);

        return $clean === '' || $clean === '.' || $clean === '-'
            ? null
            : round((float) $clean, 4);
    }
}
