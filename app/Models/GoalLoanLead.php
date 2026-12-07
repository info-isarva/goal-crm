<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GoalLoanLead extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'goal_loan_leads';

    protected $fillable = [
        'ref_no', 'customer_name', 'mobile', 'email', 'source', 'channel_partner',
        'product', 'loan_amount', 'lead_type', 'status', 'disposition', 'follow_up_at',
        'notes', 'consent_recorded', 'goal_org_unit_id', 'goal_party_id', 'goal_contact_import_id',
        'created_by', 'assigned_to', 'assigned_by', 'assigned_at', 'closure_reason',
    ];

    protected $casts = [
        'loan_amount' => 'decimal:2',
        'follow_up_at' => 'datetime',
        'assigned_at' => 'datetime',
        'consent_recorded' => 'boolean',
    ];

    public function orgUnit()
    {
        return $this->belongsTo(GoalOrgUnit::class, 'goal_org_unit_id');
    }

    public function party()
    {
        return $this->belongsTo(GoalCustomerParty::class, 'goal_party_id');
    }

    public function contactImport()
    {
        return $this->belongsTo(GoalContactImport::class, 'goal_contact_import_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments()
    {
        return $this->hasMany(GoalLoanLeadAssignment::class, 'goal_loan_lead_id');
    }

    public function loanCase()
    {
        return $this->hasOne(GoalLoanCase::class, 'goal_loan_lead_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function vrmCalls()
    {
        return $this->hasMany(GoalVrmCallLog::class, 'goal_loan_lead_id');
    }

    public function events()
    {
        return $this->hasMany(GoalLoanLeadEvent::class, 'goal_loan_lead_id');
    }

    /**
     * Loan Leads register: exclude rows that already became a loan case.
     */
    public function scopeWithoutConvertedCase($query)
    {
        return $query->whereDoesntHave('loanCase');
    }

    /**
     * Campaign / dialer contact rows stay in Campaigns + VRM Calling until they
     * enter the loan pipeline (allocation, sales assignment, or create-lead disposition).
     */
    public function scopeExcludeCampaignDialingContacts($query)
    {
        $vrmRoleType = 9;
        $pipelineStatuses = [
            'Pending BM Allocation',
            'Contact Pending',
            'Appointment Fixed',
            'Qualified',
            'Documents Pending',
            'Ready for Bank Login',
            'Bank Login',
            'Closed / Lost',
        ];
        $createLeadDispositions = GoalVrmDisposition::query()
            ->where('creates_lead', true)
            ->pluck('name')
            ->map(fn ($n) => (string) $n)
            ->all();

        return $query->where(function ($q) use ($vrmRoleType, $pipelineStatuses, $createLeadDispositions) {
            $q->whereNull('goal_contact_import_id')
                ->orWhereIn('status', $pipelineStatuses)
                ->orWhere(function ($assigned) use ($vrmRoleType) {
                    $assigned->where('status', 'Assigned')
                        ->whereNotNull('assigned_to')
                        ->whereHas('assignee', function ($user) use ($vrmRoleType) {
                            $user->where(function ($role) use ($vrmRoleType) {
                                $role->whereNull('crm_role_type')
                                    ->orWhere('crm_role_type', '!=', $vrmRoleType);
                            });
                        });
                });

            if ($createLeadDispositions !== []) {
                $q->orWhere(function ($converted) use ($createLeadDispositions) {
                    $converted->where('status', 'Future Prospect')
                        ->whereIn('disposition', $createLeadDispositions);
                });
            }
        });
    }

    /**
     * Same visibility rules as the Loan Leads index page.
     */
    public function scopeInLoanLeadsRegister($query)
    {
        return $query->withoutConvertedCase()->excludeCampaignDialingContacts();
    }

    /**
     * VRM lead register: leads they created, leads still assigned to them,
     * and campaign contacts they converted by logging a call.
     */
    public function scopeVisibleToVrmUser($query, int $userId)
    {
        return $query->where(function ($inner) use ($userId) {
            $inner->where('created_by', $userId)
                ->orWhere('assigned_to', $userId)
                ->orWhereHas('vrmCalls', fn ($calls) => $calls->where('user_id', $userId));
        });
    }

    public function isVisibleToVrmUser(int $userId): bool
    {
        if ((int) ($this->created_by ?? 0) === $userId || (int) ($this->assigned_to ?? 0) === $userId) {
            return true;
        }

        return $this->vrmCalls()->where('user_id', $userId)->exists();
    }
}
