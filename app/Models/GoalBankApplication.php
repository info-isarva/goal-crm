<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GoalBankApplication extends Model
{
    use SoftDeletes;

    public const PROCESS_STAGES = ['login', 'legal', 'technical', 'credit', 'sanction'];

    protected $table = 'goal_bank_applications';

    protected $fillable = [
        'goal_loan_case_id', 'lender_name', 'application_ref', 'login_date', 'status',
        'requested_amount', 'follow_up_at', 'banker_name', 'banker_contact', 'banker_email',
        'evidence_path', 'evidence_name', 'created_by', 'notes', 'process_stages',
    ];

    protected $casts = [
        'login_date' => 'date',
        'follow_up_at' => 'date',
        'requested_amount' => 'decimal:2',
        'process_stages' => 'array',
    ];

    public function loanCase()
    {
        return $this->belongsTo(GoalLoanCase::class, 'goal_loan_case_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function queries()
    {
        return $this->hasMany(GoalBankQuery::class, 'goal_bank_application_id');
    }

    public function sanctions()
    {
        return $this->hasMany(GoalSanction::class, 'goal_bank_application_id');
    }

    public function disbursements()
    {
        return $this->hasMany(GoalDisbursement::class, 'goal_bank_application_id');
    }

    public function activeSanction()
    {
        return $this->hasOne(GoalSanction::class, 'goal_bank_application_id')
            ->where('status', 'Active')
            ->latestOfMany();
    }

    /** @return array<string, array<string, mixed>> */
    public function normalizedProcessStages(): array
    {
        $stored = is_array($this->process_stages) ? $this->process_stages : [];
        $out = [];
        foreach (self::PROCESS_STAGES as $stage) {
            $row = is_array($stored[$stage] ?? null) ? $stored[$stage] : [];
            $remarks = $this->normalizeStageRemarks($row);
            $note = (string) ($row['note'] ?? '');
            if ($note === '' && $remarks !== []) {
                $note = (string) ($remarks[array_key_last($remarks)]['text'] ?? '');
            }
            $hasQuery = array_key_exists('has_query', $row)
                ? (bool) $row['has_query']
                : ($note !== '' || $remarks !== []);

            $out[$stage] = [
                'completed' => (bool) ($row['completed'] ?? false),
                'completed_at' => $row['completed_at'] ?? null,
                'completed_by' => $row['completed_by'] ?? null,
                'note' => $note,
                'noted_at' => $row['noted_at'] ?? null,
                'noted_by' => $row['noted_by'] ?? null,
                'has_query' => $hasQuery,
                'remarks' => $remarks,
                'file_path' => (string) ($row['file_path'] ?? ''),
                'file_name' => (string) ($row['file_name'] ?? ''),
                'file_uploaded_at' => $row['file_uploaded_at'] ?? null,
                'file_uploaded_by' => $row['file_uploaded_by'] ?? null,
                'sanction_amount' => isset($row['sanction_amount']) && $row['sanction_amount'] !== '' && $row['sanction_amount'] !== null
                    ? (float) $row['sanction_amount']
                    : null,
            ];
        }

        // Login ID entered = Login complete (no separate Mark Complete).
        if (filled($this->application_ref)) {
            if (empty($out['login']['note'])) {
                $out['login']['note'] = (string) $this->application_ref;
            }
            $out['login']['completed'] = true;
            if (empty($out['login']['completed_at'])) {
                $out['login']['completed_at'] = optional($this->login_date)?->toDateTimeString()
                    ?? ($out['login']['noted_at'] ?? null);
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<int, array{text:string,at:?string,by:?int,by_name:?string}>
     */
    protected function normalizeStageRemarks(array $row): array
    {
        $raw = $row['remarks'] ?? null;
        $out = [];
        if (is_array($raw)) {
            foreach ($raw as $item) {
                if (is_string($item)) {
                    $text = trim($item);
                    if ($text === '') {
                        continue;
                    }
                    $out[] = ['text' => $text, 'at' => null, 'by' => null, 'by_name' => null];
                    continue;
                }
                if (! is_array($item)) {
                    continue;
                }
                $text = trim((string) ($item['text'] ?? $item['note'] ?? $item['remark'] ?? ''));
                if ($text === '') {
                    continue;
                }
                $out[] = [
                    'text' => $text,
                    'at' => $item['at'] ?? ($item['noted_at'] ?? null),
                    'by' => isset($item['by']) ? (int) $item['by'] : (isset($item['noted_by']) ? (int) $item['noted_by'] : null),
                    'by_name' => isset($item['by_name']) ? (string) $item['by_name'] : null,
                ];
            }
        }

        // Legacy single note → first remark.
        if ($out === [] && filled($row['note'] ?? null)) {
            $out[] = [
                'text' => trim((string) $row['note']),
                'at' => $row['noted_at'] ?? null,
                'by' => isset($row['noted_by']) ? (int) $row['noted_by'] : null,
                'by_name' => null,
            ];
        }

        return array_values($out);
    }

    public function stageIcon(string $stage): string
    {
        return match ($stage) {
            'login' => 'bi-fingerprint',
            'legal' => 'bi-briefcase',
            'technical' => 'bi-gear',
            'credit' => 'bi-layers',
            'sanction' => 'bi-shield-check',
            default => 'bi-circle',
        };
    }

    public function isStageCompleted(string $stage): bool
    {
        $stages = $this->normalizedProcessStages();

        return (bool) ($stages[$stage]['completed'] ?? false);
    }

    public function isStageUnlocked(string $stage): bool
    {
        $keys = self::PROCESS_STAGES;
        $idx = array_search($stage, $keys, true);
        if ($idx === false) {
            return false;
        }
        if ($idx === 0) {
            return true;
        }

        // Bank Login ID unlocks Legal → Technical → Credit → Sanction (no sequential completion required).
        if (filled($this->application_ref)) {
            return true;
        }

        return $this->isStageCompleted($keys[$idx - 1]);
    }

    public function stageLabel(string $stage): string
    {
        return match ($stage) {
            'login' => 'Login',
            'legal' => 'Legal',
            'technical' => 'Technical',
            'credit' => 'Credit',
            'sanction' => 'Sanction',
            default => ucfirst($stage),
        };
    }

    /**
     * Target case status implied by completed lender checklist stages.
     */
    public function impliedCaseStatus(): ?string
    {
        if ($this->isStageCompleted('sanction')) {
            return 'Sanctioned';
        }
        if ($this->isStageCompleted('legal')
            || $this->isStageCompleted('technical')
            || $this->isStageCompleted('credit')) {
            return 'Processing';
        }
        if ($this->isStageCompleted('login')) {
            return 'Bank Login';
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function normalizedDisbursementDetails(): array
    {
        $stored = is_array($this->process_stages) ? $this->process_stages : [];
        $row = is_array($stored['disbursement'] ?? null) ? $stored['disbursement'] : [];

        $amount = isset($row['amount']) && $row['amount'] !== '' && $row['amount'] !== null
            ? (float) $row['amount']
            : null;
        $payinPct = isset($row['payin_pct']) && $row['payin_pct'] !== '' && $row['payin_pct'] !== null
            ? (float) $row['payin_pct']
            : null;
        $payoutPct = isset($row['payout_pct']) && $row['payout_pct'] !== '' && $row['payout_pct'] !== null
            ? (float) $row['payout_pct']
            : null;

        $payinAmt = ($amount !== null && $payinPct !== null)
            ? round($amount * ($payinPct / 100), 2)
            : null;
        $payoutAmt = ($amount !== null && $payoutPct !== null)
            ? round($amount * ($payoutPct / 100), 2)
            : null;
        $net = ($payinAmt !== null && $payoutAmt !== null)
            ? round($payinAmt - $payoutAmt, 2)
            : null;

        $dsaPct = isset($row['dsa_payout_pct']) && $row['dsa_payout_pct'] !== '' && $row['dsa_payout_pct'] !== null
            ? (float) $row['dsa_payout_pct']
            : null;
        $dsaAmt = ($amount !== null && $dsaPct !== null)
            ? round($amount * ($dsaPct / 100), 2)
            : (isset($row['dsa_payout_amount']) && $row['dsa_payout_amount'] !== '' && $row['dsa_payout_amount'] !== null
                ? (float) $row['dsa_payout_amount']
                : null);
        $insurance = isset($row['insurance_amt']) && $row['insurance_amt'] !== '' && $row['insurance_amt'] !== null
            ? (float) $row['insurance_amt']
            : null;
        $pfPct = isset($row['pf_collected_pct']) && $row['pf_collected_pct'] !== '' && $row['pf_collected_pct'] !== null
            ? (float) $row['pf_collected_pct']
            : null;

        return [
            'amount' => $amount,
            'payin_pct' => $payinPct,
            'payout_pct' => $payoutPct,
            'payin_amt' => $payinAmt,
            'payout_amt' => $payoutAmt,
            'net_revenue' => $net,
            'disbursed_on' => $row['disbursed_on'] ?? null,
            'bank_reference' => (string) ($row['bank_reference'] ?? ''),
            'note' => (string) ($row['note'] ?? ''),
            'code' => (string) ($row['code'] ?? ''),
            'application_number' => (string) ($row['application_number'] ?? ''),
            'lan_number' => (string) ($row['lan_number'] ?? ''),
            'otc_pdd' => (string) ($row['otc_pdd'] ?? ''),
            'bank_branch' => (string) ($row['bank_branch'] ?? ''),
            'insurance_amt' => $insurance,
            'pf_collected_pct' => $pfPct,
            'dsa_payout_pct' => $dsaPct,
            'dsa_payout_amount' => $dsaAmt,
            'subvention' => (string) ($row['subvention'] ?? ''),
            'updated_at' => $row['updated_at'] ?? null,
            'updated_by' => $row['updated_by'] ?? null,
            'reported_at' => $row['reported_at'] ?? null,
            'reported_by' => $row['reported_by'] ?? null,
            'disbursement_id' => $row['disbursement_id'] ?? null,
        ];
    }

    public function disbursementDetailsReady(): bool
    {
        $d = $this->normalizedDisbursementDetails();

        return ($d['amount'] ?? null) !== null
            && (float) $d['amount'] > 0
            && ($d['payin_pct'] ?? null) !== null
            && ($d['payout_pct'] ?? null) !== null;
    }

    public function disbursementReported(): bool
    {
        return filled($this->normalizedDisbursementDetails()['reported_at'] ?? null);
    }
}
