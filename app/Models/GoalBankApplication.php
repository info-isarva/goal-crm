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
            $out[$stage] = [
                'completed' => (bool) ($row['completed'] ?? false),
                'completed_at' => $row['completed_at'] ?? null,
                'completed_by' => $row['completed_by'] ?? null,
                'note' => (string) ($row['note'] ?? ''),
                'noted_at' => $row['noted_at'] ?? null,
                'noted_by' => $row['noted_by'] ?? null,
                'file_path' => (string) ($row['file_path'] ?? ''),
                'file_name' => (string) ($row['file_name'] ?? ''),
                'file_uploaded_at' => $row['file_uploaded_at'] ?? null,
                'file_uploaded_by' => $row['file_uploaded_by'] ?? null,
            ];
        }

        // Login is implicitly ready to complete once a login ID exists.
        if (filled($this->application_ref) && empty($out['login']['note'])) {
            $out['login']['note'] = (string) $this->application_ref;
        }

        return $out;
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
}
