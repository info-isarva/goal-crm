@php
    $canManageBankingAccess = $canManageBankingAccess ?? false;
    $canEditBanking = $canEditBanking ?? false;
    $bankingEditors = $bankingEditors ?? collect();
    $bankingShareCandidates = $bankingShareCandidates ?? collect();
    $workspaceLocked = $workspaceLocked ?? false;
    $roleLabel = static function ($u): string {
        $map = [10 => 'JSM', 11 => 'SM', 12 => 'SSM', 8 => 'BM'];
        $role = $map[(int) ($u->crm_role_type ?? -1)] ?? null;
        $job = strtoupper(trim((string) ($u->job_role ?? '')));
        if ($role && $job && $job !== $role) {
            return $role.' · '.$job;
        }

        return $role ?: ($job !== '' ? $job : 'Sales');
    };
@endphp

<style>
.cw-bank-access{
    margin:0 0 1rem;border:1px solid #dbeafe;border-radius:14px;background:linear-gradient(180deg,#f8fbff 0%,#fff 55%);
    overflow:hidden;box-shadow:0 1px 2px rgba(15,23,42,.04);
}
.cw-bank-access .ba-head{
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;
    padding:12px 14px;border-bottom:1px solid #e8eef8;background:#fff;
}
.cw-bank-access .ba-title-wrap{display:flex;align-items:flex-start;gap:10px;min-width:0}
.cw-bank-access .ba-ico{
    width:36px;height:36px;border-radius:10px;background:#dbeafe;color:#1d4ed8;
    display:inline-flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;
}
.cw-bank-access .ba-title{margin:0;font-size:.95rem;font-weight:800;color:#0f172a;line-height:1.25}
.cw-bank-access .ba-sub{margin-top:3px;font-size:.78rem;color:#64748b;line-height:1.4;max-width:52rem}
.cw-bank-access .ba-status{
    display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;
    font-size:.74rem;font-weight:700;white-space:nowrap;
}
.cw-bank-access .ba-status.is-yes{background:#ecfdf5;border:1px solid #a7f3d0;color:#047857}
.cw-bank-access .ba-status.is-no{background:#fff7ed;border:1px solid #fed7aa;color:#c2410c}
.cw-bank-access .ba-status.is-lock{background:#f1f5f9;border:1px solid #e2e8f0;color:#475569}
.cw-bank-access .ba-body{padding:12px 14px 14px}
.cw-bank-access .ba-grid{
    display:grid;grid-template-columns:1.1fr .9fr;gap:12px;
}
@media (max-width:900px){
    .cw-bank-access .ba-grid{grid-template-columns:1fr}
}
.cw-bank-access .ba-card{
    border:1px solid #e8eef5;border-radius:12px;background:#fff;padding:12px;
}
.cw-bank-access .ba-card h6{
    margin:0 0 6px;font-size:.78rem;font-weight:800;color:#334155;text-transform:uppercase;letter-spacing:.03em;
    display:flex;align-items:center;gap:6px;
}
.cw-bank-access .ba-card h6 i{color:#2563eb}
.cw-bank-access .ba-card p{
    margin:0 0 10px;font-size:.78rem;color:#64748b;line-height:1.45;
}
.cw-bank-access .ba-steps{margin:0;padding-left:1.1rem;font-size:.78rem;color:#475569;line-height:1.55}
.cw-bank-access .ba-steps li{margin-bottom:2px}
.cw-bank-access .ba-empty{
    padding:10px 12px;border-radius:10px;background:#f8fafc;border:1px dashed #cbd5e1;
    font-size:.78rem;color:#64748b;
}
.cw-bank-access .ba-people{display:flex;flex-direction:column;gap:8px}
.cw-bank-access .ba-person{
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    padding:8px 10px;border-radius:10px;border:1px solid #e2e8f0;background:#f8fafc;
}
.cw-bank-access .ba-person .who{display:flex;align-items:center;gap:8px;min-width:0}
.cw-bank-access .ba-person .av{
    width:28px;height:28px;border-radius:8px;background:#e0e7ff;color:#4338ca;
    display:inline-flex;align-items:center;justify-content:center;font-size:.75rem;flex-shrink:0;
}
.cw-bank-access .ba-person .nm{font-size:.82rem;font-weight:700;color:#0f172a;line-height:1.2}
.cw-bank-access .ba-person .rl{font-size:.7rem;color:#64748b}
.cw-bank-access .ba-person .btn-rev{
    height:30px;padding:0 10px;border-radius:8px;border:1px solid #fecaca;background:#fff;color:#b91c1c;
    font-size:.72rem;font-weight:700;display:inline-flex;align-items:center;gap:4px;cursor:pointer;
}
.cw-bank-access .ba-person .btn-rev:hover{background:#fef2f2}
.cw-bank-access .ba-form{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.cw-bank-access .ba-form label{
    display:block;width:100%;font-size:.72rem;font-weight:700;color:#475569;margin-bottom:2px;
}
.cw-bank-access .ba-form select{
    flex:1 1 220px;min-width:180px;height:38px;border-radius:10px;border:1px solid #cbd5e1;
    font-size:.82rem;font-weight:600;padding:0 10px;background:#fff;
}
.cw-bank-access .ba-form .btn-give{
    height:38px;padding:0 14px;border:0;border-radius:10px;background:#2563eb;color:#fff;
    font-size:.82rem;font-weight:700;display:inline-flex;align-items:center;gap:6px;cursor:pointer;
    box-shadow:0 6px 14px rgba(37,99,235,.22);
}
.cw-bank-access .ba-form .btn-give:disabled{opacity:.55;cursor:not-allowed;box-shadow:none}
.cw-bank-access .ba-note{
    margin-top:10px;padding:8px 10px;border-radius:10px;background:#fffbeb;border:1px solid #fde68a;
    font-size:.74rem;color:#92400e;line-height:1.4;display:flex;gap:7px;align-items:flex-start;
}
.cw-bank-access .ba-note i{margin-top:1px;flex-shrink:0}
</style>

<div class="cw-bank-access">
    <div class="ba-head">
        <div class="ba-title-wrap">
            <span class="ba-ico"><i class="bi bi-people"></i></span>
            <div class="min-w-0">
                <h5 class="ba-title">Who can edit Banking?</h5>
                <div class="ba-sub">
                    Only people with Banking permission (or temporary access on this case) can update lender stages and disbursement details.
                </div>
            </div>
        </div>
        @if(!empty($workspaceLocked) && ! $canEditBanking)
            <span class="ba-status is-lock"><i class="bi bi-lock-fill"></i> Case locked — edits closed</span>
        @elseif($canEditBanking)
            <span class="ba-status is-yes"><i class="bi bi-pencil-square"></i> You can edit</span>
        @else
            <span class="ba-status is-no"><i class="bi bi-eye"></i> View only</span>
        @endif
    </div>

    <div class="ba-body">
        <div class="ba-grid">
            <div class="ba-card">
                <h6><i class="bi bi-person-check"></i> Access for this case</h6>
                @if($bankingEditors->isEmpty())
                    <div class="ba-empty">
                        No sales user has temporary access yet.
                        @if($canManageBankingAccess && empty($workspaceLocked))
                            Use the form on the right to allow an SM to edit Banking here.
                        @endif
                    </div>
                @else
                    <p>These people can edit Banking on <strong>this case only</strong>:</p>
                    <div class="ba-people">
                        @foreach($bankingEditors as $ed)
                            <div class="ba-person">
                                <div class="who">
                                    <span class="av"><i class="bi bi-person-fill"></i></span>
                                    <div class="min-w-0">
                                        <div class="nm">{{ $ed->name }}</div>
                                        <div class="rl">{{ $roleLabel($ed) }}</div>
                                    </div>
                                </div>
                                @if($canManageBankingAccess && empty($workspaceLocked))
                                    <form method="POST"
                                          action="{{ route('goal.cases.banking-access.revoke', $case) }}"
                                          class="js-cw-ajax-save m-0"
                                          data-no-loader
                                          data-ajax-reload="1"
                                          onsubmit="return confirm('Remove Banking edit access for {{ addslashes($ed->name) }} on this case?');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="user_id" value="{{ $ed->id }}">
                                        <button type="submit" class="btn-rev"><i class="bi bi-x-circle"></i> Remove</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="ba-card">
                @if($canManageBankingAccess && empty($workspaceLocked))
                    <h6><i class="bi bi-person-plus"></i> Give access (this case)</h6>
                    <p>As BM, you can let an SM / JSM / SSM update Banking for this loan case.</p>
                    <form method="POST"
                          action="{{ route('goal.cases.banking-access.grant', $case) }}"
                          class="ba-form js-cw-ajax-save"
                          data-no-loader
                          data-ajax-reload="1">
                        @csrf
                        <div style="flex:1 1 100%">
                            <label for="cwBankingShareUser">Choose team member</label>
                            <div class="d-flex flex-wrap gap-2">
                                <select name="user_id" id="cwBankingShareUser" required @if($bankingShareCandidates->isEmpty()) disabled @endif>
                                    <option value="">Select Sales Manager / JSM / SSM…</option>
                                    @foreach($bankingShareCandidates as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }} — {{ $roleLabel($u) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-give" @if($bankingShareCandidates->isEmpty()) disabled @endif>
                                    <i class="bi bi-check2"></i> Allow edit
                                </button>
                            </div>
                        </div>
                    </form>
                    @if($bankingShareCandidates->isEmpty())
                        <div class="ba-empty mt-2">No available sales users in this branch to share with.</div>
                    @endif
                    <div class="ba-note">
                        <i class="bi bi-info-circle"></i>
                        <span>
                            <strong>Need permanent access for all cases?</strong>
                            Ask Admin to open the user’s profile and turn on
                            <em>Edit Case Banking</em> under permissions.
                        </span>
                    </div>
                @elseif(!empty($workspaceLocked))
                    <h6><i class="bi bi-lock"></i> Sharing paused</h6>
                    <p>This case is locked after disbursement, so new Banking access cannot be given here.</p>
                    <ul class="ba-steps">
                        <li>Existing details stay visible for review</li>
                        <li>Further work continues in Accounts / PMS</li>
                    </ul>
                @elseif($canEditBanking)
                    <h6><i class="bi bi-shield-check"></i> Your access</h6>
                    <p>You already have Banking edit rights on this case (role permission or shared access).</p>
                    <ul class="ba-steps">
                        <li>Update lender stages when needed</li>
                        <li>Enter disbursement details and report when ready</li>
                    </ul>
                @else
                    <h6><i class="bi bi-hand-index"></i> Need to edit?</h6>
                    <p>You can view Banking, but Add / Edit is turned off for your login.</p>
                    <ul class="ba-steps">
                        <li><strong>This case only:</strong> ask the Branch Manager to share access here</li>
                        <li><strong>All cases:</strong> ask Admin to enable <em>Edit Case Banking</em> on your profile</li>
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
