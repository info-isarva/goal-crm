@extends('layouts.app')

@php
    $cdStored = is_array($case->customer_details) ? $case->customer_details : [];
    $cdOld = old('customer_details');
    $cd = is_array($cdOld) ? array_replace_recursive($cdStored, $cdOld) : $cdStored;
    $br = old('bm_reco', $case->bm_reco ?? []) ?: [];
    $col = old('collateral', $case->collateral ?? []) ?: [];
    $loans = old('existing_loans', $case->existing_loans ?? []) ?: [];
    $mis = old('branch_mis', $case->branch_mis ?? []) ?: [];
    $docs = $cd['documents'] ?? [];
    $app = is_array($cd['applicant'] ?? null) ? $cd['applicant'] : [];
    $co = is_array($cd['co_applicant'] ?? null) ? $cd['co_applicant'] : [];
    $res = is_array($cd['residence'] ?? null) ? $cd['residence'] : [];
    $emp = is_array($cd['employment'] ?? null) ? $cd['employment'] : [];
    $prop = is_array($cd['property'] ?? null) ? $cd['property'] : [];
    $refs = is_array($cd['references'] ?? null) ? $cd['references'] : [];
    $bt = $loans['bt_source'] ?? [];
    if ($bt === []) {
        $btRows = [['loan_type' => '', 'loan_amt' => '', 'roi' => '', 'tenor' => '', 'emi' => '']];
    } elseif (isset($bt[0]) && is_array($bt[0])) {
        $btRows = array_values($bt);
    } else {
        $btRows = [is_array($bt) ? $bt : []];
    }
    $loanTypeOpts = [
        '' => 'Select loan type',
        'Home Loan' => 'Home Loan',
        'LAP' => 'LAP',
        'Personal Loan' => 'Personal Loan',
        'Business Loan' => 'Business Loan',
        'Auto Loan' => 'Auto Loan',
        'Education Loan' => 'Education Loan',
        'Other' => 'Other',
    ];
    $loanRowBlank = ['party' => 'applicant', 'type' => '', 'bank' => '', 'sanction' => '', 'outstanding' => '', 'emi' => '', 'paid' => '', 'pending' => '', 'bounces' => ''];
    $loanRows = $loans['rows'] ?? null;
    if (! is_array($loanRows) || $loanRows === []) {
        // Start with one Applicant row; add Co-Applicant rows only when needed via Add Row.
        $loanRows = [
            array_merge($loanRowBlank, ['party' => 'applicant']),
        ];
    }
    $consent = $cd['consent'] ?? null;
    $canEdit = $canEdit ?? false;
    $canEditBanking = $canEditBanking ?? false;
    $canCorrectPmsMail = $canCorrectPmsMail ?? false;
    $canManageBankingAccess = $canManageBankingAccess ?? false;
    $bankingEditors = $bankingEditors ?? collect();
    $bankingShareCandidates = $bankingShareCandidates ?? collect();
    $canAdvanceStatus = $canAdvanceStatus ?? false;
    $canCloseCase = $canCloseCase ?? false;
    $workspaceLocked = $workspaceLocked ?? false;
    $canDisburse = $canDisburse ?? false;
    $canReassign = $canReassign ?? false;
    $canVerifyDocs = $canVerifyDocs ?? false;
    $canPms = $canPms ?? false;
    $ro = $canEdit ? '' : 'readonly';
    $dis = $canEdit ? '' : 'disabled';
    $roleLabel = function ($user) {
        if (!$user) return null;
        return match ((int) ($user->crm_role_type ?? -1)) {
            8 => 'BM', 10 => 'JSM', 11 => 'SM', 12 => 'SSM',
            default => strtoupper((string) ($user->job_role ?: 'User')),
        };
    };
    $displayCaseStatus = $case->listStageLabel() ?: (string) ($case->status ?? 'Draft');
    if ($displayCaseStatus === 'Draft') {
        $recoHdr = (string) (data_get($case->bm_reco, 'approval_status')
            ?: data_get($case->bm_reco, 'status')
            ?: 'Draft');
        $displayCaseStatus = match ($recoHdr) {
            'Submitted' => 'Pending Approval',
            'Rejected' => 'Reco Rejected',
            'Approved' => 'Ready for Login',
            default => 'Draft',
        };
    }
    $statusClass = match ($displayCaseStatus) {
        'Draft' => 'draft',
        'Pending Approval', 'PMS Review Progress', 'Awaiting BM Payout Request', 'Awaiting Accounts Release' => 'query',
        'Ready for Login', 'Bank Login' => 'login',
        'Bank Query', 'Processing', 'Accounts In Progress', 'Accounts Queue', 'Accounts · Company Invoice Sent', 'Pay-in Partial', 'Payout Processing' => 'process',
        'Sanctioned', 'Verified', 'Payout Eligible', 'Payout Completed', 'Accounts Released Payout', 'Completed (No Payout)', 'Case Completed' => 'ok',
        'Disbursed', 'PMS' => 'done',
        'Rejected', 'Closed', 'Reco Rejected', 'PMS Rejected' => 'bad',
        default => 'draft',
    };
    $fmtInr = function ($n) {
        if ($n === null || $n === '') {
            return '—';
        }
        $parsed = \App\Helpers\MoneyFormatter::parseAmount($n);
        $num = $parsed === null ? 0.0 : $parsed;
        $neg = $num < 0;
        $num = abs($num);
        $int = (string) (int) floor($num);
        $dec = round($num - floor($num), 2);
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        if ($rest !== '') {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        }
        $out = '₹ '.$int;
        if ($dec > 0) {
            $out .= '.'.str_pad((string) ((int) round($dec * 100)), 2, '0', STR_PAD_LEFT);
        }
        return $neg ? ('-'.$out) : $out;
    };
    $consentLabel = (is_array($consent) && !empty($consent['recorded']))
        ? 'Recorded'
        : ($case->lead?->consent_recorded ? 'Recorded' : 'Not recorded');
@endphp

@push('styles')
<style>
.cw-page{
    --cw-primary:var(--theme-primary);--cw-purple:#7C3AED;--cw-border:#E2E8F0;--cw-text:#0f172a;--cw-muted:#64748b;
    color:var(--cw-text);padding-bottom:96px;background:transparent;
}
.cw-page .cw-field-error{
    display:none;margin:.15rem 0 0;font-size:.72rem;font-weight:650;line-height:1.3;color:#dc2626;
}
.cw-page .cw-field-row > .cw-field-error{grid-column:1 / -1}
@media (min-width:576px){
    .cw-page .cw-field-row > .cw-field-error{grid-column:2}
}
.cw-page .cw-field-error.is-visible{display:block}
.cw-page .cw-reco-req-top > div,
.cw-page .cw-reco-req-mid > div,
.cw-page .cw-reco-req-bottom > div,
.cw-page .cw-reco-req-side > div{min-width:0}
.cw-page .invalid-feedback.cw-ajax-err{
    display:block;width:100%;max-width:100%;margin:.28rem 0 0;padding:0;
    font-size:.72rem;font-weight:650;line-height:1.35;color:#dc2626;
    white-space:normal;overflow-wrap:anywhere;word-break:break-word;
}
.cw-page .cw-input-group + .invalid-feedback.cw-ajax-err,
.cw-page .cw-input-group + .cw-field-error{margin-top:.28rem}
.cw-page .invalid-feedback.cw-ajax-err + .cw-field-hint,
.cw-page .cw-field-error.is-visible + .cw-field-hint{display:none}
.cw-page .cw-input.is-invalid,
.cw-page .cw-select.is-invalid{border-color:#f87171 !important;box-shadow:0 0 0 2px rgba(248,113,113,.18)}
.cw-page .cw-input-group.is-invalid{border-color:#f87171 !important;box-shadow:0 0 0 2px rgba(248,113,113,.18)}
/* Banker Name: saved bankers of the selected bank */
.cw-page .cw-banker-pick{position:relative}
.cw-page .cw-banker-caret{display:flex;align-items:center;padding:0 .55rem;color:#94a3b8;font-size:.7rem;cursor:pointer}
.cw-page .cw-banker-pick input[readonly] ~ .cw-banker-caret,
.cw-page .cw-banker-pick input[disabled] ~ .cw-banker-caret{display:none}
.cw-page .cw-banker-menu{position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:60;max-height:240px;overflow-y:auto;
    background:#fff;border:1px solid #e2e8f0;border-radius:.5rem;box-shadow:0 10px 24px rgba(15,23,42,.12);padding:.25rem}
.cw-page .cw-banker-menu[hidden]{display:none}
.cw-page .cw-banker-opt{display:block;width:100%;text-align:left;border:0;background:none;padding:.45rem .6rem;border-radius:.375rem;cursor:pointer}
.cw-page .cw-banker-opt:hover,.cw-page .cw-banker-opt.is-active{background:#eff6ff}
.cw-page .cw-banker-opt-name{display:block;font-size:.84rem;font-weight:600;color:#0f172a}
.cw-page .cw-banker-opt-meta{display:block;font-size:.74rem;color:#64748b;margin-top:1px}
.cw-page .cw-banker-empty{padding:.5rem .6rem;font-size:.78rem;color:#64748b}
.cw-page .select2-container .select2-selection.is-invalid{border-color:#f87171 !important}
.cw-page .cw-consent-check{cursor:pointer;justify-content:flex-start}
.cw-page .cw-consent-check input{width:16px;height:16px;margin:0;flex:0 0 auto;accent-color:var(--theme-primary)}
.cw-page .cw-consent-check.is-invalid{border-color:#f87171 !important;box-shadow:0 0 0 2px rgba(248,113,113,.18)}
.cw-page .cw-actions .dropdown{position:relative;z-index:30}
.cw-page .cw-actions .dropdown-menu{z-index:40;min-width:220px}
.cw-page .cw-table-card .table-responsive,
.cw-page .cw-card{overflow:visible}
.cw-page .pill-pending{
    display:inline-flex;align-items:center;padding:.2rem .65rem;border-radius:999px;
    font-size:.72rem;font-weight:700;background:#FFF7ED;color:#C2410C;border:1px solid #FED7AA;
}
.cw-page .cw-pane-source-bar{
    display:flex;align-items:center;justify-content:flex-end;margin-bottom:.6rem;
}
.cw-page .cw-source-badge{
    display:inline-flex;align-items:center;gap:6px;padding:.28rem .75rem;border-radius:999px;
    font-size:.75rem;font-weight:700;letter-spacing:.01em;border:1px solid transparent;
}
.cw-page .cw-source-badge.is-direct{background:#ecfdf5;color:#047857;border-color:#a7f3d0}
.cw-page .cw-source-badge.is-vrm{background:#eef2ff;color:#4338ca;border-color:#c7d2fe}
.cw-page .cw-source-badge.is-connector{background:#fffbeb;color:#b45309;border-color:#fde68a}
.cw-page .cw-source-badge.is-default{background:#f1f5f9;color:#334155;border-color:#cbd5e1}
.cw-page .cw-hero{
    display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:start;gap:16px 20px;margin-bottom:1.1rem;
}
.cw-page .cw-back{
    width:40px;height:40px;border-radius:999px;border:1px solid var(--cw-border);background:#fff;
    color:#1e3a8a;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;flex-shrink:0;
}
.cw-page .cw-title{margin:0;font-size:var(--font-size-page-title,26px);font-weight:var(--font-bold,700);letter-spacing:var(--letter-spacing-tight,-.01em);line-height:1.25;color:#0f172a}
.cw-page .cw-subtitle{margin:.3rem 0 0;font-size:var(--font-size-subtitle,13px);color:#64748b;font-weight:var(--font-regular,400)}
.cw-page .cw-crumb{margin-top:8px;font-size:.78rem;color:#94a3b8}
.cw-page .cw-crumb a{color:#94a3b8;text-decoration:none}
.cw-page .cw-crumb a:hover{color:var(--cw-primary)}
.cw-page .cw-actions{display:flex;gap:10px;flex-wrap:nowrap;align-items:center;justify-content:flex-end}
.cw-page .cw-actions .dropdown{flex-shrink:0}
.cw-page .btn-ghost{
    height:40px;padding:0 14px;border-radius:10px;font-weight:600;font-size:.84rem;white-space:nowrap;
    border:1px solid #Dbe3f0;background:#fff;color:#334155;text-decoration:none;
    display:inline-flex;align-items:center;gap:7px;box-shadow:0 1px 2px rgba(15,23,42,.04);
}
.cw-page .btn-ghost i{color:var(--cw-primary);font-size:.95rem}
.cw-page .btn-close-lost-trigger{
    height:40px;padding:0 14px;border-radius:10px;font-weight:700;font-size:.84rem;white-space:nowrap;cursor:pointer;
    border:1px solid #fecaca;background:#fff;color:#b91c1c;
    display:inline-flex;align-items:center;gap:7px;box-shadow:0 1px 2px rgba(15,23,42,.04);
}
.cw-page .btn-close-lost-trigger:hover{background:#fef2f2;color:#991b1b;border-color:#fca5a5}
.cw-page .btn-close-lost-trigger i{font-size:.95rem}

#cwCloseLostModal .modal-content{
    border:0;border-radius:16px;overflow:hidden;box-shadow:0 20px 48px rgba(15,23,42,.18);
}
#cwCloseLostModal .modal-header{
    display:flex;align-items:center;gap:12px;padding:1rem 1.15rem;border-bottom:1px solid #fee2e2;background:#fff;
}
#cwCloseLostModal .cw-close-modal-icon{
    width:40px;height:40px;border-radius:12px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:#fef2f2;color:#dc2626;font-size:1.1rem;
}
#cwCloseLostModal .modal-title{margin:0;font-size:1.05rem;font-weight:700;color:#0f172a}
#cwCloseLostModal .modal-close{
    margin-left:auto;width:34px;height:34px;border:0;border-radius:10px;background:#f1f5f9;color:#64748b;
    display:inline-flex;align-items:center;justify-content:center;cursor:pointer;
}
#cwCloseLostModal .modal-close:hover{background:#e2e8f0;color:#0f172a}
#cwCloseLostModal .modal-body{padding:1.1rem 1.15rem 1rem;background:#fff}
#cwCloseLostModal .cw-close-warn{
    display:flex;align-items:flex-start;gap:10px;margin:0 0 1rem;padding:.75rem .9rem;
    border-radius:12px;border:1px solid #fecaca;background:#fef2f2;color:#7f1d1d;
    font-size:.82rem;line-height:1.45;
}
#cwCloseLostModal .cw-close-warn i{color:#dc2626;font-size:1rem;margin-top:.1rem;flex-shrink:0}
#cwCloseLostModal .cw-close-warn strong{color:#991b1b;font-weight:700}
#cwCloseLostModal .form-label{font-size:.82rem;font-weight:700;color:#334155;margin-bottom:.35rem}
#cwCloseLostModal .form-control{
    border-radius:10px;border:1px solid #dbe3f0;font-size:.9rem;font-weight:500;min-height:100px;resize:vertical;
}
#cwCloseLostModal .form-control:focus{
    border-color:#f87171;box-shadow:0 0 0 3px rgba(248,113,113,.18);
}
#cwCloseLostModal .modal-footer{
    display:flex;justify-content:flex-end;align-items:center;gap:10px;
    padding:.9rem 1.15rem;border-top:1px solid #eef2f7;background:#f8fafc;
}
#cwCloseLostModal .btn-close-cancel{
    height:42px;padding:0 16px;border-radius:10px;font-weight:700;font-size:.84rem;cursor:pointer;
    border:1px solid #dbe3f0;background:#fff;color:#334155;
    display:inline-flex;align-items:center;gap:6px;
}
#cwCloseLostModal .btn-close-cancel:hover{background:#f8fafc;border-color:#cbd5e1}
#cwCloseLostModal .btn-close-confirm{
    height:42px;padding:0 18px;border-radius:10px;font-weight:700;font-size:.84rem;cursor:pointer;border:0;color:#fff;
    background:linear-gradient(135deg,#ef4444,#b91c1c);
    display:inline-flex;align-items:center;gap:7px;
    box-shadow:0 8px 16px rgba(185,28,28,.28);
}
#cwCloseLostModal .btn-close-confirm:hover{filter:brightness(1.05);color:#fff}
.cw-page .btn-primary-cw{
    height:40px;padding:0 16px;border-radius:10px;font-weight:700;font-size:.84rem;border:0;color:#fff;white-space:nowrap;
    background:var(--cw-purple);display:inline-flex;align-items:center;gap:7px;
    box-shadow:0 6px 14px rgba(124,58,237,.28);
}
.cw-page .btn-link-cw{
    border:0;background:transparent;color:var(--cw-primary);font-weight:700;font-size:.82rem;
    display:inline-flex;align-items:center;gap:4px;padding:0;cursor:pointer;text-decoration:none;
}
.cw-page .btn-link-cw .btn-link-short{display:none}
.cw-page .cw-summary-card{
    background:#fff;border:1px solid rgba(226,232,240,.9);border-radius:16px;
    box-shadow:
        0 1px 2px rgba(15,23,42,.04),
        0 10px 28px rgba(148,163,184,.16),
        0 22px 48px rgba(148,163,184,.10);
    margin-bottom:1rem;overflow:hidden;
}
.cw-page .case-ribbon{
    display:flex;align-items:center;gap:0;padding:16px 14px 14px;
    background:linear-gradient(180deg,#F8FAFF 0%,#FFFFFF 100%);
}
.cw-page .case-ribbon .rb-lead{
    width:46px;height:46px;border-radius:12px;flex-shrink:0;margin-right:10px;
    background:linear-gradient(145deg,var(--theme-primary),#7C3AED);color:#fff;
    display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;
    box-shadow:0 8px 16px rgba(79,70,229,.28);
}
.cw-page .case-ribbon .rb-item{
    flex:1 1 0;min-width:0;padding:0 12px;border-right:1px solid #EEF2F7;
    display:flex;align-items:center;gap:10px;
}
.cw-page .case-ribbon .rb-item.rb-status{border-right:0;flex:0 0 auto;padding-right:4px;align-items:flex-start}
.cw-page .case-ribbon .rb-item:last-child{border-right:0}
.cw-page .case-ribbon .rb-ico{
    color:#2E5BFF;font-size:1.15rem;line-height:1;flex-shrink:0;
}
.cw-page .case-ribbon .rb-text{min-width:0;flex:1 1 auto}
.cw-page .case-ribbon .rb-label{
    font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;
    color:#6477C7;line-height:1.2;
}
.cw-page .case-ribbon .rb-value{
    font-size:.86rem;font-weight:700;margin-top:4px;display:flex;align-items:center;gap:6px;min-width:0;color:#0f172a;
}
.cw-page .case-ribbon .rb-value > span,.cw-page .case-ribbon .rb-value > a{
    overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
}
.cw-page .case-ribbon .rb-value a{color:var(--cw-primary);text-decoration:none}
.cw-page .case-ribbon .rb-copy{
    border:0;background:transparent;color:#94a3b8;padding:0;line-height:1;cursor:pointer;flex-shrink:0;
}
.cw-page .case-ribbon .rb-copy:hover{color:var(--cw-primary)}
.cw-page .status-pill{
    display:inline-flex;align-items:center;gap:4px;padding:.18rem .55rem;border-radius:999px;
    font-size:.7rem;font-weight:600;line-height:1.2;border:0;box-shadow:none;
    background:var(--theme-50);color:var(--theme-primary-hover);
}
.cw-page .status-pill.draft{background:#F1F5F9;color:#475569}
.cw-page .status-pill.login{background:var(--theme-100);color:var(--theme-primary-hover)}
.cw-page .status-pill.process{background:#F3E8FF;color:#7C3AED}
.cw-page .status-pill.query{background:#FFF7ED;color:#C2410C}
.cw-page .status-pill.ok{background:#ECFDF5;color:#059669}
.cw-page .status-pill.done{background:var(--theme-100);color:var(--theme-primary-deep)}
.cw-page .status-pill.bad{background:#FEF2F2;color:#DC2626}
.cw-page .doc-badge{
    display:inline-flex;align-items:center;gap:4px;font-size:.7rem;font-weight:600;
    padding:3px 8px;border-radius:6px;background:var(--theme-50);color:var(--cw-primary);line-height:1.2;
}
.cw-page .doc-badge.ok{background:#ecfdf5;color:#059669}
.cw-page .doc-badge.warn{background:#fff7ed;color:#c2410c}
.cw-page .doc-badge.bad{background:#fef2f2;color:#dc2626}
.cw-page .lender-chip{
    width:22px;height:22px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;
    font-size:.58rem;font-weight:700;flex-shrink:0;background:#EEF2FF;color:#4338CA;
}
.cw-page .lender-chip.hdfc{background:#FEF2F2;color:#B91C1C}
.cw-page .lender-chip.icici{background:#FFF7ED;color:#C2410C}
.cw-page .lender-chip.sbi{background:var(--theme-50);color:var(--theme-primary-hover)}
.cw-page .lender-chip.axis{background:#F5F3FF;color:#7C3AED}
.cw-page .doc-type-ico{color:#1E3A8A;font-size:.95rem}
.cw-page .cw-table-card .card-header,
.cw-page .cw-table-card > .sec-head{padding:.85rem 1.15rem .75rem !important}
.cw-page .cw-table-card .cw-table-wrap{padding:.2rem 1.15rem .85rem}
.cw-page .cw-table-card .table-responsive{
    border:1px solid #E2E8F0;border-radius:12px;overflow:auto;background:#fff;
}
.cw-page .cw-table-card .table{
    margin:0;background:#fff;border-collapse:separate;border-spacing:0;width:100%;
}
.cw-page .cw-table-card .table > :not(caption) > * > *{padding:.6rem .7rem;border:0}
.cw-page .cw-table-card .table thead th{
    font-size:.74rem;text-transform:none;letter-spacing:0;color:#475569;font-weight:600;
    background:#fff;border-bottom:1px solid #E2E8F0;white-space:nowrap;text-align:left;
    padding:.6rem .75rem;
}
.cw-page .cw-table-card .table thead th.text-end,
.cw-page .cw-table-card .table tbody td.text-end{text-align:right}
.cw-page .cw-table-card .table thead th:first-child{padding-left:1rem}
.cw-page .cw-table-card .table thead th:last-child{padding-right:1rem}
.cw-page .cw-table-card .table tbody td{
    font-size:.84rem;color:#0f172a;vertical-align:middle;background:#fff;
    border-bottom:1px solid #E8EEF5;padding:.6rem .75rem;text-align:left;
}
.cw-page .cw-table-card .table tbody td:first-child{padding-left:1rem}
.cw-page .cw-table-card .table tbody td:last-child{padding-right:1rem}
.cw-page .cw-table-card .table tbody tr:last-child td{border-bottom:0}
.cw-page .cw-table-card .table tbody tr:hover td{background:#F8FAFC}
.cw-page .cw-lender-table{
    table-layout:fixed;width:100%;border-collapse:separate;border-spacing:0;
}
.cw-page .cw-lender-table thead th,
.cw-page .cw-lender-table tbody td{
    padding:.7rem .85rem !important;vertical-align:middle !important;
    text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
}
.cw-page .cw-lender-table thead th.text-end,
.cw-page .cw-lender-table tbody td.text-end{text-align:right !important}
.cw-page .cw-lender-table .cw-lender-name{font-weight:600;color:#0f172a}
.cw-page .cw-lender-table .cw-lender-amt{font-variant-numeric:tabular-nums;font-weight:600}
.cw-page .cw-login-id{
    display:inline-flex;align-items:center;max-width:100%;padding:.2rem .55rem;border-radius:8px;
    background:#ecfdf5;border:1px solid #a7f3d0;color:#047857;font-size:.78rem;font-weight:700;
    font-variant-numeric:tabular-nums;word-break:break-all;
}
.cw-page .cw-login-id.is-missing{
    background:#fff7ed;border-color:#fed7aa;color:#c2410c;font-weight:600;
}
.cw-page .cw-lender-table .status-pill{display:inline-flex;max-width:100%}
.cw-page .cw-lender-table tbody tr{background:#fff}
.cw-page .cw-lender-table tbody tr:nth-child(even) td{background:#fff}
.cw-page .cw-lender-actions{display:inline-flex;justify-content:flex-end}
.cw-page .cw-lender-menu{
    min-width:220px;padding:.4rem;border:1px solid #e2e8f0;border-radius:12px;
    box-shadow:0 12px 28px rgba(15,23,42,.14);background:#fff;
}
.cw-page .cw-lender-menu .dropdown-item{
    display:flex;align-items:center;width:100%;border-radius:8px;font-size:.84rem;font-weight:500;
}
.cw-page .cw-lender-menu .dropdown-item i{opacity:.75}
.cw-page .cw-lender-menu .dropdown-item.text-danger{color:#dc2626}
.cw-page .cw-lender-apps-head{
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;
}
.cw-page .cw-lender-apps-tools{
    display:inline-flex;align-items:center;gap:10px;flex-wrap:wrap;margin-left:auto;
}
.cw-page .cw-lender-bank-chip{
    display:inline-flex;align-items:center;gap:7px;height:36px;padding:0 12px;border-radius:10px;
    border:1px solid #e2e8f0;background:#fff;color:#0f172a;font-size:.82rem;font-weight:700;
}
.cw-page .cw-lender-bank-chip i{color:#0f766e}
.cw-page .cw-lender-bank-select{
    height:36px;padding:0 32px 0 12px;border-radius:10px;border:1px solid #e2e8f0;background:#fff #fff;
    color:#0f172a;font-size:.82rem;font-weight:700;appearance:none;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%2364748b' viewBox='0 0 16 16'%3E%3Cpath d='M1.5 5.5l6 6 6-6'/%3E%3C/svg%3E");
    background-repeat:no-repeat;background-position:right 10px center;
}
.cw-page .cw-lender-amt-chip{
    display:inline-flex;align-items:center;gap:8px;min-height:36px;padding:6px 12px;border-radius:10px;
    border:1px solid #e2e8f0;background:#fff;color:#0f172a;font-variant-numeric:tabular-nums;
}
.cw-page .cw-lender-amt-chip .cw-lender-amt-label{
    color:#64748b;font-size:.68rem;font-weight:700;letter-spacing:.02em;text-transform:uppercase;line-height:1.1;white-space:nowrap;
}
.cw-page .cw-lender-amt-chip .cw-lender-amt-value{
    color:#0f172a;font-size:.86rem;font-weight:800;line-height:1.1;white-space:nowrap;
}
.cw-page .cw-lender-amt-chip.is-recommended{
    border-color:#cce8e3;background:#f3fbf9;
}
.cw-page .cw-lender-amt-chip.is-recommended .cw-lender-amt-value{color:#0f766e}
.cw-page .cw-login-bar{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 12px;
    margin:0 0 .55rem;padding:.45rem .7rem;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;
}
.cw-page .cw-login-bar-left,
.cw-page .cw-login-bar-right{display:inline-flex;align-items:center;gap:8px;flex-wrap:wrap;min-width:0}
.cw-page .cw-login-bar-label{font-size:.68rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.02em}
.cw-page .cw-login-bar .cw-login-id{
    min-height:26px;padding:.1rem .55rem;border-radius:8px;background:#fff;border:1px solid #e2e8f0;
    color:#0f172a;font-size:.72rem;font-weight:600;
}
.cw-page .cw-login-bar .cw-login-id.is-missing{
    background:#fff;border-color:#e2e8f0;color:#94a3b8;font-weight:500;
}
.cw-page .cw-login-added{
    display:inline-flex;align-items:center;gap:3px;height:22px;padding:0 8px;border-radius:999px;
    background:#dcfce7;color:#15803d;font-size:.66rem;font-weight:700;
}
.cw-page .cw-login-edit{
    width:26px;height:26px;border-radius:7px;border:1px solid #e2e8f0;background:#fff;color:#64748b;
    display:inline-flex;align-items:center;justify-content:center;padding:0;
}
.cw-page .cw-login-edit:hover{border-color:#94a3b8;color:#0f172a;background:#f8fafc}
.cw-page .cw-login-bar-right .cw-stage-updated{font-size:.7rem;color:#64748b;font-weight:600}
.cw-page .cw-stage-query-pills{
    display:inline-flex;align-items:center;gap:0;padding:2px;border-radius:999px;background:#f1f5f9;border:1px solid #e2e8f0;
}
.cw-page .cw-stage-query-pill{
    height:24px;padding:0 8px;border-radius:999px;color:#94a3b8;font-size:.66rem;font-weight:700;
    display:inline-flex;align-items:center;gap:3px;white-space:nowrap;pointer-events:none;
}
.cw-page .cw-stage-query-pill.is-active.is-none{background:#dcfce7;color:#15803d}
.cw-page .cw-stage-query-pill.is-active.is-query{background:#dbeafe;color:#1d4ed8}
.cw-page .cw-stage-query-wrap{display:inline-flex;align-items:center;gap:6px;max-width:100%;min-width:0;flex-wrap:wrap}
.cw-page .cw-stage-remark-chip{
    -webkit-appearance:none;appearance:none;box-sizing:border-box;max-width:100%;
    height:28px;margin:0;padding:0 10px;border-radius:999px;border:1px solid #e2e8f0;
    background:#f8fafc;color:#64748b;display:inline-flex;align-items:center;gap:5px;
    text-align:left;cursor:pointer;font:inherit;line-height:1;min-width:0;
}
.cw-page .cw-stage-remark-chip i{font-size:.72rem;flex-shrink:0}
.cw-page .cw-stage-remark-chip.has-text{
    background:#f1f5f9;border-color:#e2e8f0;color:#334155;
}
.cw-page .cw-stage-remark-chip.has-text.is-query{
    background:#eff6ff;border-color:#93c5fd;color:#1d4ed8;
}
.cw-page .cw-stage-remark-chip.is-empty{
    background:#fff;border-style:dashed;border-color:#cbd5e1;color:#64748b;
}
.cw-page .cw-stage-remark-chip:hover{
    border-color:#94a3b8;background:#fff;color:#0f172a;
}
.cw-page .cw-stage-remark-chip.has-text.is-query:hover{
    border-color:#60a5fa;background:#dbeafe;color:#1e40af;
}
.cw-page .cw-stage-remark-chip.is-readonly{cursor:default}
.cw-page .cw-stage-remark-chip.is-readonly:hover{border-color:#e2e8f0;background:#f8fafc;color:#64748b}
.cw-page .cw-stage-remark-ph{
    color:inherit;font-size:.7rem;font-weight:700;white-space:nowrap;
}
.cw-page .cw-stage-remark-text{
    color:inherit;font-size:.7rem;font-weight:600;
    overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;
}
.cw-page .cw-stage-upload-wrap{display:inline-flex;align-items:center;gap:5px;max-width:100%;min-width:0;flex-wrap:wrap}
.cw-page .cw-stage-sanction-block{display:flex;flex-direction:column;align-items:flex-start;gap:4px;min-width:0;max-width:100%}
.cw-page .cw-stage-sanction-meta{
    display:flex;align-items:baseline;gap:6px;padding-left:2px;min-width:0;max-width:100%;
}
.cw-page .cw-stage-sanction-label{
    color:#64748b;font-size:.62rem;font-weight:700;letter-spacing:.02em;text-transform:uppercase;white-space:nowrap;
}
.cw-page .cw-stage-sanction-value{
    color:#15803d;font-size:.7rem;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap;
}
.cw-page .cw-stage-upload-chip{
    -webkit-appearance:none;appearance:none;box-sizing:border-box;max-width:100%;
    height:28px;margin:0;padding:0 10px;border-radius:999px;border:1px solid #c7d2fe;
    background:#eef2ff;color:#3730a3;display:inline-flex;align-items:center;gap:5px;
    text-align:left;cursor:pointer;font:inherit;line-height:1;min-width:0;
}
.cw-page .cw-stage-upload-chip i{font-size:.72rem;flex-shrink:0}
.cw-page .cw-stage-upload-chip.is-empty{
    background:#fff;border-style:dashed;border-color:#a5b4fc;color:#4338ca;
}
.cw-page .cw-stage-upload-chip.has-file{
    background:#ecfdf5;border-color:#86efac;border-style:solid;color:#15803d;
}
.cw-page .cw-stage-upload-chip:hover{border-color:#6366f1;background:#e0e7ff;color:#312e81}
.cw-page .cw-stage-upload-chip.has-file:hover{border-color:#16a34a;background:#dcfce7;color:#166534}
.cw-page .cw-stage-status-menu .dropdown-item.disabled{
    opacity:.55;cursor:not-allowed;pointer-events:auto;
}
.cw-page .cw-stage-icon-btn.is-query{border-color:#93c5fd;background:#eff6ff;color:#1d4ed8}
.cw-page .cw-stage-icon-btn.is-query i{color:#2563eb}
.cw-action-tip{
    position:fixed;z-index:30000;background:#0f172a;color:#fff;font-size:.75rem;font-weight:600;line-height:1.2;
    border-radius:8px;padding:6px 10px;white-space:nowrap;pointer-events:none;
    box-shadow:0 8px 20px rgba(15,23,42,.22);opacity:0;transition:opacity .12s ease;
}
.cw-action-tip.is-on{opacity:1}
.cw-action-tip::after{
    content:'';position:absolute;top:100%;left:50%;transform:translateX(-50%);
    border:6px solid transparent;border-top-color:#0f172a;
}
.cw-page .cw-stage-icon-btn.is-update{
    min-width:0;padding:0 8px;border-color:#c7d2fe;background:#eef2ff;color:#3730a3;gap:4px;
}
.cw-page .cw-stage-icon-btn.is-update i{color:#4f46e5}
.cw-page .cw-stage-icon-btn.is-update span{font-size:.66rem;font-weight:700;white-space:nowrap}
.cw-page .cw-stage-status-menu{
    min-width:150px;padding:.35rem;border:1px solid #e2e8f0;border-radius:10px;
    box-shadow:0 10px 24px rgba(15,23,42,.12);
}
.cw-page .cw-stage-status-menu .dropdown-item{
    display:flex;align-items:center;gap:6px;border-radius:7px;font-size:.76rem;font-weight:600;padding:.4rem .55rem;
}
.cw-page .cw-stage-status-menu .dropdown-item.active{background:#f1f5f9;color:#0f172a}
.cw-page .cw-stage-status-menu .dropdown-item i{font-size:.78rem;opacity:.8}
.cw-page .cw-stage-table{table-layout:fixed;width:100%}
.cw-page .cw-stage-table-wrap{
    margin:0;width:100%;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#fff;
}
.cw-page .cw-table-card .table-responsive.cw-stage-table-wrap{
    margin:0;width:100%;border:1px solid #e2e8f0;border-radius:10px;
}
.cw-page .cw-stage-table-modern thead th{background:#f1f5f9 !important;border-bottom:1px solid #e2e8f0 !important}
.cw-page .cw-stage-table-modern tbody td{border-bottom:1px solid #f1f5f9 !important}
.cw-page .cw-stage-table-modern tbody tr:last-child td{border-bottom:0 !important}
.cw-page .cw-stage-table thead th,
.cw-page .cw-stage-table tbody td{
    padding:.55rem .7rem !important;vertical-align:middle !important;text-align:left !important;
}
.cw-page .cw-stage-table tbody td{white-space:normal !important;background:#fff !important}
.cw-page .cw-stage-table thead th{
    color:#334155 !important;font-size:.72rem !important;font-weight:700 !important;
    text-transform:none !important;letter-spacing:0 !important;padding:.6rem .7rem !important;
}
.cw-page .cw-stage-table thead th:first-child,
.cw-page .cw-stage-table tbody td:first-child{padding-left:.85rem !important}
.cw-page .cw-stage-table thead th:last-child,
.cw-page .cw-stage-table tbody td:last-child{padding-right:.85rem !important}
.cw-page .cw-stage-table .cw-stage-updated{font-size:.7rem;color:#64748b;font-weight:600;white-space:nowrap}
.cw-page .cw-stage-table .cw-stage-actions{display:inline-flex;align-items:center;gap:5px;flex-wrap:wrap}
.cw-page .cw-stage-row.is-locked td{opacity:.62}
.cw-page .cw-stage-row.is-active td,
.cw-page .cw-stage-row.is-done td{opacity:1}
.cw-page .cw-stage-name{
    display:inline-flex;align-items:center;gap:7px;font-weight:700;color:#0f172a;font-size:.82rem;
}
.cw-page .cw-stage-ico{
    width:22px;height:22px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;
    background:#f1f5f9;color:#475569;font-size:.78rem;
}
.cw-page .cw-stage-row.is-done .cw-stage-ico{background:#dcfce7;color:#15803d}
.cw-page .cw-stage-row.is-active .cw-stage-ico{background:#ffedd5;color:#c2410c}
.cw-page .cw-stage-dot{
    width:15px;height:15px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;
}
.cw-page .cw-stage-dot.is-done{background:#16a34a;color:#fff}
.cw-page .cw-stage-dot.is-done i{font-size:.58rem;line-height:1}
.cw-page .cw-stage-dot.is-active{border:2px solid #15803d;background:#fff}
.cw-page .cw-stage-dot.is-locked{border:2px solid #cbd5e1;background:#f8fafc}
.cw-page .cw-stage-status{
    display:inline-flex;align-items:center;gap:4px;height:24px;padding:0 8px;border-radius:999px;
    font-size:.68rem;font-weight:700;white-space:nowrap;
}
.cw-page .cw-stage-status.is-completed{background:#dcfce7;color:#15803d}
.cw-page .cw-stage-status.is-progress{background:#ffedd5;color:#c2410c}
.cw-page .cw-stage-status.is-query{background:#dbeafe;color:#1d4ed8}
.cw-page .cw-stage-status.is-locked{background:#f1f5f9;color:#64748b}
.cw-page .cw-stage-status.is-rejected{background:#fee2e2;color:#b91c1c}
.cw-page .cw-stage-status i{font-size:.65rem}
.cw-page .cw-stage-status-wrap{display:flex;flex-direction:column;align-items:flex-start;gap:2px}
.cw-page .cw-stage-status-form{margin:0}
.cw-page .cw-stage-status-select{
    appearance:none;-webkit-appearance:none;height:24px;min-width:96px;padding:0 22px 0 8px;border-radius:999px;
    border:1px solid transparent;font-size:.68rem;font-weight:700;cursor:pointer;line-height:1;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 16 16'%3E%3Cpath fill='%23475569' d='M4.5 6l3.5 3.5L11.5 6'/%3E%3C/svg%3E");
    background-repeat:no-repeat;background-position:right 7px center;background-size:10px;
}
.cw-page .cw-stage-status-select.is-completed{background-color:#dcfce7;color:#15803d;border-color:#86efac}
.cw-page .cw-stage-status-select.is-pending,
.cw-page .cw-stage-status-select.is-progress{background-color:#ffedd5;color:#c2410c;border-color:#fdba74}
.cw-page .cw-stage-status-select.is-query{background-color:#dbeafe;color:#1d4ed8;border-color:#93c5fd}
.cw-page .cw-stage-status-select.is-locked{background-color:#f1f5f9;color:#64748b;border-color:#e2e8f0}
.cw-page .cw-stage-add-note{
    display:inline-flex;align-items:center;gap:3px;padding:0;border:0;background:transparent;line-height:1.2;
    color:#0D9488;font-size:.68rem;font-weight:700;cursor:pointer;
}
.cw-page .cw-stage-add-note:hover{color:#0f766e;text-decoration:underline}
.cw-page .cw-stage-add-note i{font-size:.72rem}
.cw-page .cw-stage-icon-btn{
    height:28px;min-width:34px;padding:0 7px;border-radius:7px;border:1px solid #e2e8f0;background:#fff;color:#334155;
    font-size:.7rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:3px;
}
.cw-page .cw-stage-icon-btn:hover{border-color:#94a3b8;background:#f8fafc;color:#0f172a}
.cw-page .cw-stage-icon-btn i{color:#64748b;font-size:.78rem}
.cw-page .cw-stage-query-toggle{
    display:inline-flex;align-items:center;gap:0;padding:2px;border-radius:999px;background:#f1f5f9;border:1px solid #e2e8f0;
}
.cw-page .cw-stage-query-toggle form{margin:0}
.cw-page .cw-stage-query-btn{
    height:28px;padding:0 10px;border:0;border-radius:999px;background:transparent;color:#64748b;
    font-size:.7rem;font-weight:700;display:inline-flex;align-items:center;gap:4px;cursor:pointer;white-space:nowrap;
}
.cw-page .cw-stage-query-btn:disabled{cursor:default;opacity:.85}
.cw-page .cw-stage-query-btn.is-active.is-none{background:#dcfce7;color:#15803d;box-shadow:0 1px 2px rgba(15,23,42,.06)}
.cw-page .cw-stage-query-btn.is-active.is-query{background:#dbeafe;color:#1d4ed8;box-shadow:0 1px 2px rgba(15,23,42,.06)}
.cw-page .cw-stage-remarks{display:flex;flex-direction:column;gap:6px;min-width:0}
.cw-page .cw-stage-remark-item{
    font-size:.8rem;font-weight:500;color:#334155;line-height:1.35;
    padding:.35rem .55rem;border-radius:8px;background:#f8fafc;border:1px solid #eef2f7;
}
.cw-page .cw-stage-remark-form{margin:0}
.cw-page .cw-stage-remark-add{display:flex;align-items:center;gap:6px;min-width:0}
.cw-page .cw-stage-remark-input{
    flex:1;min-width:0;height:32px;padding:0 .7rem;border-radius:8px;border:1px solid #e2e8f0;
    font-size:.8rem;color:#0f172a;background:#fff;
}
.cw-page .cw-stage-remark-input:focus{outline:0;border-color:#94a3b8;box-shadow:0 0 0 2px rgba(148,163,184,.25)}
.cw-page .cw-stage-remark-btn{
    width:32px;height:32px;border-radius:8px;border:1px solid #0D9488;background:#0D9488;color:#fff;
    display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;padding:0;
}
.cw-page .cw-stage-remark-btn:hover{background:#0f766e;border-color:#0f766e;color:#fff}
.cw-page .cw-stage-comment-count{
    display:inline-flex;align-items:center;gap:5px;height:30px;padding:0 10px;border-radius:8px;
    border:1px solid #e2e8f0;background:#fff;color:#475569;font-size:.78rem;font-weight:700;
}
.cw-page .cw-stage-updated i{margin-right:4px;color:#94a3b8;font-size:.78rem}
.cw-page .cw-stage-has-query{
    display:inline-flex;align-items:center;gap:6px;margin:2px 0 4px;
    font-size:.74rem;font-weight:700;color:#475569;cursor:pointer;user-select:none;
}
.cw-page .cw-stage-has-query input{margin:0;accent-color:#0D9488}
.cw-page .cw-stage-batch-hint{
    font-size:.72rem;font-weight:600;color:#94a3b8;font-style:italic;
}
.cw-page .cw-stage-batch-bar{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;
    margin:0;padding:.85rem 1.1rem;border-top:1px solid #eef2f7;background:#f8fafc;
}
.cw-page .cw-stage-batch-copy{display:flex;flex-direction:column;gap:2px;min-width:0}
.cw-page .cw-stage-batch-copy strong{font-size:.84rem;color:#0f172a}
.cw-page .cw-stage-batch-copy span{font-size:.76rem;color:#64748b}
.cw-page .cw-stage-batch-save{height:36px;padding:0 14px}
.cw-page .cw-stage-row.is-process-batch td{background:#fcfffe !important}
.cw-page .cw-stage-row.is-pms-rejected{background:#fff7f7}
.cw-page .cw-stage-dot.is-rejected{background:#fecaca;color:#b91c1c;border-color:#f87171}
.cw-page .cw-stage-reason{
    display:block;margin-top:4px;max-width:420px;
    font-size:.78rem;font-weight:600;color:#9f1239;line-height:1.35;
    word-break:break-word;
}
.cw-page .cw-stage-actions{display:inline-flex;align-items:center;gap:5px;flex-wrap:wrap}
.cw-page .cw-stage-btn{
    height:28px;padding:0 9px;border-radius:7px;border:1px solid #e2e8f0;background:#fff;color:#0f172a;
    font-size:.72rem;font-weight:600;display:inline-flex;align-items:center;gap:5px;box-shadow:none;
}
.cw-page .cw-stage-btn:hover{border-color:#94a3b8;background:#f8fafc;color:#0f172a}
.cw-page .cw-stage-btn i{font-size:.78rem;color:#64748b}
.cw-page .cw-stage-btn.is-complete{
    border-color:#86efac;background:#f0fdf4;color:#166534;
}
.cw-page .cw-stage-btn.is-complete:hover{background:#dcfce7;border-color:#4ade80}
.cw-page .cw-stage-btn.is-complete i{color:#16a34a}
.cw-page .cw-stage-dash{color:#94a3b8;font-weight:600;font-size:.78rem}
.cw-page .cw-stage-muted{font-size:.74rem;color:#94a3b8;font-weight:500}
.cw-page .cw-stage-optional{font-size:.74rem;color:#2563eb;font-style:italic;font-weight:500}
.cw-page .cw-stage-note{font-size:.76rem;color:#334155;font-weight:500;line-height:1.3;display:inline-block;max-width:100%}
.cw-page .cw-stage-note-label{color:#64748b;font-weight:600}
.cw-page .cw-stage-amt{
    display:inline-flex;align-items:center;gap:3px;font-size:.76rem;font-weight:700;color:#0f172a;
    font-variant-numeric:tabular-nums;
}
.cw-page .cw-stage-details{display:flex;flex-direction:column;align-items:flex-start;gap:2px;min-width:0}
.cw-page .cw-stage-file{
    display:inline-flex;align-items:center;gap:4px;max-width:100%;padding:.18rem .55rem;border-radius:999px;
    background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;font-size:.7rem;font-weight:700;
    cursor:pointer;appearance:none;
}
.cw-page .cw-stage-file:hover{background:#dbeafe;color:#1e40af}
.cw-page .cw-stage-updated{font-size:.74rem;color:#475569;font-weight:500;white-space:nowrap}
.cw-page .cw-stage-complete-form{margin:0;display:inline-flex}
.cw-page .cw-stage-table .cw-login-id{padding:.12rem .4rem;border-radius:6px;font-size:.7rem}
.cw-page .cw-disb-locked{
    display:flex;align-items:flex-start;gap:12px;padding:1rem 1.1rem;margin:.35rem 0 .2rem;
    border-radius:12px;background:#f8fafc;border:1px dashed #cbd5e1;color:#64748b;
}
.cw-page .cw-disb-locked i{font-size:1.1rem;color:#94a3b8;margin-top:2px}
.cw-page .cw-disb-locked strong{display:block;color:#334155;font-size:.9rem;margin-bottom:2px}
.cw-page .cw-disb-locked div div{font-size:.8rem;line-height:1.4}
.cw-page .cw-disb-card .cw-table-wrap{padding-bottom:.55rem}
.cw-page .cw-disb-card .cw-stage-table-wrap{margin:0;width:100%}
.cw-page .cw-disb-table thead th{
    background:#f1f5f9 !important;border-bottom:1px solid #e2e8f0 !important;
    color:#334155 !important;font-size:.72rem !important;font-weight:700 !important;
    letter-spacing:.01em !important;text-transform:none !important;
    padding:.6rem .7rem !important;vertical-align:middle !important;text-align:left !important;
}
.cw-page .cw-disb-table thead th:first-child,
.cw-page .cw-disb-table tbody td:first-child{padding-left:.85rem !important}
.cw-page .cw-disb-table thead th:last-child,
.cw-page .cw-disb-table tbody td:last-child{padding-right:.85rem !important;text-align:left !important}
.cw-page .cw-disb-table tbody td{
    padding:.55rem .7rem !important;vertical-align:middle !important;text-align:left !important;
}
.cw-page .cw-disb-table .cw-stage-actions{justify-content:flex-start}
.cw-page .cw-table-card .cw-table-note{
    padding:.55rem .15rem 0;margin-top:.35rem;font-size:.75rem;color:#94A3B8;font-style:italic;border-top:0;
}
.cw-page .cw-table-card .cw-table-note i{font-style:normal;margin-right:4px;color:#94A3B8}
.cw-page .cw-table-card .btn-action{
    width:28px;height:28px;padding:0;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;
    border:1px solid #CBD5E1;background:#fff;color:#334155;
}
.cw-page .cw-table-card .btn-action:hover{border-color:var(--theme-300);color:#1E3A8A;background:var(--theme-100)}
.cw-page .cw-table-card .btn-download{
    width:30px;height:30px;padding:0;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;
    border:1px solid var(--theme-300);background:var(--theme-100);color:#1E3A8A;
}
.cw-page .cw-table-card .btn-download:hover{background:var(--theme-200);color:#1E3A8A}
.cw-page .cw-progress{
    --cw-dot:34px;
    display:flex;align-items:flex-start;gap:0;padding:10px 12px 16px;
    border-top:1px solid #EEF2F7;width:100%;
}
.cw-page .cw-step{
    flex:1 1 0;min-width:0;text-align:center;position:relative;padding:0 4px;
    font-size:.7rem;font-weight:700;color:#94a3b8;
}
.cw-page .cw-step .dot{
    width:var(--cw-dot);height:var(--cw-dot);border-radius:999px;margin:0 auto 8px;
    display:flex;align-items:center;justify-content:center;box-sizing:border-box;
    background:#F8FAFC;border:2px solid #E2E8F0;color:#94a3b8;font-size:.9rem;
    position:relative;z-index:1;flex-shrink:0;line-height:1;
}
.cw-page .cw-step .dot i{line-height:1;display:block}
.cw-page .cw-step .step-label{
    color:#0f172a;line-height:1.25;overflow-wrap:anywhere;word-break:break-word;
}
.cw-page .cw-step .step-at{display:block;margin-top:4px;font-size:.6rem;font-weight:600;color:#94a3b8;line-height:1.2}
.cw-page .cw-step.done .step-label{color:#059669}
.cw-page .cw-step.done .dot{
    background:#10B981;border-color:#10B981;color:#fff;
    box-shadow:0 4px 10px rgba(16,185,129,.28);
}
.cw-page .cw-step.active .step-label{color:var(--theme-primary-hover)}
.cw-page .cw-step.active .dot{
    background:var(--theme-primary);border-color:var(--theme-primary);color:#fff;
    box-shadow:0 0 0 4px var(--theme-primary-ring),0 6px 14px var(--theme-primary-ring);
}
.cw-page .cw-step.todo .step-label{color:#94a3b8}
.cw-page .cw-step.rejected{color:#dc2626}
.cw-page .cw-step.rejected .step-label{color:#dc2626}
.cw-page .cw-step.rejected .dot{background:#EF4444;border-color:#EF4444;color:#fff}
.cw-page .cw-step:not(:last-child)::after{
    content:'';position:absolute;z-index:0;pointer-events:none;
    top:calc(var(--cw-dot) / 2);left:calc(50% + (var(--cw-dot) / 2));
    width:calc(100% - var(--cw-dot));height:2px;transform:translateY(-50%);
    background:#E2E8F0;
}
.cw-page .cw-step.done:not(:last-child)::after{background:#10B981}
.cw-page .cw-step.active:not(:last-child)::after{background:#E2E8F0}
.cw-page .cw-tabs{
    display:flex;align-items:center;width:100%;gap:0;overflow-x:auto;
    margin-bottom:1rem;padding:6px;background:#fff;border:1px solid rgba(226,232,240,.85);
    border-radius:999px;
    box-shadow:
        0 1px 2px rgba(15,23,42,.04),
        0 10px 28px rgba(148,163,184,.16);
    scrollbar-width:none;
}
.cw-page .cw-tabs::-webkit-scrollbar{display:none}
.cw-page .cw-tab{
    position:relative;flex:1 1 0;min-width:max-content;justify-content:center;
    border:0;background:transparent;color:#4F46E5;
    border-radius:999px;padding:10px 14px;font-size:.8rem;font-weight:650;
    display:inline-flex;align-items:center;gap:7px;cursor:pointer;white-space:nowrap;
    line-height:1.15;transition:background .15s ease,color .15s ease,box-shadow .15s ease;
}
.cw-page .cw-tab i{font-size:1rem;color:#4F46E5;line-height:1}
.cw-page .cw-tab:not(.active):not(:first-child)::before{
    content:'';position:absolute;left:0;top:50%;transform:translateY(-50%);
    width:1px;height:16px;background:#E2E8F0;pointer-events:none;
}
.cw-page .cw-tab:hover:not(.active){color:#3730A3;background:#F5F3FF}
.cw-page .cw-tab:hover:not(.active) i{color:#3730A3}
.cw-page .cw-tab.active{
    background:var(--theme-primary);color:#fff;
    box-shadow:0 8px 16px var(--theme-primary-ring);z-index:1;
}
.cw-page .cw-tab.active i{color:#fff}
.cw-page .cw-tab.active + .cw-tab::before,
.cw-page .cw-tab.active::before{display:none}
.cw-page .cw-tab .cw-tab-lock{
    font-size:.68rem;opacity:.75;margin-left:1px;
}
.cw-page .cw-tab.is-locked:not(.active) .cw-tab-lock{color:#b45309}
.cw-page .cw-tab.active .cw-tab-lock{color:#fff;opacity:.9}
.cw-page .cw-subnav{
    display:flex;flex-wrap:wrap;gap:6px;margin:0 0 .85rem;padding:.55rem;
    background:#fff;border:1px solid #e8edf5;border-radius:12px;
}
.cw-page .cw-subnav-btn{
    height:34px;padding:0 12px;border-radius:999px;border:1px solid #e2e8f0;
    background:#f8fafc;color:#475569;font-size:.78rem;font-weight:700;
    display:inline-flex;align-items:center;gap:6px;cursor:pointer;
}
.cw-page .cw-subnav-btn:hover{background:#fff;color:#0f172a}
.cw-page .cw-subnav-btn.active{
    background:var(--theme-primary,#0f766e);border-color:transparent;color:#fff;
}
/* Banking: 4 tabs → neat 2×2 on small screens (avoid 3+1 wrap) */
@media (max-width:767.98px){
    .cw-page .cw-subnav.cw-subnav--quad{
        display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:.6rem;
    }
    .cw-page .cw-subnav.cw-subnav--quad .cw-subnav-btn{
        width:100%;height:38px;justify-content:center;padding:0 8px;
        font-size:.76rem;border-radius:10px;white-space:nowrap;
    }
}
.cw-page .cw-section{display:none}
.cw-page .cw-section.is-active{display:block}

/* Party dropdown (Applicant / Co-Applicant) — custom menu matches pill chip */
.cw-page .cw-party-dd{position:relative;display:inline-block;vertical-align:middle;min-width:8.75rem;max-width:100%}
.cw-page .cw-party-dd .cw-party-chip{
    display:inline-flex;align-items:center;justify-content:space-between;gap:6px;
    width:100%;min-width:8.75rem;height:30px;padding:0 10px 0 12px;margin:0;
    border-radius:999px;border:1px solid transparent;font-size:11px;font-weight:700;
    line-height:1;cursor:pointer;background-image:none!important;
    appearance:none;-webkit-appearance:none;
}
.cw-page .cw-party-dd .cw-party-chip i{font-size:10px;opacity:.75;transition:transform .15s ease;flex-shrink:0}
.cw-page .cw-party-dd.is-open .cw-party-chip i{transform:rotate(180deg)}
.cw-page .cw-party-dd.is-app .cw-party-chip{
    border-color:#bae6fd;background:#e0f2fe;color:#075985;
}
.cw-page .cw-party-dd.is-co .cw-party-chip{
    border-color:#ddd6fe;background:#ede9fe;color:#5b21b6;
}
.cw-page .cw-party-dd.is-open.is-app .cw-party-chip{
    box-shadow:0 0 0 3px rgba(14,165,233,.18);
}
.cw-page .cw-party-dd.is-open.is-co .cw-party-chip{
    box-shadow:0 0 0 3px rgba(139,92,246,.18);
}
.cw-page .cw-party-dd .cw-party-chip:focus{
    outline:none;box-shadow:0 0 0 3px rgba(14,165,233,.18);
}
.cw-page .cw-party-dd.is-co .cw-party-chip:focus{
    box-shadow:0 0 0 3px rgba(139,92,246,.18);
}
.cw-page .cw-party-dd .cw-party-chip:disabled{opacity:.65;cursor:not-allowed}
.cw-page .cw-party-menu{
    display:none;position:absolute;z-index:50;top:calc(100% + 4px);left:0;right:0;
    width:100%;box-sizing:border-box;padding:4px;border-radius:14px;border:1px solid #e2e8f0;
    background:#fff;box-shadow:0 12px 28px rgba(15,23,42,.14);
}
.cw-page .cw-party-dd.is-open .cw-party-menu{display:block}
.cw-page .cw-party-menu[hidden]{display:none!important}
.cw-page .cw-party-menu button{
    display:flex;align-items:center;width:100%;border:0;background:transparent;
    border-radius:999px;padding:7px 12px;font-size:11px;font-weight:700;
    color:#334155;text-align:left;cursor:pointer;
}
.cw-page .cw-party-menu button:hover{background:#f1f5f9;color:#0f172a}
.cw-page .cw-party-menu button.is-selected{
    background:#e0f2fe;color:#075985;
}
.cw-page .cw-party-dd.is-co .cw-party-menu button.is-selected{
    background:#ede9fe;color:#5b21b6;
}
@media (max-width:1200px){
    .cw-page .cw-hero{grid-template-columns:1fr}
    .cw-page .cw-actions{justify-content:flex-start;flex-wrap:wrap}
}
@media (min-width:768px) and (max-width:1200px){
    .cw-page .case-ribbon{overflow-x:auto;padding:14px 10px}
    .cw-page .case-ribbon .rb-item{min-width:118px;flex:0 0 auto}
    .cw-page .cw-progress{overflow-x:auto}
    .cw-page .cw-step{min-width:88px;flex:0 0 auto}
}
.cw-page .cw-pane{display:none !important}
.cw-page .cw-pane.active{display:block !important}
.cw-page .sec-card{
    background:#fff;border:1px solid rgba(226,232,240,.85);border-radius:16px;overflow:hidden;
    box-shadow:
        0 1px 2px rgba(15,23,42,.04),
        0 10px 28px rgba(148,163,184,.16),
        0 22px 48px rgba(148,163,184,.10);
    height:100%;
}
.cw-page .overview-grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(280px,.95fr);gap:12px;align-items:start}
.cw-page .overview-main,.cw-page .overview-side{display:flex;flex-direction:column;gap:12px;min-width:0}
.cw-page .sec-head{
    display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px 0;background:#fff;
}
.cw-page .sec-head.has-line{padding-bottom:10px;border-bottom:1px solid #EEF2F7}
.cw-page .sec-head-left{display:flex;align-items:center;gap:10px}
.cw-page .sec-ico{
    width:34px;height:34px;border-radius:999px;display:inline-flex;align-items:center;justify-content:center;
    background:var(--theme-200);color:#1E3A8A;font-size:.95rem;flex-shrink:0;border:1px solid var(--theme-300);
}
.cw-page .sec-ico.ico-blue{background:var(--theme-200);color:#1E3A8A;border-color:var(--theme-300)}
.cw-page .sec-ico.ico-amber{background:#FDE68A;color:#92400E;border-color:#F59E0B}
.cw-page .sec-ico.ico-green{background:#BBF7D0;color:#14532D;border-color:#86EFAC}
.cw-page .sec-ico.ico-teal{background:#99F6E4;color:#115E59;border-color:#5EEAD4}
.cw-page .sec-ico.ico-solid-blue{background:var(--theme-primary-hover);color:#fff;border-color:var(--theme-primary-hover)}
.cw-page .sec-ico.ico-solid-green{background:#15803D;color:#fff;border-color:#15803D}
.cw-page .cw-card{overflow:hidden}
.cw-page .cw-card .card-header{padding:.75rem 1rem !important}
.cw-page .cw-card .card-body{padding:.65rem 1rem .85rem !important}
.cw-page .cw-card .list-group-item{padding:.55rem 1rem !important}
.cw-page .cw-card.query-alert,
.cw-page .sec-card.query-alert{border-left:4px solid #f59e0b !important}
.cw-page .text-theme{color:#1E3A8A !important}
.cw-page .cw-sanc-blue{background:var(--theme-50);border:1px solid var(--theme-100)}
.cw-page .cw-sanc-green{background:#ECFDF5;border:1px solid #D1FAE5}
.cw-page .sec-head h6{margin:0;font-size:var(--font-size-card-title,16px);font-weight:var(--font-semibold,600);color:#0f172a;letter-spacing:var(--letter-spacing-tight,-.01em)}
.cw-page .sec-sub{font-size:.78rem;color:#94a3b8;margin-top:2px;font-weight:500}
.cw-page .sec-body{padding:10px 16px 14px}
.cw-page .kv-stack{display:flex;flex-direction:column;gap:14px}
.cw-page .kv-label{font-size:.68rem;font-weight:700;color:var(--cw-muted);text-transform:uppercase;letter-spacing:.04em}
.cw-page .kv-value{font-size:.9rem;font-weight:600;margin-top:3px;word-break:break-word;display:flex;align-items:center;gap:8px}
.cw-page .kv-value i{color:#64748b;font-size:.9rem}
.cw-page .detail-card .sec-body{padding:8px 16px 14px}
.cw-page .detail-mobile-hero{display:none}
.cw-page .detail-grid{
    display:grid;grid-template-columns:1fr 1fr;gap:0;column-gap:0;
    border:0;
}
.cw-page .detail-col{min-width:0;padding:4px 0 0}
.cw-page .detail-col:first-child{padding-right:28px}
.cw-page .detail-col + .detail-col{
    border-left:1px solid #E5E7EB;padding-left:28px;padding-right:0;
}
.cw-page .detail-row{
    display:grid;grid-template-columns:158px 8px minmax(0,1fr);
    align-items:center;column-gap:4px;padding:4px 0;min-height:0;
}
.cw-page .detail-row .d-label{
    font-size:.84rem;font-weight:500;color:#64748b;line-height:1.4;
}
.cw-page .detail-row .d-sep{
    color:#94a3b8;font-weight:500;text-align:left;font-size:.84rem;line-height:1.35;
}
.cw-page .detail-row .d-value{
    font-size:.88rem;font-weight:500;color:#1e293b;display:flex;align-items:center;gap:7px;
    min-width:0;flex-wrap:wrap;line-height:1.35;
}
.cw-page .detail-row .d-value.is-strong{font-weight:700;color:#0f172a}
.cw-page .detail-row .d-value a{color:var(--theme-primary);text-decoration:none;font-weight:600}
.cw-page .detail-row .d-value a:hover{text-decoration:underline}
.cw-page .detail-row .d-value i{color:#1E3A8A;font-size:.9rem;flex-shrink:0}
.cw-page .pill-soft{
    display:inline-flex;align-items:center;gap:5px;padding:.22rem .65rem;border-radius:999px;
    font-size:.75rem;font-weight:650;line-height:1.2;
}
.cw-page .pill-soft.product{background:#F3E8FF;color:#7C3AED}
.cw-page .pill-soft.consent{background:#ECFDF5;color:#059669}
.cw-page .pill-soft.consent.warn{background:#FFF7ED;color:#C2410C}
.cw-page .pill-soft i{font-size:.78rem}
.cw-page .own-list{display:flex;flex-direction:column;gap:2px}
.cw-page .own-row{
    display:grid;grid-template-columns:22px minmax(108px,34%) 8px minmax(0,1fr);
    align-items:center;column-gap:6px;padding:5px 0;border-bottom:0;
}
.cw-page .own-row:last-child{padding-bottom:0}
.cw-page .own-row:first-child{padding-top:0}
.cw-page .own-row .own-ico{
    width:20px;height:20px;display:inline-flex;align-items:center;justify-content:center;
    color:#334155;font-size:.92rem;flex-shrink:0;
}
.cw-page .own-row .d-label{font-size:.84rem;font-weight:500;color:#64748b;line-height:1.35}
.cw-page .own-row .d-sep{color:#94a3b8;font-weight:500;font-size:.84rem}
.cw-page .own-row .d-value{
    font-size:.88rem;font-weight:600;color:#0f172a;display:flex;align-items:center;gap:7px;
    min-width:0;flex-wrap:wrap;line-height:1.35;
}
.cw-page .own-row .d-value i{color:#64748b;font-size:.9rem;flex-shrink:0}
.cw-page .own-row .d-value .val-ico{color:#1E3A8A}
.cw-page .query-alert .sec-head{padding:.55rem .85rem .45rem}
.cw-page .query-alert .sec-body{padding:6px 12px 10px}
.cw-page .query-block{display:flex;flex-direction:column;gap:6px}
.cw-page .query-block .q-meta{
    display:grid;grid-template-columns:1fr 1fr;gap:6px 10px;
}
.cw-page .query-block .q-label{font-size:.68rem;font-weight:600;color:#94a3b8;margin-bottom:1px;line-height:1.2}
.cw-page .query-block .q-value{
    font-size:.78rem;font-weight:600;color:#0f172a;display:flex;align-items:center;gap:5px;line-height:1.25;
}
.cw-page .query-block .q-value i{color:#64748b;font-size:.78rem}
.cw-page .query-block .q-summary{font-size:.8rem;font-weight:650;color:#0f172a;line-height:1.3}
.cw-page .pill-soft.pending{background:#FFF7ED;color:#C2410C;border:1px solid #FED7AA}
.cw-page .btn-ghost.query-view{
    height:28px;padding:0 10px;border-radius:8px;border:1px solid var(--theme-200);color:var(--theme-primary);font-weight:600;font-size:.72rem;
}
.cw-page .btn-ghost.query-view:hover{background:var(--theme-50);border-color:var(--theme-300);color:var(--theme-primary-hover)}
.cw-page .split-cols{display:grid;grid-template-columns:1fr 1fr;gap:28px}
.cw-page .split-cols .col-title{font-size:.72rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;margin-bottom:14px}
.cw-page .split-cols .col-title.cust{color:var(--cw-purple)}
.cw-page .split-cols .col-title.loan{color:var(--cw-primary)}
.cw-page .query-actions{display:flex;justify-content:flex-end;margin-top:8px;gap:6px}
.cw-page .sanc-mini-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.cw-page .sanc-mini{
    border-radius:14px;padding:14px;border:1px solid #E2E8F0;display:flex;gap:10px;align-items:flex-start;
}
.cw-page .sanc-mini.violet{background:#F5F3FF;border-color:#E9D5FF}
.cw-page .sanc-mini.green{background:#ECFDF5;border-color:#D1FAE5}
.cw-page .sanc-mini .sm-ico{
    width:34px;height:34px;border-radius:999px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem;
}
.cw-page .sanc-mini.violet .sm-ico{background:#7C3AED;color:#fff}
.cw-page .sanc-mini.green .sm-ico{background:#D1FAE5;color:#059669}
.cw-page .sanc-mini .sm-label{font-size:.78rem;font-weight:500;color:#64748b;letter-spacing:0;text-transform:none;line-height:1.3}
.cw-page .sanc-mini .sm-label-short{display:none}
.cw-page .sanc-mini .sm-value{font-size:1.02rem;font-weight:700;color:#0f172a;margin-top:4px;letter-spacing:-.01em;white-space:nowrap}
.cw-page .sanc-mini .sm-note{font-weight:500;color:#64748b}
.cw-page .sanc-meta{
    display:grid;grid-template-columns:1fr 1fr;gap:10px 16px;margin-top:4px;
}
.cw-page .sanc-meta-row{
    display:grid;grid-template-columns:minmax(0,1fr) 8px auto;align-items:center;column-gap:4px;
}
.cw-page .sanc-meta-row .d-label{font-size:.84rem;font-weight:500;color:#64748b}
.cw-page .sanc-meta-row .d-sep{color:#94a3b8;font-size:.84rem}
.cw-page .sanc-meta-row .d-value{font-size:.88rem;font-weight:700;color:#0f172a;text-align:right;white-space:nowrap}
.cw-page .ws-section-title{
    font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b;
    background:#f8fafc;padding:.55rem .85rem;border-bottom:1px solid #e5e7eb;border-top:1px solid #e5e7eb;
}
.cw-page .ws-table{margin:0}
.cw-page .ws-table td:first-child{width:28%;font-weight:600;color:#334155;background:#fafbfc;vertical-align:middle;font-size:.84rem}
.cw-page .form-label{font-size:.76rem;font-weight:700;color:#475569;margin-bottom:6px}
/* Default (md) — do NOT apply to Bootstrap form-sm / Customer tab */
.cw-page .form-control:not(.form-control-sm),
.cw-page .form-select:not(.form-select-sm){
    min-height:42px;border-radius:10px;border:1px solid var(--cw-border);background:#f8fafc;font-size:.88rem;
}
.cw-page .form-control:focus,.cw-page .form-select:focus{border-color:var(--theme-300);background:#fff;box-shadow:0 0 0 3px rgba(36,91,235,.12)}
.cw-page .form-control:disabled,.cw-page .form-control[readonly]{background:#eef4ff;color:#64748b}
/* Bootstrap 5 form-sm — restore compact sizing */
.cw-page .form-control-sm,
.cw-page .form-select-sm{
    min-height:31px !important;height:31px !important;
    padding:.25rem .5rem !important;font-size:.875rem !important;border-radius:.375rem !important;
    background:#fff !important;border:1px solid #E2E8F0 !important;
}
.cw-page .input-group-sm > .form-control,
.cw-page .input-group-sm > .form-select,
.cw-page .input-group-sm > .input-group-text{
    min-height:31px !important;height:31px !important;
}
.cw-page .table thead th{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:#64748b;font-weight:700;border-bottom-color:#E2E8F0}
.cw-page .table td{padding:.45rem .85rem;border-color:#F1F5F9}
.cw-page .cw-table-card .table thead th{text-transform:none;letter-spacing:0;font-weight:600}
.cw-page .kpi-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:8px;margin-bottom:.85rem}
.cw-page .kpi{
    background:#fff;border:1px solid var(--cw-border);border-radius:10px;
    padding:.55rem .75rem;display:flex;align-items:center;justify-content:space-between;gap:8px;
}
.cw-page .kpi .n{font-size:1.15rem;font-weight:800;line-height:1;order:2}
.cw-page .kpi .l{font-size:.68rem;color:var(--cw-muted);font-weight:700;text-transform:uppercase;letter-spacing:.02em;order:1}
.cw-page .empty-state{text-align:center;padding:16px 12px;color:var(--cw-muted)}
.cw-page .empty-state i{font-size:1.5rem;opacity:.45;display:block;margin-bottom:6px}
.cw-page .cw-empty-inline{
    display:flex;align-items:center;justify-content:center;gap:10px;flex-wrap:wrap;
    padding:14px 12px;margin:0 12px 12px;border:1px dashed #cbd5e1;border-radius:12px;
    background:#f8fafc;color:#64748b;font-size:.84rem;text-align:center;
}
.cw-page .timeline{list-style:none;margin:0;padding:2px 0 0}
.cw-page .timeline li{
    display:grid;grid-template-columns:22px minmax(0,1fr);column-gap:10px;
    padding:0 0 12px;position:relative;align-items:start;
}
.cw-page .timeline li:last-child{padding-bottom:0}
.cw-page .timeline li:not(:last-child)::before{
    content:"";position:absolute;left:10px;top:18px;bottom:0;width:2px;background:#e2e8f0;border-radius:2px;
}
.cw-page .tl-dot{
    width:22px;height:22px;border-radius:999px;display:inline-flex;align-items:center;justify-content:center;
    flex-shrink:0;background:#0f766e;color:#fff;font-size:.62rem;border:2px solid #fff;
    box-shadow:0 0 0 1px #cbd5e1;position:relative;z-index:1;margin-top:1px;
}
.cw-page .tl-dot.green{background:#15803d;box-shadow:0 0 0 1px #86efac}
.cw-page .tl-dot.blue{background:var(--theme-primary-hover);box-shadow:0 0 0 1px #99f6e4}
.cw-page .tl-dot.teal{background:#0f766e;box-shadow:0 0 0 1px #99f6e4}
.cw-page .tl-dot.amber{background:#b45309;box-shadow:0 0 0 1px #fcd34d}
.cw-page .tl-dot.slate{background:#64748b;box-shadow:0 0 0 1px #cbd5e1}
.cw-page .tl-body{
    min-width:0;display:flex;align-items:flex-start;justify-content:space-between;gap:10px;
    padding:0 0 2px;border-bottom:1px solid #f1f5f9;
}
.cw-page .timeline li:last-child .tl-body{border-bottom:0}
.cw-page .tl-title{font-size:.82rem;font-weight:650;color:#0f172a;line-height:1.3}
.cw-page .tl-copy{display:flex;flex-direction:column;gap:2px;min-width:0;flex:1}
.cw-page .tl-detail{font-size:.72rem;font-weight:500;color:#64748b;line-height:1.35;overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.cw-page .tl-detail-reject{color:#be123c;font-weight:600}
.cw-page .tl-time{font-size:.7rem;font-weight:600;color:#94a3b8;white-space:nowrap;flex-shrink:0;padding-top:2px}
.cw-page .query-alert{border-left:4px solid #f59e0b}
.cw-page .cw-pane.active .cw-footer{
    position:sticky;bottom:58px;z-index:40;width:100%;
    margin:1rem 0 0;border:1px solid var(--cw-border);border-radius:16px;overflow:visible;
    background:#fff;padding:12px 16px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;
    box-shadow:
        0 1px 2px rgba(15,23,42,.04),
        0 10px 28px rgba(148,163,184,.16),
        0 22px 48px rgba(148,163,184,.10);
}
.cw-page .cw-pane.active .cw-footer.cw-reco-sticky-bar{
    background:linear-gradient(180deg,#f0fdfa 0%,#ffffff 42%);
    border-color:#99f6e4;
    flex-wrap:nowrap;gap:12px;
}
.cw-page .cw-pane.active .cw-footer.cw-reco-sticky-bar.is-rejected{
    background:linear-gradient(180deg,#fff1f2 0%,#ffffff 48%);
    border-color:#fecdd3;
}
.cw-page .cw-pane.active .cw-footer.cw-reco-sticky-bar.is-submitted{
    background:linear-gradient(180deg,#fff7ed 0%,#ffffff 48%);
    border-color:#fed7aa;
}
.cw-page .cw-pane.active .cw-footer.cw-reco-sticky-bar.is-approved{
    background:linear-gradient(180deg,#ecfdf5 0%,#ffffff 48%);
    border-color:#a7f3d0;
}
.cw-page .cw-reco-sticky-hint{
    flex:1 1 auto;min-width:0;line-height:1.35;font-size:.82rem;color:#64748b;
}
.cw-page .cw-reco-sticky-hint strong{color:#0f172a}
.cw-page .cw-reco-sticky-hint .cw-reco-sticky-reason{
    display:block;margin-top:2px;color:#be123c;font-weight:600;
}
.cw-page .cw-reco-sticky-actions{
    margin-left:auto;flex:0 0 auto;display:inline-flex;align-items:center;gap:8px;flex-wrap:nowrap;
}
.cw-page .cw-reco-review-group{
    display:inline-flex;align-items:center;gap:8px;padding:4px;border-radius:12px;
    background:#fff;border:1px solid #fecdd3;
}
.cw-page .cw-reco-reject-input{
    width:220px;min-width:160px;height:38px;border-radius:8px;border:1px solid transparent;
    padding:0 12px;font-size:.84rem;background:#fff7f7;color:#0f172a;
}
.cw-page .cw-reco-reject-input:focus{
    outline:0;border-color:#fda4af;background:#fff;box-shadow:0 0 0 3px rgba(244,63,94,.15);
}
.cw-page .cw-reco-review-group .btn-reco-reject{height:38px;padding:0 14px}
@media (max-width:900px){
    .cw-page .cw-pane.active .cw-footer.cw-reco-sticky-bar{flex-wrap:wrap}
    .cw-page .cw-reco-sticky-actions{flex-wrap:wrap;width:100%;margin-left:0}
    .cw-page .cw-reco-review-group{width:100%}
    .cw-page .cw-reco-reject-input{flex:1 1 140px;width:auto}
}
/* Leave room so last fields can scroll clear of the sticky save bar */
.cw-page .cw-pane.active form.js-cw-ajax-save > .cw-reco,
.cw-page .cw-pane.active form.js-cw-ajax-save > .cw-cust,
.cw-page .cw-pane.active form.js-cw-ajax-save > #cwCustomerLayout{
    padding-bottom:120px;
}
.cw-page .cw-pane.active .cw-card-tw,
.cw-page .cw-pane.active .cw-reco-bt-grid,
.cw-page .cw-pane.active .cw-field-row{
    scroll-margin-bottom:140px;
}
.cw-page .cw-footer{display:none}
.cw-page .btn-save{
    height:42px;padding:0 18px;border-radius:10px;font-weight:700;font-size:.86rem;border:0;color:#fff;
    background:var(--theme-primary-hover);display:inline-flex;align-items:center;gap:6px;
}
.cw-page .btn-save:hover{background:var(--theme-primary-deep);color:#fff}
.cw-page .btn-reco-submit{
    height:42px;padding:0 18px;border-radius:10px;font-weight:700;font-size:.86rem;border:0;color:#fff;
    background:#c2410c;display:inline-flex;align-items:center;gap:6px;
}
.cw-page .btn-reco-submit:hover{background:#9a3412;color:#fff}
.cw-page .btn-reco-approve{
    height:42px;padding:0 18px;border-radius:10px;font-weight:700;font-size:.86rem;border:0;color:#fff;
    background:#15803d;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;
}
.cw-page .btn-reco-approve:hover{background:#166534;color:#fff}
.cw-page .btn-reco-reject{
    height:42px;padding:0 18px;border-radius:10px;font-weight:700;font-size:.86rem;border:0;color:#fff;
    background:#dc2626;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;
}
.cw-page .btn-reco-reject:hover{background:#b91c1c;color:#fff}
.cw-page .cust-layout .cust-card{
    border-radius:16px !important;border:1px solid #E8EEF5 !important;
    box-shadow:
        0 1px 2px rgba(15,23,42,.04),
        0 10px 28px rgba(148,163,184,.16),
        0 22px 48px rgba(148,163,184,.10) !important;
    overflow:visible !important; /* allow Select2; dropdown itself is on body */
}
.cw-page .cust-layout{overflow-x:clip;max-width:100%}
.cw-page .cust-layout .cust-card .card-header{
    padding:.7rem 1.15rem !important;background:#fff !important;
    border-bottom:1px solid #EEF2F7 !important;
}
.cw-page .cust-layout .cust-card .card-body{padding:1rem 1.15rem 1.1rem !important}
.cw-page .cust-layout .cust-card .card-header h6{
    font-size:.95rem;font-weight:700;color:#0f172a;letter-spacing:-.01em;
}
.cw-page .cust-layout .row.g-cust{--bs-gutter-x:1rem;--bs-gutter-y:.85rem}
/* Bootstrap form-sm baseline — consistent sizes */
.cw-page .cust-layout .form-label{
    font-size:.875rem;font-weight:600;color:#334155;margin-bottom:4px;display:block;
}
.cw-page .cust-layout .form-control,
.cw-page .cust-layout .form-control-sm{
    min-height:31px !important;height:31px !important;
    padding:.25rem .5rem !important;font-size:.875rem !important;
    border-radius:.375rem !important;border:1px solid #E2E8F0 !important;
    background-color:#fff !important;color:#0f172a;
}
.cw-page .cust-layout .form-control::placeholder{color:#94a3b8}
.cw-page .cust-layout .form-control:focus{
    border-color:var(--theme-300) !important;background-color:#fff !important;box-shadow:0 0 0 3px var(--theme-primary-ring);
}
.cw-page .cust-layout .input-group-sm > .form-control,
.cw-page .cust-layout .input-group-sm > .input-group-text{
    min-height:31px !important;height:31px !important;
}
/* Select2 (sm) inside Customer tab — beat global select2-theme 38px */
.cw-page .cust-layout .select2-container,
.cw-page .cw-cust .select2-container{width:100%!important;font-size:.875rem}
.cw-page .cust-layout .select2-container--default .select2-selection--single,
.cw-page .cw-cust .select2-container--default .select2-selection--single{
    height:31px !important;min-height:31px !important;
    border:1px solid #E2E8F0 !important;border-radius:.375rem !important;background-color:#fff;
    display:flex!important;align-items:center;
}
.cw-page .cust-layout .select2-container--default .select2-selection--single .select2-selection__rendered,
.cw-page .cw-cust .select2-container--default .select2-selection--single .select2-selection__rendered{
    color:#0f172a;line-height:29px !important;padding-left:.5rem!important;padding-right:1.75rem!important;
    font-size:.875rem !important;font-weight:500;
}
.cw-page .cust-layout .select2-container--default .select2-selection--single .select2-selection__placeholder,
.cw-page .cw-cust .select2-container--default .select2-selection--single .select2-selection__placeholder{color:#94a3b8}
.cw-page .cust-layout .select2-container--default .select2-selection--single .select2-selection__clear,
.cw-page .cw-cust .select2-container--default .select2-selection--single .select2-selection__clear{
    display:none!important;
}
.cw-page .cust-layout .select2-container--default .select2-selection--single .select2-selection__arrow,
.cw-page .cw-cust .select2-container--default .select2-selection--single .select2-selection__arrow{
    height:29px !important;width:26px;top:0!important;right:2px!important;
}
.cw-page .cust-layout .select2-container--default.select2-container--focus .select2-selection--single,
.cw-page .cust-layout .select2-container--default.select2-container--open .select2-selection--single,
.cw-page .cw-cust .select2-container--default.select2-container--focus .select2-selection--single,
.cw-page .cw-cust .select2-container--default.select2-container--open .select2-selection--single{
    border-color:var(--theme-300);box-shadow:0 0 0 3px var(--theme-primary-ring);
}
/* Relationship Self — blue face, dropdown options stay readable */
.cw-page .cust-layout select.cust-rel-self + .select2-container .select2-selection--single{
    background-color:var(--theme-50);border-color:var(--theme-200);
}
.cw-page .cust-layout select.cust-rel-self + .select2-container .select2-selection__rendered{
    color:var(--theme-primary) !important;font-weight:600;
}
.cw-page .cust-layout select.cust-rel-self + .select2-container .select2-selection__arrow b{
    border-color:var(--theme-primary) transparent transparent transparent;
}
.cw-page .cust-layout select.cust-rel-self + .select2-container.select2-container--open .select2-selection__arrow b{
    border-color:transparent transparent var(--theme-primary) transparent;
}
/* Seamless icon-inside-input */
.cw-page .cust-layout .input-group{
    border:1px solid #E2E8F0;border-radius:.375rem;background:#fff;overflow:hidden;
    transition:border-color .15s,box-shadow .15s;
}
.cw-page .cust-layout .input-group:focus-within{
    border-color:var(--theme-300);box-shadow:0 0 0 3px var(--theme-primary-ring);
}
.cw-page .cust-layout .input-group .input-group-text{
    background:transparent;border:0;color:#64748b;min-width:2rem;padding-left:.5rem;
    justify-content:center;border-radius:0 !important;
}
.cw-page .cust-layout .input-group .input-group-text .bi{font-size:.875rem;color:#64748b}
.cw-page .cust-layout .input-group .form-control{
    border:0 !important;box-shadow:none !important;background:transparent !important;
    border-radius:0 !important;
}
.cw-page .cust-layout .input-group .form-control:focus{box-shadow:none !important}
.cw-page .cust-layout .input-group .input-group-text:not(:has(.bi)){
    font-weight:600;color:#1E3A8A;padding-left:.75rem;
}
.cw-page .cust-profile-btn{
    border-radius:999px;font-weight:600;font-size:.8rem;padding:.45rem 1.05rem;
    display:inline-flex;align-items:center;gap:6px;border-width:1.5px;
}
.cw-page .cust-party-toggle{
    background:#F1F5F9;border-radius:999px;padding:3px;border:1px solid #E2E8F0;
}
.cw-page .cust-party-btn:not(.cw-party-head){
    border:0 !important;background:transparent;color:#0f172a;font-weight:600;font-size:.72rem;
    border-radius:999px !important;padding:.28rem .85rem;min-width:100px;
}
.cw-page .cust-party-btn.active:not(.cw-party-head){
    background:var(--theme-primary) !important;color:#fff !important;box-shadow:0 4px 12px var(--theme-primary-ring);
}
/* Residence / Employment party tabs keep column-head look; dim inactive on mobile only */
.cw-page .cw-emp-party-heads .cust-party-btn.cw-party-head{
    border:0 !important;box-shadow:none !important;min-width:0;
}
@media (max-width: 1023.98px){
    .cw-page .cw-emp-party-heads .cust-party-btn.cw-party-head:not(.active){
        opacity:.5;
    }
}
.cw-page .cust-party-panel{display:none}
.cw-page .cust-party-panel.is-active{display:block}
/* Side-by-side Applicant | Co-Applicant identity */
.cw-page .cust-layout .cust-identity-head,
.cw-page .cust-layout .cust-section-head{
    background:#fff !important;padding:.65rem 1rem .4rem !important;
    border-bottom:0 !important;
}
.cw-page .cust-layout .cust-identity-head h6,
.cw-page .cust-layout .cust-section-head h6{
    color:#0f172a;font-size:.95rem;font-weight:700;
}
.cw-page .cust-layout .cust-years-block{
    background:#F8FAFC;border:1px solid #E8EEF5;border-radius:10px;padding:.75rem .9rem;
}
.cw-page .cust-layout .cust-mini-label{
    font-size:.75rem !important;color:#64748B !important;margin-bottom:4px !important;
}
/* Employment comparison grid: label | Applicant | Co-Applicant */
.cw-page .cust-emp-grid{display:flex;flex-direction:column;gap:.55rem}
.cw-page .cust-emp-head-row,
.cw-page .cust-emp-row{
    display:grid;grid-template-columns:minmax(140px,1.1fr) 1fr 1fr;gap:.65rem;align-items:center;
}
.cw-page .cust-emp-row-span{
    grid-template-columns:minmax(140px,1.1fr) minmax(0,2fr);align-items:center;
}
.cw-page .cust-emp-label-col .form-label{margin:0;font-size:.875rem}
.cw-page .cust-emp-span-fields{display:flex;gap:.5rem;align-items:center;min-width:0}
.cw-page .cust-emp-span-fields .cust-pin-sm{max-width:120px;flex:0 0 120px}
.cw-page .cust-emp-head-row .cust-party-col-head{margin-bottom:0}
@media (max-width:991.98px){
    .cw-page .cust-emp-head-row,
    .cw-page .cust-emp-row,
    .cw-page .cust-emp-row-span{
        grid-template-columns:1fr;gap:.35rem;
    }
    .cw-page .cust-emp-span-fields{flex-wrap:wrap}
    .cw-page .cust-emp-span-fields .cust-pin-sm{max-width:100%;flex:1 1 100%}
}
.cw-page .cust-layout .cust-ico-identity{
    background:#EDE9FE;color:#5B21B6;border-color:#DDD6FE;
}
.cw-page .cust-identity-split{
    display:grid;grid-template-columns:1fr 1fr;gap:0;min-width:0;
    padding:0 .85rem 1rem;
}
.cw-page .cust-party-col{min-width:0;display:flex;flex-direction:column;padding:0 .4rem}
.cw-page .cust-party-col + .cust-party-col{
    border-left:1px solid #E8EEF5;padding-left:.85rem;
}
.cw-page .cust-party-col-head{
    display:inline-flex;align-items:center;gap:8px;
    padding:.4rem .8rem;margin-bottom:.65rem;
    font-size:.8rem;font-weight:700;border-radius:8px;width:100%;
}
.cw-page .cust-party-col-head.is-applicant{
    background:#E8F0FE;color:var(--theme-primary-hover);
}
.cw-page .cust-party-col-head.is-co{
    background:#F3E8FF;color:#6D28D9;
}
.cw-page .cust-party-col-head i{font-size:.9rem}
.cw-page .cust-party-col-body{padding:0 .1rem .2rem}
/* Horizontal label | input — Bootstrap form-sm sizes */
.cw-page .cust-party-col-body .cust-field{
    display:grid;grid-template-columns:120px minmax(0,1fr);
    align-items:center;gap:10px;margin-bottom:.5rem;
}
.cw-page .cust-party-col-body .cust-field:last-child{margin-bottom:0}
.cw-page .cust-party-col-body .cust-field .form-label{
    margin:0;font-size:.875rem;font-weight:600;color:#334155;line-height:1.25;
}
.cw-page .cust-party-col-body .cust-field .form-control{font-size:.875rem}
.cw-page .cust-party-col-body .cust-field .select2-container{width:100%!important}
@media (max-width:991.98px){
    .cw-page .cust-party-col-body .cust-field{
        grid-template-columns:1fr;gap:3px;align-items:stretch;
    }
}
@media (max-width:767.98px){
    .cw-page .cust-identity-split{grid-template-columns:1fr;padding:0 .65rem .85rem}
    .cw-page .cust-party-col + .cust-party-col{
        border-left:0;border-top:1px solid #E8EEF5;margin-top:.65rem;padding:.65rem 0 0;
    }
}
.cw-page .cust-ref-block{
    background:#F8FAFC;border:1px solid #E8EEF5;border-radius:12px;padding:12px;
}
.cw-page .cust-ref-title{
    font-size:.72rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#64748B;margin-bottom:10px;
}
.cw-page .cust-product-input,
.cw-page .cw-product-input{background:var(--theme-50) !important;border-color:var(--theme-200) !important;font-weight:600;color:#1E3A8A}
.cw-page select.cw-product-input + .select2-container .select2-selection--single{
    background:var(--theme-50)!important;border-color:var(--theme-200)!important;
}
.cw-page select.cw-product-input + .select2-container .select2-selection__rendered{
    color:#1E3A8A!important;font-weight:600;padding-right:1.75rem!important;
}
.cw-page select.cw-product-input + .select2-container .select2-selection__clear{display:none!important}
.cw-page select.cw-product-input + .select2-container .select2-selection__arrow{
    height:29px!important;width:26px;top:0;right:2px;
}
.cw-page select.cw-product-input + .select2-container .select2-selection__arrow b{
    border-color:#1E3A8A transparent transparent transparent;
}
.cw-page select.cw-product-input + .select2-container.select2-container--open .select2-selection__arrow b{
    border-color:transparent transparent #1E3A8A transparent;
}
.cw-page .cust-consent{
    min-height:34px;border-radius:999px;display:inline-flex;align-items:center;gap:8px;
    padding:0 12px;font-size:.78rem;font-weight:600;width:100%;
}
.cw-page .cust-consent.ok{background:#ECFDF5;color:#047857;border:1px solid #A7F3D0}
.cw-page .cust-consent.warn{background:#FFF7ED;color:#C2410C;border:1px solid #FED7AA}
.cw-page .hint{font-size:.78rem;color:var(--cw-muted);margin-top:6px}
.cw-page .hint.err{color:#b91c1c}
.cw-page .cw-extra-section{margin-top:1rem}
.cw-page #cwCustomerLayout > .cw-existing-hl.cw-extra-section{margin-top:.75rem}
.cw-page #cwCustomerLayout > .cw-card-tw:last-of-type{margin-bottom:0}
.cw-page .table-sm td,.cw-page .table-sm th{font-size:.82rem;vertical-align:middle}
@media (max-width:1199.98px){
    .cw-page .overview-grid{grid-template-columns:1fr}
}
@media (max-width:991.98px){
    .cw-page .split-cols{grid-template-columns:1fr}
    .cw-page .detail-grid{grid-template-columns:1fr}
    .cw-page .detail-col:first-child{padding-right:0}
    .cw-page .detail-col + .detail-col{border-left:0;padding-left:0;border-top:1px solid #E5E7EB;padding-top:10px;margin-top:6px}
    .cw-page .detail-row{grid-template-columns:minmax(120px,42%) 10px minmax(0,1fr)}
    .cw-page .sanc-mini-grid{grid-template-columns:1fr}
    .cw-page .sanc-meta{grid-template-columns:1fr}
    .cw-page .sec-head{flex-wrap:wrap;gap:8px}
    .cw-page .own-row{
        grid-template-columns:22px minmax(0,1.1fr) 8px minmax(0,1.4fr);
        align-items:start;
    }
    .cw-page .own-row .d-value{flex-wrap:nowrap}
    .cw-page .detail-row .d-value{flex-wrap:nowrap}
}
@media (max-width:767.98px){
    .cw-page{padding:.7rem .7rem 1.25rem !important}
    .cw-page .cw-title{font-size:1.12rem}
    .cw-page .cw-subtitle{display:none}
    .cw-page .cw-crumb{font-size:.7rem;margin-top:4px}
    .cw-page .cw-back{width:38px;height:38px}
    .cw-page .cw-hero{gap:10px;margin-bottom:.7rem}
    .cw-page .cw-hero > .flex{min-width:0}
    .cw-page .cw-actions{
        width:100%;display:grid;grid-template-columns:1fr 1fr;gap:8px;justify-content:stretch;
    }
    .cw-page .cw-actions > .btn-ghost{width:100%;justify-content:center;height:40px;font-size:.8rem;padding:0 8px}
    .cw-page .cw-actions > .btn-primary-cw,
    .cw-page .cw-actions > .dropdown{grid-column:1 / -1;width:100%}
    .cw-page .cw-actions > .btn-primary-cw{justify-content:center;height:42px}
    .cw-page .cw-actions > .dropdown > .btn-ghost,
    .cw-page .cw-actions > .dropdown > .dropdown-toggle{width:100%;justify-content:center;height:40px}

    /* Summary ribbon: compact info tiles */
    .cw-page .cw-summary-card{margin-bottom:.7rem;border-radius:14px}
    .cw-page .case-ribbon{
        display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:10px;
        overflow:visible;align-items:stretch;
    }
    .cw-page .case-ribbon .rb-lead{display:none}
    .cw-page .case-ribbon .rb-item{
        flex:none;min-width:0;border-right:0;border:1px solid #E8EEF5;border-radius:12px;
        padding:9px 10px;background:#fff;gap:0;align-items:flex-start;flex-direction:column;
    }
    .cw-page .case-ribbon .rb-item.rb-status{
        grid-column:1 / -1;flex-direction:row;align-items:center;justify-content:space-between;
    }
    .cw-page .case-ribbon .rb-ico{display:none}
    .cw-page .case-ribbon .rb-text{width:100%}
    .cw-page .case-ribbon .rb-label{font-size:.6rem;margin:0}
    .cw-page .case-ribbon .rb-value{font-size:.8rem;margin-top:3px;align-items:flex-start}
    .cw-page .case-ribbon .rb-value > span,
    .cw-page .case-ribbon .rb-value > a{
        white-space:normal;overflow:visible;text-overflow:unset;
        overflow-wrap:anywhere;word-break:break-word;line-height:1.3;
    }

    /* Progress: swipeable chips (many stages) */
    .cw-page .cw-progress{
        --cw-dot:26px;
        overflow-x:auto;-webkit-overflow-scrolling:touch;
        padding:10px 10px 12px;gap:0;scrollbar-width:none;
    }
    .cw-page .cw-progress::-webkit-scrollbar{display:none}
    .cw-page .cw-step{
        flex:0 0 auto;min-width:72px;padding:0 6px;
    }
    .cw-page .cw-step .step-label{font-size:.6rem;line-height:1.2;white-space:nowrap}
    .cw-page .cw-step .step-at{display:none}
    .cw-page .cw-step .dot{margin-bottom:5px;font-size:.72rem}

    /* Tabs */
    .cw-page .cw-tabs{
        border-radius:14px;padding:4px;gap:2px;margin-bottom:.7rem;
        overflow-x:auto;-webkit-overflow-scrolling:touch;
        scrollbar-width:none;scroll-behavior:smooth;
    }
    .cw-page .cw-tabs::-webkit-scrollbar{display:none}
    .cw-page .cw-tab{
        flex:0 0 auto;padding:8px 12px;font-size:.74rem;scroll-snap-align:center;
    }

    /* Section cards */
    .cw-page .overview-grid{gap:10px}
    .cw-page .overview-main,
    .cw-page .overview-side{gap:10px}
    .cw-page .sec-card{border-radius:14px;height:auto}
    .cw-page .sec-head{
        padding:10px 12px 8px !important;
        flex-wrap:nowrap !important;align-items:center !important;gap:8px !important;
    }
    .cw-page .sec-head:has(.btn-primary-cw){
        flex-wrap:wrap !important;
    }
    .cw-page .sec-head.has-line{padding-bottom:8px !important}
    .cw-page .sec-head-left{min-width:0;flex:1 1 auto;align-items:center;overflow:hidden}
    .cw-page .sec-head-left > div{min-width:0;overflow:hidden}
    .cw-page .sec-ico{width:30px;height:30px;font-size:.85rem}
    .cw-page .sec-head h6{font-size:.9rem;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .cw-page .sec-sub{display:none}
    .cw-page .sec-head .btn-link-cw{
        flex:0 0 auto;width:auto;height:auto;padding:0;justify-content:flex-end;font-size:.78rem;
        white-space:nowrap;
    }
    .cw-page .sec-head .btn-primary-cw{
        flex:1 1 100%;width:100%;height:38px;padding:0 12px;font-size:.8rem;
        justify-content:center;order:2;margin-top:2px;
    }
    .cw-page .sec-head .pill-pending{flex:0 0 auto}
    .cw-page .sec-body{padding:4px 12px 12px}

    /* Detail card: hero + hide empty + denser rows */
    .cw-page .detail-card .sec-body{padding:0 12px 10px}
    .cw-page .detail-mobile-hero{
        display:block;margin:0 0 8px;padding:10px 12px;border-radius:12px;
        background:linear-gradient(180deg,#F8FAFF 0%,#FFFFFF 100%);
        border:1px solid #E8EEF5;
    }
    .cw-page .detail-mobile-hero .dmh-top{
        display:flex;align-items:center;justify-content:space-between;gap:8px;
    }
    .cw-page .detail-mobile-hero .dmh-name{
        font-size:1.02rem;font-weight:700;color:#0f172a;line-height:1.25;min-width:0;
        overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
    }
    .cw-page .detail-mobile-hero .dmh-meta{
        display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:6px;
        font-size:.8rem;font-weight:600;
    }
    .cw-page .detail-mobile-hero .dmh-meta a{
        color:var(--theme-primary);text-decoration:none;display:inline-flex;align-items:center;gap:5px;min-width:0;
    }
    .cw-page .detail-mobile-hero .dmh-amt{color:#0f172a;font-weight:700;white-space:nowrap}
    .cw-page .detail-grid{display:block}
    .cw-page .detail-col{padding:0 !important;border:0 !important;margin:0 !important}
    .cw-page .detail-col[data-section]::before{
        content:attr(data-section);display:block;
        font-size:.62rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;
        color:#94a3b8;padding:6px 0 2px;
    }
    .cw-page .detail-col + .detail-col{
        border-top:1px dashed #E2E8F0;margin-top:4px;padding-top:2px !important;
    }
    .cw-page .detail-row{
        display:flex;align-items:center;justify-content:space-between;gap:8px;
        padding:5px 0;border-bottom:1px solid #F1F5F9;min-height:0;
        grid-template-columns:none;
    }
    .cw-page .detail-row.is-empty{display:none !important}
    .cw-page .detail-row.is-key{display:none !important}
    .cw-page .detail-row:last-child{border-bottom:0}
    .cw-page .detail-row .d-sep{display:none}
    .cw-page .detail-row .d-label{
        flex:0 0 40%;max-width:40%;font-size:.7rem;font-weight:600;color:#64748b;line-height:1.3;
    }
    .cw-page .detail-row .d-label[data-short]{font-size:0}
    .cw-page .detail-row .d-label[data-short]::before{
        content:attr(data-short);font-size:.7rem;font-weight:600;color:#64748b;
    }
    .cw-page .detail-row .d-value{
        flex:1 1 auto;min-width:0;justify-content:flex-end;text-align:right;
        font-size:.8rem;font-weight:600;flex-wrap:nowrap;gap:5px;line-height:1.3;
    }
    .cw-page .detail-row .d-value > a,
    .cw-page .detail-row .d-value > span:not(.pill-soft){
        min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%;
    }
    .cw-page .detail-row .d-value > .pill-soft{flex-shrink:0}

    /* Ownership: one-line icon + label | value */
    .cw-page .own-list{gap:0}
    .cw-page .own-row{
        display:grid;
        grid-template-columns:22px minmax(0,1fr) minmax(0,1.2fr);
        column-gap:8px;align-items:center;
        padding:9px 0;border-bottom:1px solid #F1F5F9;
    }
    .cw-page .own-row:last-child{border-bottom:0;padding-bottom:0}
    .cw-page .own-row .own-ico{margin:0}
    .cw-page .own-row .d-label{font-size:.72rem;font-weight:600;color:#64748b}
    .cw-page .own-row .d-sep{display:none}
    .cw-page .own-row .d-value{
        justify-content:flex-end;text-align:right;gap:5px;font-size:.8rem;font-weight:600;
        flex-wrap:nowrap;min-width:0;
    }
    .cw-page .own-row .d-value > span{
        min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
    }

    /* Nested table cards */
    .cw-page .cw-table-card > .sec-head{padding:10px 12px 6px !important}
    .cw-page .cw-table-card .cw-table-wrap{padding:4px 10px 10px}
    .cw-page .cw-table-card .table-responsive{
        margin:0;padding:0;overflow:visible;
        border:0 !important;border-radius:0;background:transparent;
    }
    .cw-page .cw-table-card .table,
    .cw-page .cw-lender-table{
        min-width:0 !important;width:100% !important;display:block !important;
        border-spacing:0 !important;
    }
    .cw-page .cw-table-card .table thead{
        display:none !important;height:0 !important;margin:0 !important;padding:0 !important;
        border:0 !important;overflow:hidden !important;visibility:hidden !important;
    }
    .cw-page .cw-table-card .table tbody{display:block !important;width:100%;margin:0;padding:0}
    .cw-page .cw-table-card .table tbody tr{
        display:grid !important;
        grid-template-columns:minmax(0,1fr) auto;
        column-gap:8px;row-gap:0;
        width:100%;
        margin:0 0 .5rem;padding:.65rem .75rem .55rem;
        border:1px solid #e8edf5;border-radius:12px;
        background:#f8fafc;box-shadow:none;
        align-items:center;
    }
    .cw-page .cw-table-card .table tbody tr:first-child{margin-top:0}
    .cw-page .cw-table-card .table tbody tr:last-child{margin-bottom:0}
    .cw-page .cw-table-card .table tbody td{
        display:flex !important;justify-content:space-between;align-items:center;gap:.55rem;
        grid-column:1 / -1;
        width:auto !important;max-width:none !important;
        padding:.28rem 0 !important;border:0 !important;
        white-space:normal !important;font-size:.8rem !important;line-height:1.3;
        background:transparent !important;text-align:left !important;
        position:static !important;left:auto !important;right:auto !important;top:auto !important;
    }
    .cw-page .cw-table-card .table tbody td::before{
        content:attr(data-label);
        flex:0 0 36%;max-width:36%;
        font-size:.62rem;font-weight:700;letter-spacing:.03em;text-transform:uppercase;
        color:#64748b;
    }
    .cw-page .cw-table-card .table tbody td > *{
        max-width:64%;text-align:right;margin-left:auto;
    }
    /* Title row: lender left, actions right */
    .cw-page .cw-table-card .table tbody td[data-label="Lender"]{
        grid-column:1;grid-row:1;
        padding:0 0 .5rem !important;margin:0 0 .15rem;
        border-bottom:1px solid #eef2f7 !important;align-items:center;
    }
    .cw-page .cw-table-card .table tbody td[data-label="Lender"]::before{display:none !important}
    .cw-page .cw-table-card .table tbody td[data-label="Lender"] > *{
        max-width:100% !important;width:100%;text-align:left !important;margin-left:0 !important;
        font-weight:700;color:#0f172a;justify-content:flex-start !important;
    }
    .cw-page .cw-table-card .table tbody td[data-label="Lender"] .d-flex{
        justify-content:flex-start !important;gap:8px !important;
    }
    .cw-page .cw-table-card .table tbody td.cw-col-actions,
    .cw-page .cw-table-card .table tbody td[data-label="Actions"]{
        grid-column:2;grid-row:1;
        width:auto !important;min-width:32px;
        padding:0 0 .5rem !important;margin:0 0 .15rem;
        border-bottom:1px solid #eef2f7 !important;
        justify-content:flex-end !important;align-items:center !important;
        align-self:center;
    }
    .cw-page .cw-table-card .table tbody td.cw-col-actions::before,
    .cw-page .cw-table-card .table tbody td[data-label="Actions"]::before{display:none !important}
    .cw-page .cw-table-card .table tbody td.cw-col-actions > *,
    .cw-page .cw-table-card .table tbody td[data-label="Actions"] > *{
        max-width:none !important;margin:0 !important;
    }
    .cw-page .cw-table-card .btn-action{
        width:32px;height:32px;flex-shrink:0;
    }
    .cw-page .cw-table-card .table tbody td.cw-col-empty,
    .cw-page .cw-table-card .table tbody td[colspan]{
        display:block !important;padding:0 !important;border:0 !important;
    }
    .cw-page .cw-table-card .table tbody td.cw-col-empty::before,
    .cw-page .cw-table-card .table tbody td[colspan]::before{display:none}
    .cw-page .cw-table-card .table tbody tr:has(td[colspan]),
    .cw-page .cw-table-card .table tbody tr:has(td.cw-col-empty){
        border:0;box-shadow:none;background:transparent;padding:0;margin:0;
    }
    .cw-page .cw-empty-inline{
        margin:2px 0 0;padding:12px;font-size:.8rem;border-radius:10px;
    }
    .cw-page .cw-table-note{padding:6px 2px 0;font-size:.72rem}

    /* Sanction cards: stack full-width so amounts never wrap */
    .cw-page .sanc-mini-grid{grid-template-columns:1fr !important;gap:8px}
    .cw-page .sanc-mini{
        padding:10px 12px;border-radius:12px;align-items:center;gap:10px;
    }
    .cw-page .sanc-mini > div{min-width:0;flex:1 1 auto}
    .cw-page .sanc-mini .sm-ico{width:30px;height:30px;font-size:.9rem}
    .cw-page .sanc-mini .sm-label{font-size:.68rem;line-height:1.25}
    .cw-page .sanc-mini .sm-label-full{display:none}
    .cw-page .sanc-mini .sm-label-short{display:inline}
    .cw-page .sanc-mini .sm-value{
        font-size:.95rem;margin-top:2px;white-space:nowrap;
        overflow:hidden;text-overflow:ellipsis;word-break:normal;
    }
    .cw-page .sanc-meta{
        display:flex;flex-direction:column;gap:0;margin-top:8px;
        border:1px solid #E8EEF5;border-radius:12px;padding:2px 12px;background:#fff;
    }
    .cw-page .sanc-meta-row{
        display:flex;justify-content:space-between;align-items:center;gap:8px;
        grid-template-columns:none;padding:9px 0;border-bottom:1px solid #F1F5F9;
    }
    .cw-page .sanc-meta-row:last-child{border-bottom:0}
    .cw-page .sanc-meta-row .d-sep{display:none}
    .cw-page .sanc-meta-row .d-label{font-size:.72rem;font-weight:600;color:#64748b}
    .cw-page .sanc-meta-row .d-value{font-size:.84rem;font-weight:700;text-align:right;white-space:nowrap}

    /* KPIs */
    .cw-page .kpi-row{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:.65rem}
    .cw-page .kpi{
        flex-direction:column;align-items:flex-start;justify-content:flex-start;
        gap:3px;padding:.55rem .65rem;min-height:54px;border-radius:12px;
    }
    .cw-page .kpi .l{order:0;font-size:.6rem}
    .cw-page .kpi .n{order:0;font-size:1.05rem}

    /* Query / activity polish */
    .cw-page .query-block{gap:6px}
    .cw-page .query-block .q-meta{grid-template-columns:1fr}
    .cw-page .query-block .q-label{font-size:.66rem;margin-bottom:1px}
    .cw-page .query-actions{margin-top:6px}
    .cw-page .query-actions .btn-ghost{width:100%;justify-content:center;height:34px}

    .cw-page .btn-link-cw .btn-link-full{display:none}
    .cw-page .btn-link-cw .btn-link-short{display:inline}
    .cw-page .timeline li{
        grid-template-columns:20px minmax(0,1fr);column-gap:8px;padding:0 0 10px;
    }
    .cw-page .timeline li:not(:last-child)::before{
        left:9px;top:16px;bottom:0;
    }
    .cw-page .tl-dot{width:20px;height:20px;font-size:.58rem;margin-top:1px}
    .cw-page .tl-body{
        flex-direction:column;align-items:flex-start;justify-content:flex-start;gap:2px;
    }
    .cw-page .tl-title{
        font-size:.78rem;line-height:1.3;white-space:normal;overflow-wrap:anywhere;
    }
    .cw-page .tl-time{font-size:.66rem;white-space:nowrap;padding-top:0}

    .cw-page .detail-row .d-value,
    .cw-page .own-row .d-value,
    .cw-page .query-block .q-value{flex-wrap:nowrap !important}
    .cw-page .detail-row .d-value > i,
    .cw-page .own-row .d-value > i{flex-shrink:0}
}
</style>
@endpush

@section('content')
<div class="cw-page w-full max-w-full px-4 py-4" id="cwPage"
     data-active-tab="{{ $activeTab }}"
     data-active-section="{{ $activeSection ?? '' }}">
    {{-- Header --}}
    <div class="cw-hero">
        <div class="flex items-start gap-3">
            <a href="{{ route('goal.cases.index') }}" class="cw-back" title="Back"><i class="bi bi-arrow-left"></i></a>
            <div>
                <h1 class="cw-title">Loan Case Workspace</h1>
                <p class="cw-subtitle">Manage customer information and loan processing milestones.</p>
                <div class="cw-crumb">
                    <a href="{{ url('/') }}">Home</a> &gt;
                    <a href="{{ route('goal.cases.index') }}">Loan Cases</a> &gt;
                    Case Details
                </div>
            </div>
        </div>
        <div class="cw-actions">
            @if(!empty($canCloseCase))
                <button type="button" class="btn-close-lost-trigger" data-bs-toggle="modal" data-bs-target="#cwCloseLostModal">
                    <i class="bi bi-slash-circle"></i> Close / Lost
                </button>
            @endif
            @if(!empty($canAdvanceStatus) && !empty($next))
                <button type="button" class="btn-primary-cw" data-bs-toggle="modal" data-bs-target="#cwAdvanceStatusModal">
                    <i class="bi bi-arrow-right-circle"></i> Advance Status
                </button>
            @endif
        </div>
    </div>

    {{-- Case summary + progress (single card) --}}
    <div class="cw-summary-card">
        <div class="case-ribbon">
            <div class="rb-lead" aria-hidden="true"><i class="bi bi-briefcase-fill"></i></div>
            <div class="rb-item">
                <div class="rb-text">
                    <div class="rb-label">Case Reference</div>
                    <div class="rb-value">
                        <span id="cwCaseRef">{{ $case->case_no }}</span>
                        <button type="button" class="rb-copy" data-copy="#cwCaseRef" title="Copy case reference"><i class="bi bi-copy"></i></button>
                    </div>
                </div>
            </div>
            @php
                $caseSourceRaw = data_get($case->customer_details, 'case_source')
                    ?: data_get($case->customer_details, 'lead_source')
                    ?: $case->lead?->source;
                $caseSourceMap = [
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
                $caseSourceLabel = data_get($case->customer_details, 'case_source_label')
                    ?: ($caseSourceRaw
                        ? ($caseSourceMap[strtolower((string) $caseSourceRaw)] ?? \Illuminate\Support\Str::title(str_replace('_', ' ', (string) $caseSourceRaw)))
                        : '—');
            @endphp
            <div class="rb-item">
                <i class="bi bi-diagram-3 rb-ico" aria-hidden="true"></i>
                <div class="rb-text">
                    <div class="rb-label">Source</div>
                    <div class="rb-value"><span id="cwCaseSource">{{ $caseSourceLabel }}</span></div>
                </div>
            </div>
            <div class="rb-item">
                <i class="bi bi-person rb-ico" aria-hidden="true"></i>
                <div class="rb-text">
                    <div class="rb-label">Customer</div>
                    <div class="rb-value"><span data-cw-live="customer_name">{{ $case->enteredCustomerName() ?: '—' }}</span></div>
                </div>
            </div>
            <div class="rb-item">
                <i class="bi bi-layers rb-ico" aria-hidden="true"></i>
                <div class="rb-text">
                    <div class="rb-label">Product</div>
                    <div class="rb-value"><span data-cw-live="product">{{ $case->product ?: '—' }}</span></div>
                </div>
            </div>
            <div class="rb-item">
                <i class="bi bi-currency-rupee rb-ico" aria-hidden="true"></i>
                <div class="rb-text">
                    <div class="rb-label">Requested Amount</div>
                    <div class="rb-value"><span data-cw-live="loan_amount_display">{{ $fmtInr($case->loan_amount) }}</span></div>
                </div>
            </div>
            <div class="rb-item">
                <i class="bi bi-bank rb-ico" aria-hidden="true"></i>
                <div class="rb-text">
                    <div class="rb-label">Branch</div>
                    <div class="rb-value"><span data-cw-live="branch">{{ $case->orgUnit?->name ?? '—' }}</span></div>
                </div>
            </div>
            <div class="rb-item rb-status">
                <div class="rb-text">
                    <div class="rb-label">Status</div>
                    <div class="rb-value">
                        <span class="status-pill {{ $statusClass }}">{{ $displayCaseStatus }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="cw-progress" aria-label="Case progress">
            @foreach($progress as $step)
                <div class="cw-step {{ $step['state'] }}" aria-disabled="true">
                    <div class="dot">
                        @if($step['state'] === 'done')
                            <i class="bi bi-check-lg"></i>
                        @elseif($step['state'] === 'rejected')
                            <i class="bi bi-x-lg"></i>
                        @else
                            <i class="bi {{ $step['icon'] ?? 'bi-circle' }}"></i>
                        @endif
                    </div>
                    <div class="step-label">{{ $step['label'] }}</div>
                    @if(!empty($step['at_label']) && in_array($step['state'], ['done', 'active'], true))
                        <span class="step-at">{{ $step['at_label'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @if(isset($errors) && $errors->has('workspace'))
        <div class="alert alert-danger py-2 small">{{ $errors->first('workspace') }}</div>
    @endif
    @if(!empty($workspaceLocked))
        @php
            $lockedStageLabel = $case->listStageLabel() ?: $case->status;
            $showPmsTransferHint = $case->status === 'Disbursed'
                && ! $case->hasPmsInReview()
                && ! $case->hasPmsRejected()
                && $case->pmsItems->isEmpty();
            $accountsStage = $case->accountsProgressLabel();
        @endphp
        <div class="alert alert-warning border-0 py-2 px-3 small d-flex align-items-start gap-2 mb-3" style="border-radius:12px;background:#fff7ed;color:#9a3412">
            <i class="bi bi-lock-fill mt-1"></i>
            <div>
                <strong>Case locked ({{ $lockedStageLabel }}).</strong>
                Sales workspace edits are disabled. Post-disbursement work continues in Accounts / PMS
                @if($case->hasPmsInReview())
                    · PMS review is in progress
                @elseif($case->hasPmsRejected())
                    · review bank note and resubmit to PMS when ready
                @elseif($accountsStage === 'Awaiting BM Payout Request')
                    · raise payout request below
                @elseif($accountsStage)
                    · Accounts stage: {{ $accountsStage }}
                @elseif($showPmsTransferHint)
                    · transfer to PMS remains available
                @endif
                .
            </div>
        </div>
    @endif

    @include('goal.cases.partials.bm_payout_request', ['case' => $case])

    {{-- Tabs (consolidated; role-filtered via $workspaceTabs) --}}
    @php
        $tabsLocked = ! empty($workspaceLocked) && empty($canEdit) && empty($canEditBanking);
        $lockedTabKeys = ['overview', 'customer', 'recommendation', 'banking', 'documents'];
    @endphp
    <div class="cw-tabs {{ $tabsLocked ? 'is-workspace-locked' : '' }}" role="tablist">
        @foreach(($workspaceTabs ?? []) as $key => $meta)
            @php
                $tabIsLocked = in_array($key, $lockedTabKeys, true) && (
                    $key === 'banking'
                        ? (! empty($workspaceLocked) && empty($canEditBanking) && empty($canCorrectPmsMail))
                        : (! empty($workspaceLocked) && empty($canEdit))
                );
            @endphp
            <button type="button"
                    class="cw-tab {{ $activeTab === $key ? 'active' : '' }} {{ $tabIsLocked ? 'is-locked' : '' }}"
                    data-cw-tab="{{ $key }}"
                    role="tab"
                    aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}"
                    @if($tabIsLocked) title="Locked — edits disabled" @endif>
                <i class="bi {{ $meta['icon'] }}"></i><span>{{ $meta['label'] }}</span>
                @if($tabIsLocked)<i class="bi bi-lock-fill cw-tab-lock" aria-hidden="true"></i>@endif
            </button>
        @endforeach
    </div>

    @if($caseSourceLabel && $caseSourceLabel !== '—')
        @php
            $srcLower = strtolower((string) $caseSourceLabel);
            $srcBadgeClass = match (true) {
                str_contains($srcLower, 'direct') => 'is-direct',
                str_contains($srcLower, 'vrm') => 'is-vrm',
                str_contains($srcLower, 'connector') => 'is-connector',
                default => 'is-default',
            };
            $srcBadgeIcon = match ($srcBadgeClass) {
                'is-direct' => 'bi-person-check',
                'is-vrm' => 'bi-headset',
                'is-connector' => 'bi-person-vcard',
                default => 'bi-diagram-3',
            };
        @endphp
        <div class="cw-pane-source-bar">
            <span class="cw-source-badge {{ $srcBadgeClass }}">
                <i class="bi {{ $srcBadgeIcon }}"></i>
                <span>Source Type: {{ $caseSourceLabel }}</span>
            </span>
        </div>
    @endif

    {{-- ===================== OVERVIEW ===================== --}}
    @php
        $em = trim((string) (
            ($app['email'] ?? '') !== '' ? $app['email']
            : (($cd['email'] ?? '') !== '' ? $cd['email']
            : (($case->email ?? '') !== '' ? $case->email
            : ($case->lead?->email ?? '')))
        )) ?: null;
        $mobileDigits = preg_replace('/\D+/', '', (string) ($case->mobile ?? ''));
        $mobileDisplay = strlen($mobileDigits) === 10
            ? ('+91 '.substr($mobileDigits, 0, 5).' '.substr($mobileDigits, 5))
            : ($case->mobile ? ('+91 '.$case->mobile) : null);
        $cwBlank = static function ($v): bool {
            $s = trim((string) ($v ?? ''));
            return $s === '' || $s === '—' || $s === '-' || $s === '–';
        };
        $customerRef = data_get($cd, 'customer_ref', 'CUS-'.str_pad((string) $case->id, 6, '0', STR_PAD_LEFT));
        $panVal = trim((string) ($app['pan'] ?? ($cd['pan'] ?? ''))) ?: '—';
        $lenderVal = trim((string) ($case->lender_name ?: ($mis['bank_name'] ?? ''))) ?: '—';
        $sanctionVal = $fmtInr($case->sanction_amount);
        $lanVal = trim((string) (
            ($mis['lan_number'] ?? null)
            ?: ($case->application_ref ?? null)
            ?: data_get($cd, 'lan_number')
            ?: ''
        )) ?: '—';
        $empTypeVal = $emp['type_applicant'] ?? ($cd['employment_type'] ?? '—');
        $incomeVal = $fmtInr($emp['income_applicant'] ?? ($cd['monthly_income'] ?? null));
        $amountVal = $fmtInr($case->loan_amount);
        $connector = is_array($cd['connector'] ?? null) ? $cd['connector'] : [];
        $hasConnectorDetails = ! empty($workspaceTabs['connector']);
        $connectorPhoneDigits = preg_replace('/\D+/', '', (string) ($connector['phone'] ?? ''));
        $connectorPhoneDisplay = strlen($connectorPhoneDigits) === 10
            ? ('+91 '.substr($connectorPhoneDigits, 0, 5).' '.substr($connectorPhoneDigits, 5))
            : trim((string) ($connector['phone'] ?? ''));
    @endphp
    <div class="cw-pane {{ $activeTab === 'overview' ? 'active' : '' }}" data-pane="overview">
        <div class="overview-grid">
            <div class="overview-main">
                <div class="sec-card detail-card">
                    <div class="sec-head">
                        <div class="sec-head-left">
                            <span class="sec-ico"><i class="bi bi-person"></i></span>
                            <div>
                                <h6>Customer &amp; Loan Details</h6>
                            </div>
                        </div>
                        @if($canEdit)
                            <button type="button" class="btn-link-cw" data-cw-tab-jump="customer"><i class="bi bi-pencil"></i> Edit</button>
                        @endif
                    </div>
                    <div class="sec-body">
                        <div class="detail-mobile-hero">
                            <div class="dmh-top">
                                <div class="dmh-name" data-cw-live="customer_name">{{ $case->enteredCustomerName() ?: '—' }}</div>
                                <span class="pill-soft product" data-cw-live="product" data-cw-live-hide-empty="1" @if(!$case->product) style="display:none" @endif>{{ $case->product }}</span>
                            </div>
                            <div class="dmh-meta">
                                <a data-cw-live="mobile_display" data-cw-live-tel="1" href="{{ $mobileDisplay ? 'tel:+91'.$mobileDigits : '#' }}" @if(!$mobileDisplay) style="display:none" @endif><i class="bi bi-telephone"></i><span data-cw-live="mobile_display">{{ $mobileDisplay }}</span></a>
                                <span class="dmh-amt" data-cw-live="loan_amount_display" data-cw-live-hide-blank="1">{{ $amountVal }}</span>
                            </div>
                        </div>
                        <div class="detail-grid">
                            <div class="detail-col" data-section="Customer">
                                <div class="detail-row {{ $cwBlank($customerRef) ? 'is-empty' : '' }}">
                                    <div class="d-label" data-short="Ref">Customer Reference</div><div class="d-sep">:</div>
                                    <div class="d-value">{{ $customerRef }}</div>
                                </div>
                                <div class="detail-row is-key {{ $cwBlank($case->enteredCustomerName()) ? 'is-empty' : '' }}" data-cw-live-row="customer_name">
                                    <div class="d-label" data-short="Name">Customer Name</div><div class="d-sep">:</div>
                                    <div class="d-value is-strong" data-cw-live="customer_name">{{ $case->enteredCustomerName() ?: '—' }}</div>
                                </div>
                                <div class="detail-row is-key {{ $mobileDisplay ? '' : 'is-empty' }}" data-cw-live-row="mobile_display">
                                    <div class="d-label" data-short="Mobile">Mobile Number</div><div class="d-sep">:</div>
                                    <div class="d-value" data-cw-live-html="mobile_link">
                                        @if($mobileDisplay)
                                            <i class="bi bi-telephone"></i><a href="tel:+91{{ $mobileDigits }}" data-cw-live="mobile_display" data-cw-live-tel="1">{{ $mobileDisplay }}</a>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </div>
                                <div class="detail-row {{ $em ? '' : 'is-empty' }}" data-cw-live-row="email">
                                    <div class="d-label">Email</div><div class="d-sep">:</div>
                                    <div class="d-value" data-cw-live-html="email_link">
                                        @if($em)
                                            <i class="bi bi-envelope"></i><a href="mailto:{{ $em }}" data-cw-live="email" data-cw-live-mailto="1">{{ $em }}</a>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </div>
                                <div class="detail-row {{ $cwBlank($panVal) ? 'is-empty' : '' }}" data-cw-live-row="applicant_pan">
                                    <div class="d-label">PAN</div><div class="d-sep">:</div>
                                    <div class="d-value" data-cw-live="applicant_pan">{{ $panVal }}</div>
                                </div>
                                <div class="detail-row">
                                    <div class="d-label">Consent</div><div class="d-sep">:</div>
                                    <div class="d-value">
                                        <span class="pill-soft consent {{ $consentLabel === 'Recorded' ? '' : 'warn' }}">
                                            @if($consentLabel === 'Recorded')<i class="bi bi-check-lg"></i>@endif
                                            {{ $consentLabel }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="detail-col" data-section="Loan">
                                <div class="detail-row is-key {{ $case->product ? '' : 'is-empty' }}" data-cw-live-row="product">
                                    <div class="d-label">Product</div><div class="d-sep">:</div>
                                    <div class="d-value" data-cw-live-html="product_pill">
                                        @if($case->product)
                                            <span class="pill-soft product" data-cw-live="product">{{ $case->product }}</span>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </div>
                                <div class="detail-row is-key {{ $cwBlank($amountVal) ? 'is-empty' : '' }}" data-cw-live-row="loan_amount_display">
                                    <div class="d-label" data-short="Amount">Requested Amount</div><div class="d-sep">:</div>
                                    <div class="d-value is-strong" data-cw-live="loan_amount_display">{{ $amountVal }}</div>
                                </div>
                                <div class="detail-row {{ $cwBlank($lenderVal) ? 'is-empty' : '' }}" data-cw-live-row="lender_name">
                                    <div class="d-label">Lender</div><div class="d-sep">:</div>
                                    <div class="d-value" data-cw-live="lender_name">{{ $lenderVal }}</div>
                                </div>
                                <div class="detail-row {{ $cwBlank($sanctionVal) ? 'is-empty' : '' }}" data-cw-live-row="sanction_amount_display">
                                    <div class="d-label" data-short="Sanction">Sanctioned Amount</div><div class="d-sep">:</div>
                                    <div class="d-value is-strong" data-cw-live="sanction_amount_display">{{ $sanctionVal }}</div>
                                </div>
                                <div class="detail-row {{ $cwBlank($empTypeVal) ? 'is-empty' : '' }}" data-cw-live-row="employment_type">
                                    <div class="d-label" data-short="Employment">Employment Type</div><div class="d-sep">:</div>
                                    <div class="d-value" data-cw-live="employment_type">{{ $empTypeVal }}</div>
                                </div>
                                <div class="detail-row {{ $cwBlank($incomeVal) ? 'is-empty' : '' }}" data-cw-live-row="monthly_income_display">
                                    <div class="d-label" data-short="Income">Monthly Income</div><div class="d-sep">:</div>
                                    <div class="d-value is-strong" data-cw-live="monthly_income_display">{{ $incomeVal }}</div>
                                </div>
                                <div class="detail-row {{ $cwBlank($lanVal) ? 'is-empty' : '' }}" data-cw-live-row="lan_number">
                                    <div class="d-label" data-short="LAN">Loan A/c (LAN)</div><div class="d-sep">:</div>
                                    <div class="d-value is-strong" data-cw-live="lan_number">{{ $lanVal }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sec-card cw-table-card">
                    <div class="sec-head has-line">
                        <div class="sec-head-left">
                            <span class="sec-ico"><i class="bi bi-layers"></i></span>
                            <div><h6>Lender Applications</h6></div>
                        </div>
                    </div>
                    <div class="cw-table-wrap">
                        @if($case->bankApplications->isEmpty())
                            <div class="cw-empty-inline">No lender applications yet.</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Lender</th>
                                            <th>Bank Login ID</th>
                                            <th>Login Date</th>
                                            <th>Status</th>
                                            <th>Assigned Follow-up</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($case->bankApplications->take(5) as $ba)
                                            @php
                                                $hasLoginId = filled($ba->application_ref);
                                                $baDisplayStatus = (! $hasLoginId && $ba->status === 'Bank Login')
                                                    ? 'Ready for Login'
                                                    : (string) ($ba->status ?: 'Ready for Login');
                                                $baStatusClass = match($baDisplayStatus){
                                                    'Processing' => 'process',
                                                    'Bank Query' => 'query',
                                                    'Sanctioned' => 'ok',
                                                    'Disbursed' => 'done',
                                                    'Rejected' => 'bad',
                                                    'Ready for Login' => 'pending',
                                                    default => 'login',
                                                };
                                                $lenderName = (string) ($ba->lender_name ?? '');
                                                $lenderKey = strtolower($lenderName);
                                                $chipClass = match(true){
                                                    str_contains($lenderKey, 'hdfc') => 'hdfc',
                                                    str_contains($lenderKey, 'icici') => 'icici',
                                                    str_contains($lenderKey, 'sbi') || str_contains($lenderKey, 'state bank') => 'sbi',
                                                    str_contains($lenderKey, 'axis') => 'axis',
                                                    default => '',
                                                };
                                                $chipLabel = collect(preg_split('/\s+/', trim($lenderName)))
                                                    ->filter()
                                                    ->take(2)
                                                    ->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))
                                                    ->implode('') ?: 'BK';
                                            @endphp
                                            <tr>
                                                <td data-label="Lender">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="lender-chip {{ $chipClass }}">{{ $chipLabel }}</span>
                                                        <span class="fw-semibold">{{ $ba->lender_name }}</span>
                                                    </div>
                                                </td>
                                                <td data-label="Bank Login ID">{{ $ba->application_ref ?: 'Not added' }}</td>
                                                <td data-label="Login">{{ $hasLoginId && $ba->login_date ? $ba->login_date->format('d M Y') : '—' }}</td>
                                                <td data-label="Status"><span class="status-pill {{ $baStatusClass }}">{{ $baDisplayStatus }}</span></td>
                                                <td data-label="Follow-up">{{ optional($ba->follow_up_at)->format('d M Y') ?: '—' }}</td>
                                                <td class="text-end cw-col-actions" data-label="Actions">
                                                    <button type="button" class="btn-action" data-cw-tab-jump="lenders" aria-label="Open lenders"><i class="bi bi-three-dots-vertical"></i></button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        <div class="cw-table-note"><i class="bi bi-info-circle"></i>A case can have multiple lender applications.</div>
                    </div>
                </div>

                @if(!empty($documentsFeatureEnabled))
                <div class="sec-card cw-table-card">
                    <div class="sec-head has-line">
                        <div class="sec-head-left">
                            <span class="sec-ico"><i class="bi bi-clipboard-check"></i></span>
                            <div>
                                <h6>Documents</h6>
                                <div class="sec-sub">Add documents, mark required, record &amp; verify</div>
                            </div>
                        </div>
                        <button type="button" class="btn-link-cw" data-cw-tab-jump="documents">View All →</button>
                    </div>
                    <div class="cw-table-wrap">
                        @if(collect($docs)->isEmpty())
                            <div class="cw-empty-inline">No documents yet. Open Documents to add checklist items.</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Document Type</th>
                                            <th>Recorded</th>
                                            <th>Status</th>
                                            <th>Reviewer</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach(collect($docs)->take(5) as $doc)
                                            @php
                                                $row = is_array($doc) ? $doc : [];
                                                $stLabel = \App\Services\Goal\GoalDocumentCatalog::displayStatus($row);
                                                $badge = match($stLabel){
                                                    'Verified' => 'ok',
                                                    'Rejected' => 'bad',
                                                    'Pending Verification' => 'warn',
                                                    default => 'warn',
                                                };
                                                $label = $row['label'] ?? $row['key'] ?? 'Document';
                                                $recorded = $row['uploaded_at'] ?? ($row['received_at'] ?? null);
                                                $docIcon = match(true){
                                                    str_contains(strtolower((string)$label), 'income') => 'bi-cash-stack',
                                                    str_contains(strtolower((string)$label), 'address') => 'bi-geo-alt',
                                                    str_contains(strtolower((string)$label), 'identity') || str_contains(strtolower((string)$label), 'id proof') || str_contains(strtolower((string)$label), 'pan') || str_contains(strtolower((string)$label), 'aadhaar') => 'bi-person-vcard',
                                                    default => 'bi-file-earmark-text',
                                                };
                                            @endphp
                                            <tr>
                                                <td data-label="Document">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <i class="bi {{ $docIcon }} doc-type-ico"></i>
                                                        <span class="fw-semibold">{{ $label }}</span>
                                                    </div>
                                                </td>
                                                <td data-label="Recorded">{{ $recorded ?: '—' }}</td>
                                                <td data-label="Status">
                                                    <span class="doc-badge {{ $badge }}">
                                                        @if($stLabel === 'Verified')<i class="bi bi-check-lg"></i>
                                                        @elseif($stLabel === 'Rejected')<i class="bi bi-x-lg"></i>
                                                        @elseif($stLabel === 'Not recorded')<i class="bi bi-dash-lg"></i>
                                                        @else<i class="bi bi-clock"></i>@endif
                                                        {{ $stLabel }}
                                                    </span>
                                                </td>
                                                <td data-label="Reviewer">{{ $row['reviewer'] ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            <div class="overview-side">
                @php
                    $leadSourceRaw = $case->lead?->source ?? data_get($cd, 'lead_source');
                    $leadSourceMap = [
                        'vrm' => 'VRM Calling',
                        'vrm_calling' => 'VRM Calling',
                        'walk_in' => 'Walk-in',
                        'referral' => 'Referral',
                        'partner' => 'Partner',
                        'digital' => 'Digital',
                        'direct_case' => 'Direct Source',
                        'direct_source' => 'Direct Source',
                        'connector_source' => 'Connector Source',
                        'distributor_source' => 'Distribution/Aggregator Source',
                    ];
                    $leadSourceLabel = data_get($cd, 'case_source_label')
                        ?: ($leadSourceRaw
                            ? ($leadSourceMap[strtolower((string) $leadSourceRaw)] ?? \Illuminate\Support\Str::title(str_replace('_', ' ', (string) $leadSourceRaw)))
                            : '—');
                    $ownerDisplay = $case->owner ? ($roleLabel($case->owner).' - '.$case->owner->name) : '—';
                    $bmDisplay = $branchManager ? ($roleLabel($branchManager).' - '.$branchManager->name) : '—';
                    $queryOwner = $openQuery?->responsible
                        ? ($roleLabel($openQuery->responsible).' - '.$openQuery->responsible->name)
                        : ($openQuery?->responsible?->name ?? '—');
                @endphp
                <div class="sec-card">
                    <div class="sec-head has-line">
                        <div class="sec-head-left">
                            <span class="sec-ico"><i class="bi bi-people"></i></span>
                            <div><h6>Case Ownership</h6></div>
                        </div>
                    </div>
                    <div class="sec-body">
                        <div class="own-list">
                            @foreach([
                                ['ico' => 'bi-building', 'label' => 'Branch', 'value' => $case->orgUnit?->name ?? '—', 'valIco' => null],
                                ['ico' => 'bi-person', 'label' => 'SM/JSM Owner', 'value' => $ownerDisplay, 'valIco' => $case->owner ? 'bi-person-circle' : null],
                                ['ico' => 'bi-person-vcard', 'label' => 'Branch Manager', 'value' => $bmDisplay, 'valIco' => $branchManager ? 'bi-person-circle' : null],
                                ['ico' => 'bi-diagram-3', 'label' => 'Lead Source', 'value' => $leadSourceLabel, 'valIco' => $leadSourceRaw ? 'bi-telephone' : null],
                            ] as $row)
                                <div class="own-row">
                                    <span class="own-ico"><i class="bi {{ $row['ico'] }}"></i></span>
                                    <span class="d-label">{{ $row['label'] }}</span>
                                    <span class="d-sep">:</span>
                                    <span class="d-value">
                                        @if($row['valIco'])<i class="bi {{ $row['valIco'] }} val-ico"></i>@endif
                                        <span>{{ $row['value'] }}</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="sec-card {{ $openQuery ? 'query-alert' : '' }}">
                    <div class="sec-head has-line">
                        <div class="sec-head-left">
                            <span class="sec-ico {{ $openQuery ? 'ico-amber' : '' }}"><i class="bi {{ $openQuery ? 'bi-exclamation-triangle' : 'bi-patch-check' }}"></i></span>
                            <div><h6>Pending Bank Query</h6></div>
                        </div>
                        @if($openQuery)
                            <span class="pill-pending">Pending</span>
                        @endif
                    </div>
                    <div class="sec-body">
                        @if($openQuery)
                            <div class="query-block">
                                <div>
                                    <div class="q-label">Query Summary</div>
                                    <div class="q-summary">{{ \Illuminate\Support\Str::limit($openQuery->details, 110) }}</div>
                                </div>
                                <div class="q-meta">
                                    <div>
                                        <div class="q-label">Responsible</div>
                                        <div class="q-value"><i class="bi bi-person-circle"></i>{{ $queryOwner }}</div>
                                    </div>
                                    <div>
                                        <div class="q-label">Due Date</div>
                                        <div class="q-value"><i class="bi bi-calendar3"></i>{{ optional($openQuery->due_at)->format('d M Y') ?: '—' }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="query-actions">
                                <button type="button" class="btn-ghost query-view" data-cw-tab-jump="{{ str_starts_with((string) ($openQuery->query_ref ?? ''), 'BQ-S') ? 'banking' : 'queries' }}">View Query</button>
                            </div>
                        @else
                            <div class="text-center text-muted py-2">
                                <i class="bi bi-check2-circle d-block fs-4 mb-1 opacity-50"></i>
                                No open bank queries.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="sec-card">
                    <div class="sec-head has-line">
                        <div class="sec-head-left">
                            <span class="sec-ico"><i class="bi bi-layers"></i></span>
                            <div><h6>Sanction &amp; Disbursement</h6></div>
                        </div>
                    </div>
                    <div class="sec-body">
                        @php
                            $sanctionAmt = $activeSanction?->sanction_amount ?? $case->sanction_amount;
                            $remainingAmt = $sanctionCap > 0
                                ? max(0, $sanctionCap - $verifiedDisbTotal - $pendingDisbTotal)
                                : null;
                            $sanctionDateLabel = optional($activeSanction?->sanction_date ?? $case->sanction_date)->format('d M Y') ?: '—';
                        @endphp
                        @if($activeSanction || $verifiedDisbTotal > 0 || $case->sanction_amount)
                            <div class="sanc-mini-grid">
                                <div class="sanc-mini violet">
                                    <span class="sm-ico"><i class="bi bi-currency-rupee"></i></span>
                                    <div>
                                        <div class="sm-label">Sanctioned Amount</div>
                                        <div class="sm-value">{{ $fmtInr($sanctionAmt) }}</div>
                                    </div>
                                </div>
                                <div class="sanc-mini green">
                                    <span class="sm-ico"><i class="bi bi-file-earmark-check"></i></span>
                                    <div>
                                        <div class="sm-label"><span class="sm-label-full">Total Disbursed <span class="sm-note">(Verified)</span></span><span class="sm-label-short">Disbursed (Verified)</span></div>
                                        <div class="sm-value">{{ $fmtInr($verifiedDisbTotal) }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="sanc-meta">
                                <div class="sanc-meta-row">
                                    <span class="d-label">Remaining Amount</span><span class="d-sep">:</span>
                                    <span class="d-value">{{ $remainingAmt !== null ? $fmtInr($remainingAmt) : '—' }}</span>
                                </div>
                                <div class="sanc-meta-row">
                                    <span class="d-label">Sanction Date</span><span class="d-sep">:</span>
                                    <span class="d-value">{{ $sanctionDateLabel }}</span>
                                </div>
                            </div>
                        @else
                            <div class="text-center text-muted py-3">
                                <i class="bi bi-inbox d-block fs-4 mb-1 opacity-50"></i>
                                No sanction or disbursement recorded yet.<br>
                                <span class="small">These details become available as processing progresses.</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="sec-card">
                    <div class="sec-head has-line">
                        <div class="sec-head-left">
                            <span class="sec-ico ico-blue"><i class="bi bi-clock-history"></i></span>
                            <div><h6>Recent Activity</h6></div>
                        </div>
                        <button type="button" class="btn-link-cw" data-cw-tab-jump="activity"><span class="btn-link-full">View Activity History →</span><span class="btn-link-short">View all →</span></button>
                    </div>
                    <div class="sec-body" style="padding-top:8px">
                        <ul class="timeline">
                            @forelse($case->events->take(5) as $ev)
                                @php
                                    $evMeta = is_array($ev->meta ?? null) ? $ev->meta : [];
                                    $evType = (string) ($ev->event_type ?? '');
                                    $evTitle = (string) ($ev->title ?? '');
                                    $isRecoRejected = $evType === 'bm_reco'
                                        && (
                                            ($evMeta['action'] ?? null) === 'Rejected'
                                            || str_contains($evTitle, 'Rejected')
                                        );
                                    $rejectDetail = filled($evMeta['rejection_reason'] ?? null)
                                        ? (string) $evMeta['rejection_reason']
                                        : (filled($ev->body) && str_starts_with((string) $ev->body, 'Reason:')
                                            ? trim(substr((string) $ev->body, 7))
                                            : null);
                                    $titleLower = strtolower($evTitle);
                                    $dot = match (true) {
                                        $isRecoRejected => 'amber',
                                        in_array($evType, ['accounts', 'payout', 'revenue'], true) => 'teal',
                                        in_array($evType, ['created', 'status', 'sanction', 'disbursement'], true) => 'green',
                                        $evType === 'document' => 'teal',
                                        in_array($evType, ['application', 'pms'], true) => 'blue',
                                        in_array($evType, ['query', 'assignment', 'bm_reco'], true) => 'amber',
                                        default => 'slate',
                                    };
                                    $ico = match (true) {
                                        str_contains($titleLower, 'pay-in') || str_contains($titleLower, 'payin') => 'bi-cash-stack',
                                        str_contains($titleLower, 'payout') => 'bi-wallet2',
                                        str_contains($titleLower, 'company invoice') => 'bi-file-earmark-text',
                                        str_contains($titleLower, 'bank invoice') => 'bi-bank',
                                        str_contains($titleLower, 'released') => 'bi-shield-check',
                                        $evType === 'created' => 'bi-plus-lg',
                                        $evType === 'document' => 'bi-cloud-upload',
                                        $evType === 'application' => 'bi-layers',
                                        $evType === 'disbursement' => 'bi-cash-coin',
                                        $evType === 'sanction' => 'bi-award',
                                        $evType === 'query' => 'bi-chat-left-text',
                                        $evType === 'assignment' => 'bi-person-check',
                                        $evType === 'status' => 'bi-arrow-right-circle',
                                        $evType === 'bm_reco' => $isRecoRejected ? 'bi-x-circle' : 'bi-lightbulb',
                                        $evType === 'accounts' => 'bi-journal-check',
                                        $evType === 'payout' => 'bi-wallet2',
                                        $evType === 'pms' => 'bi-shield-check',
                                        default => 'bi-circle-fill',
                                    };
                                    $detail = null;
                                    if ($rejectDetail) {
                                        $detail = 'Reason: '.$rejectDetail;
                                        $detailReject = true;
                                    } elseif (filled($ev->body) && ! $isRecoRejected) {
                                        $detailReject = false;
                                        $raw = trim((string) $ev->body);
                                        // Prefer email · invoice no; drop long storage paths.
                                        if (preg_match('/([^\s]+@[^\s]+)/', $raw, $mEmail)) {
                                            $detail = $mEmail[1];
                                            if (preg_match('/(GLC\/INV\/[0-9\/\-]+|[A-Z]{2,}\/?INV\/?[0-9\/\-]+)/i', $raw, $mInv)) {
                                                $detail .= ' · '.$mInv[1];
                                            } elseif (preg_match('/([A-Za-z0-9._-]+\.pdf)/i', $raw, $mPdf)) {
                                                $detail .= ' · '.$mPdf[1];
                                            }
                                        } elseif (preg_match('/([A-Za-z0-9._-]+\.pdf)/i', $raw, $mPdf)) {
                                            $detail = $mPdf[1];
                                        } else {
                                            $detail = \Illuminate\Support\Str::limit($raw, 90);
                                        }
                                    } else {
                                        $detailReject = false;
                                    }
                                @endphp
                                <li>
                                    <span class="tl-dot {{ $dot }}"><i class="bi {{ $ico }}"></i></span>
                                    <div class="tl-body">
                                        <div class="tl-copy">
                                            <span class="tl-title">{{ $ev->title }}</span>
                                            @if($detail)
                                                <span class="tl-detail {{ !empty($detailReject) ? 'tl-detail-reject' : '' }}">{{ $detail }}</span>
                                            @endif
                                        </div>
                                        <span class="tl-time">{{ $ev->created_at?->format('d M, h:i a') }}</span>
                                    </div>
                                </li>
                            @empty
                                <li style="grid-template-columns:1fr">
                                    <div class="text-center text-muted py-3 w-100">
                                        <i class="bi bi-clock-history d-block mb-1 opacity-50" style="font-size:1.1rem"></i>
                                        <span class="small">No activity yet.</span>
                                    </div>
                                </li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($hasConnectorDetails)
    {{-- ===================== CONNECTOR ===================== --}}
    <div class="cw-pane {{ $activeTab === 'connector' ? 'active' : '' }}" data-pane="connector">
        <div class="sec-card detail-card">
            <div class="sec-head">
                <div class="sec-head-left">
                    <span class="sec-ico"><i class="bi bi-person-vcard"></i></span>
                    <div>
                        <h6>Connector Details</h6>
                    </div>
                </div>
            </div>
            <div class="sec-body">
                <div class="detail-grid">
                    <div class="detail-col" data-section="Connector">
                        <div class="detail-row {{ $cwBlank($connector['name'] ?? '') ? 'is-empty' : '' }}">
                            <div class="d-label">Name</div><div class="d-sep">:</div>
                            <div class="d-value is-strong">{{ trim((string) ($connector['name'] ?? '')) ?: '—' }}</div>
                        </div>
                        <div class="detail-row {{ $cwBlank($connector['email'] ?? '') ? 'is-empty' : '' }}">
                            <div class="d-label">Email</div><div class="d-sep">:</div>
                            <div class="d-value">
                                @if(! $cwBlank($connector['email'] ?? ''))
                                    <a href="mailto:{{ $connector['email'] }}">{{ $connector['email'] }}</a>
                                @else
                                    —
                                @endif
                            </div>
                        </div>
                        <div class="detail-row {{ $cwBlank($connectorPhoneDisplay) ? 'is-empty' : '' }}">
                            <div class="d-label">Phone no</div><div class="d-sep">:</div>
                            <div class="d-value">
                                @if($connectorPhoneDigits !== '')
                                    <a href="tel:+91{{ $connectorPhoneDigits }}">{{ $connectorPhoneDisplay }}</a>
                                @else
                                    —
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="detail-col" data-section="Bank">
                        <div class="detail-row {{ $cwBlank($connector['bank_name'] ?? '') ? 'is-empty' : '' }}">
                            <div class="d-label">Bank name</div><div class="d-sep">:</div>
                            <div class="d-value">{{ trim((string) ($connector['bank_name'] ?? '')) ?: '—' }}</div>
                        </div>
                        <div class="detail-row {{ $cwBlank($connector['account_number'] ?? '') ? 'is-empty' : '' }}">
                            <div class="d-label">Account number</div><div class="d-sep">:</div>
                            <div class="d-value">{{ trim((string) ($connector['account_number'] ?? '')) ?: '—' }}</div>
                        </div>
                        <div class="detail-row {{ $cwBlank($connector['ifsc'] ?? '') ? 'is-empty' : '' }}">
                            <div class="d-label">IFSC</div><div class="d-sep">:</div>
                            <div class="d-value">{{ trim((string) ($connector['ifsc'] ?? '')) ?: '—' }}</div>
                        </div>
                        <div class="detail-row {{ $cwBlank($connector['branch'] ?? '') ? 'is-empty' : '' }}">
                            <div class="d-label">Branch</div><div class="d-sep">:</div>
                            <div class="d-value">{{ trim((string) ($connector['branch'] ?? '')) ?: '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ===================== CUSTOMER ===================== --}}
    <div class="cw-pane {{ $activeTab === 'customer' ? 'active' : '' }}" data-pane="customer">
        @if($hasConnectorDetails)
            <div class="sec-card detail-card" style="margin-bottom:12px">
                <div class="sec-head">
                    <div class="sec-head-left">
                        <span class="sec-ico"><i class="bi bi-person-vcard"></i></span>
                        <div>
                            <h6>Connector</h6>
                        </div>
                    </div>
                    <button type="button" class="btn-link-cw" data-cw-tab-jump="connector">View connector</button>
                </div>
                <div class="sec-body">
                    <div class="detail-grid">
                        <div class="detail-col">
                            <div class="detail-row">
                                <div class="d-label">Name</div><div class="d-sep">:</div>
                                <div class="d-value is-strong">{{ trim((string) ($connector['name'] ?? '')) ?: '—' }}</div>
                            </div>
                            <div class="detail-row">
                                <div class="d-label">Phone no</div><div class="d-sep">:</div>
                                <div class="d-value">{{ $connectorPhoneDisplay !== '' ? $connectorPhoneDisplay : '—' }}</div>
                            </div>
                        </div>
                        <div class="detail-col">
                            <div class="detail-row">
                                <div class="d-label">Email</div><div class="d-sep">:</div>
                                <div class="d-value">{{ trim((string) ($connector['email'] ?? '')) ?: '—' }}</div>
                            </div>
                            <div class="detail-row">
                                <div class="d-label">Bank</div><div class="d-sep">:</div>
                                <div class="d-value">{{ trim((string) ($connector['bank_name'] ?? '')) ?: '—' }}{{ !empty($connector['account_number']) ? ' · '.$connector['account_number'] : '' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        <form method="POST" action="{{ route('goal.cases.workspace', $case) }}" id="cwWorkspaceForm" class="js-cw-ajax-save" data-no-loader novalidate>
            @csrf
            <input type="hidden" name="cw_tab" value="customer" data-cw-fixed-tab="1">
            @include('goal.cases.partials.customer_fields')
            @include('goal.cases.partials.existing_hl_bt')
            </div>{{-- /#cwCustomerLayout --}}
            @if($canEdit)
            <div class="cw-footer">
                <div class="hint mb-0">Saves customer, collateral, and existing HL (BT) for this case.</div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('goal.cases.show', ['case' => $case, 'tab' => 'overview']) }}" class="btn btn-outline-secondary" style="height:42px;border-radius:10px;display:inline-flex;align-items:center;">Cancel</a>
                    <button type="submit" class="btn-save"><i class="bi bi-check2"></i> Save Case</button>
                </div>
            </div>
            @endif
        </form>
    </div>

    {{-- ===================== BM RECOMMENDATION ===================== --}}
    <div class="cw-pane {{ $activeTab === 'recommendation' ? 'active' : '' }}" data-pane="recommendation">
        @php
            $canEditReco = $canEditReco ?? $canEdit;
            $canSubmitReco = $canSubmitReco ?? false;
            $canBmSubmitToCluster = $canBmSubmitToCluster ?? false;
            $canClusterFinalFromDraft = $canClusterFinalFromDraft ?? false;
            $canApproveReco = $canApproveReco ?? false;
            $canEditRecoCore = $canEditRecoCore ?? ($canEditReco || $canApproveReco);
            $canSelectRecoBank = $canSelectRecoBank ?? $canEditRecoCore;
            $submitRecoTarget = $submitRecoTarget ?? 'bm';
            $recoStatus = $recoStatus ?? 'Draft';
            $recoReviewStage = $recoReviewStage ?? null;
            // BM submit-to-cluster OR sales submit-to-BM (never both; BM path wins via target=cluster).
            $showSubmitReco = $canSubmitReco || $canBmSubmitToCluster;
            if ($canBmSubmitToCluster) {
                $submitRecoTarget = 'cluster';
            }
            $roPage = $ro;
            $disPage = $dis;
            $ro = $canEditReco ? '' : 'readonly';
            $dis = $canEditReco ? '' : 'disabled';
            $roCore = $canEditRecoCore ? '' : 'readonly';
            $disCore = $canEditRecoCore ? '' : 'disabled';
            $disBank = $canSelectRecoBank ? '' : 'disabled';
        @endphp
        <form method="POST" action="{{ route('goal.cases.workspace', $case) }}" id="cwRecommendationForm" class="js-cw-ajax-save" data-no-loader novalidate>
            @csrf
            <input type="hidden" name="cw_tab" value="recommendation" data-cw-fixed-tab="1">
            <input type="hidden" name="customer_name" value="{{ old('customer_name', $case->customer_name) }}">
            <input type="hidden" name="mobile" value="{{ old('mobile', $case->mobile) }}">
            @include('goal.cases.partials.customer_extras')
            @if($canEditReco || $showSubmitReco || $canApproveReco || $canSelectRecoBank || $canEditRecoCore || in_array($recoStatus, ['Pending BM', 'Pending Cluster', 'Submitted', 'Approved', 'Rejected'], true))
            @php
                $recoStickyTone = match ($recoStatus) {
                    'Pending BM', 'Pending Cluster', 'Submitted' => 'is-submitted',
                    'Approved' => 'is-approved',
                    'Rejected' => 'is-rejected',
                    default => '',
                };
                $brSticky = is_array($case->bm_reco ?? null) ? $case->bm_reco : [];
            @endphp
            <div class="cw-footer cw-reco-sticky-bar {{ $recoStickyTone }}">
                <div class="hint mb-0 cw-reco-sticky-hint">
                    @if($canApproveReco && $recoReviewStage === 'bm')
                        Status: <strong>Pending BM</strong> — BM can approve (sends to Cluster) or reject with a reason.
                    @elseif($canApproveReco && $recoReviewStage === 'cluster' && $canClusterFinalFromDraft)
                        Status: <strong>Draft</strong> — BM did not submit. Fill details if needed, then give final approval or reject.
                    @elseif($canApproveReco && $recoReviewStage === 'cluster')
                        Status: <strong>Pending Cluster</strong> — Cluster final approval pushes bank details into Banking, or reject with a reason.
                    @elseif($recoStatus === 'Pending BM' || $recoStatus === 'Submitted')
                        Status: <strong>Pending BM</strong> — awaiting Branch Manager review.
                    @elseif($recoStatus === 'Pending Cluster')
                        Status: <strong>Pending Cluster</strong> — awaiting Cluster final approval. Sales cannot resubmit for BM.
                    @elseif($recoStatus === 'Approved')
                        Status: <strong>Approved</strong> — bank details are available under Banking.
                    @elseif($recoStatus === 'Rejected')
                        @if($showSubmitReco && ($submitRecoTarget ?? 'bm') === 'cluster')
                            Status: <strong>Rejected</strong> — revise, save, then submit for Cluster approval.
                        @elseif($showSubmitReco)
                            Status: <strong>Rejected</strong> — revise, save, then resubmit for BM review.
                        @else
                            Status: <strong>Rejected</strong> — awaiting revision and resubmit for BM review.
                        @endif
                        @if(!empty($brSticky['rejection_reason']))
                            <span class="cw-reco-sticky-reason">Reason: {{ $brSticky['rejection_reason'] }}</span>
                        @endif
                    @elseif($showSubmitReco && ($submitRecoTarget ?? 'bm') === 'cluster')
                        Status: <strong>Draft</strong> — save first if you changed fields, then submit for Cluster approval.
                    @elseif($showSubmitReco)
                        Status: <strong>Draft</strong> — save first if you changed fields, then submit for BM review.
                    @elseif($recoStatus === 'Draft' && !empty($canEditRecoCore))
                        Status: <strong>Draft</strong> — you can set bank and recommendation details, then save.
                    @elseif($recoStatus === 'Draft')
                        Status: <strong>Draft</strong> — awaiting completion and submit.
                    @else
                        Status: <strong>{{ $recoStatus }}</strong>
                    @endif
                </div>
                <div class="cw-reco-sticky-actions">
                    @if($canApproveReco)
                        <div class="cw-reco-review-group">
                            <input type="text" id="cwBmRecoRejectReason" class="cw-reco-reject-input" placeholder="Rejection reason (required to reject)" autocomplete="off">
                            <button type="button" class="btn-reco-reject" id="cwBmRecoRejectBtn">
                                <i class="bi bi-x-circle"></i> Reject
                            </button>
                        </div>
                        @if($canEditRecoCore && ! $canEditReco)
                            <button type="submit" class="btn-save" form="cwRecommendationForm"><i class="bi bi-check2"></i> Save Details</button>
                        @endif
                        <button type="submit" form="cwBmRecoApproveForm" class="btn-reco-approve">
                            @if($recoReviewStage === 'bm')
                                <i class="bi bi-check2-circle"></i> Approve &amp; Send to Cluster
                            @else
                                <i class="bi bi-check2-circle"></i> Approve (Final)
                            @endif
                        </button>
                    @elseif($canEditReco || $showSubmitReco || $canSelectRecoBank || $canEditRecoCore)
                        <a href="{{ route('goal.cases.show', ['case' => $case, 'tab' => 'overview']) }}" class="btn btn-outline-secondary" style="height:42px;border-radius:10px;display:inline-flex;align-items:center;white-space:nowrap;">Cancel</a>
                        @if($canEditReco)
                            <button type="submit" class="btn-save"><i class="bi bi-check2"></i> Save Recommendation</button>
                        @elseif($canEditRecoCore || $canSelectRecoBank)
                            <button type="submit" class="btn-save"><i class="bi bi-check2"></i> Save Details</button>
                        @endif
                        @if($showSubmitReco)
                            <button type="submit" form="cwBmRecoSubmitForm" class="btn-reco-submit">
                                @if(($submitRecoTarget ?? 'bm') === 'cluster')
                                    <i class="bi bi-send-check"></i> Submit for Cluster Approval
                                @else
                                    <i class="bi bi-send-check"></i> Submit for BM Review
                                @endif
                            </button>
                        @endif
                    @endif
                </div>
            </div>
            @endif
        </form>

        @if($showSubmitReco)
        <form id="cwBmRecoSubmitForm" method="POST" action="{{ route('goal.cases.bm-reco.submit', $case) }}" class="js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
        </form>
        @endif
        @if($canApproveReco)
        <form id="cwBmRecoApproveForm" method="POST" action="{{ route('goal.cases.bm-reco.review', $case) }}" class="js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            <input type="hidden" name="review_action" value="Approved">
        </form>
        <form id="cwBmRecoRejectForm" method="POST" action="{{ route('goal.cases.bm-reco.review', $case) }}" class="js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            <input type="hidden" name="review_action" value="Rejected">
            <input type="hidden" name="rejection_reason" value="">
        </form>
        @endif

        {{-- Equifax forms live outside cwRecommendationForm (HTML forbids nested forms). --}}
        @if($canEditReco)
        <form id="cwEquifaxUploadForm" method="POST" action="{{ route('goal.cases.bm-reco.equifax', $case) }}" enctype="multipart/form-data" class="d-none js-cw-ajax-save" data-no-loader data-ajax-reload="1" aria-hidden="true">
            @csrf
        </form>
        <form id="cwEquifaxRemoveForm" method="POST" action="{{ route('goal.cases.bm-reco.equifax.remove', $case) }}" class="d-none js-cw-ajax-save" data-no-loader data-ajax-reload="1" aria-hidden="true">
            @csrf
            @method('DELETE')
        </form>
        @endif
        @php
            $ro = $roPage;
            $dis = $disPage;
        @endphp
    </div>

    {{-- ===================== DOCUMENTS ===================== --}}
    @if(!empty($documentsFeatureEnabled))
    <div class="cw-pane {{ $activeTab === 'documents' ? 'active' : '' }}" data-pane="documents">
        @include('goal.cases.partials.tab_documents')
    </div>
    @endif

    {{-- ===================== BANKING (Lender Applications) ===================== --}}
    <div class="cw-pane {{ $activeTab === 'banking' ? 'active' : '' }}" data-pane="banking">
        <div class="cw-section is-active" data-section="lenders">
            @include('goal.cases.partials.tab_lenders', ['canEdit' => $canEditBanking])
            @include('goal.cases.partials.tab_disbursement_details', [
                'canEdit' => $canEditBanking,
                'canCorrectPmsMail' => $canCorrectPmsMail,
            ])
        </div>
    </div>

    {{-- ===================== BRANCH MIS ===================== --}}
    @if(!empty($workspaceTabs['mis']))
    <div class="cw-pane {{ $activeTab === 'mis' ? 'active' : '' }}" data-pane="mis">
        @include('goal.cases.partials.tab_branch_mis')
    </div>
    @endif

    {{-- ===================== FOLLOW-UPS (Visits · Activity) ===================== --}}
    @if(!empty($workspaceTabs['followups']))
    @php $followSection = in_array(($activeSection ?? ''), ['visits', 'activity'], true) ? $activeSection : 'visits'; @endphp
    <div class="cw-pane {{ $activeTab === 'followups' ? 'active' : '' }}" data-pane="followups">
        <div class="cw-subnav" role="tablist" aria-label="Follow-up sections">
            <button type="button" class="cw-subnav-btn {{ $followSection === 'visits' ? 'active' : '' }}" data-cw-section="visits" data-cw-parent="followups">
                <i class="bi bi-geo-alt"></i> Visits &amp; tasks
            </button>
            <button type="button" class="cw-subnav-btn {{ $followSection === 'activity' ? 'active' : '' }}" data-cw-section="activity" data-cw-parent="followups">
                <i class="bi bi-clock-history"></i> Activity history
            </button>
        </div>
        <div class="cw-section {{ $followSection === 'visits' ? 'is-active' : '' }}" data-section="visits">
            @include('goal.cases.partials.tab_visits')
        </div>
        <div class="cw-section {{ $followSection === 'activity' ? 'is-active' : '' }}" data-section="activity">
            @include('goal.cases.partials.tab_activity')
        </div>
    </div>
    @endif

    @include('goal.cases.partials.modals')

    @if(!empty($canAdvanceStatus) && $next !== [])
    <div class="modal fade" id="cwAdvanceStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="{{ route('goal.cases.transition', $case) }}" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Advance Status</h5>
                    <button type="button" class="modal-close" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Next status</label>
                    <select name="to_status" class="form-select mb-2" id="cwToStatus" required>
                        <option value="">Select…</option>
                        @foreach($next as $st)
                            <option value="{{ $st }}">{{ $st }}</option>
                        @endforeach
                    </select>
                    <div id="cwQueryFields" class="d-none mb-2">
                        <textarea name="bank_query" id="cwQueryText" class="form-control mb-2" rows="2" placeholder="Query details"></textarea>
                        <input type="date" name="bank_query_due" id="cwQueryDue" class="form-control">
                    </div>
                    <div id="cwSancFields" class="d-none mb-2">
                        <input type="number" step="0.01" name="sanction_amount" id="cwSancAmt" class="form-control mb-2" placeholder="Sanction amount">
                        <input type="date" name="sanction_date" id="cwSancDate" class="form-control">
                    </div>
                    <div id="cwRejectFields" class="d-none mb-2">
                        <input type="text" name="rejection_reason" id="cwRejectReason" class="form-control" placeholder="Rejection reason">
                    </div>
                    <div class="cw-req-lender d-none mb-2">
                        <input type="text" name="lender_name" id="cwLender" class="form-control" placeholder="Lender name" value="{{ $case->lender_name }}">
                    </div>
                    <div class="hint mb-0">Validated on the server. Prefer lender / query / sanction / disbursement actions for evidence-backed steps.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-primary-cw">Apply Transition</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @if(!empty($canCloseCase))
    <div class="modal fade" id="cwCloseLostModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('goal.cases.transition', $case) }}" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
                @csrf
                <input type="hidden" name="to_status" value="Closed">
                <div class="modal-header">
                    <span class="cw-close-modal-icon" aria-hidden="true"><i class="bi bi-slash-circle"></i></span>
                    <h5 class="modal-title">Close / Lost Case</h5>
                    <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="modal-body">
                    <div class="cw-close-warn">
                        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                        <div>
                            This will close case <strong>{{ $case->case_no }}</strong> at its current stage
                            <strong>({{ $displayCaseStatus ?? $case->status }})</strong>.
                            The case moves to the Closed / Lost list and the workspace locks.
                            This cannot be undone from here.
                        </div>
                    </div>
                    <label class="form-label" for="cwCloseLostReason">Closure reason <span class="text-danger">*</span></label>
                    <textarea name="rejection_reason" id="cwCloseLostReason" class="form-control" rows="4" required maxlength="500" placeholder="Why is this case closed / lost?"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-close-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-close-confirm">
                        <i class="bi bi-slash-circle"></i> Confirm Close / Lost
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var page = document.getElementById('cwPage');
    if (!page) return;
    function centerActiveTab(tabBtn) {
        var tabs = page.querySelector('.cw-tabs');
        if (!tabs || !tabBtn) return;
        // Keep selected tab in the middle of the scrollable tab strip (mobile/tablet).
        var tabsRect = tabs.getBoundingClientRect();
        var tabRect = tabBtn.getBoundingClientRect();
        var nextLeft = tabs.scrollLeft + (tabRect.left - tabsRect.left) - (tabsRect.width / 2) + (tabRect.width / 2);
        var maxLeft = Math.max(0, tabs.scrollWidth - tabs.clientWidth);
        nextLeft = Math.max(0, Math.min(nextLeft, maxLeft));
        if (typeof tabs.scrollTo === 'function') {
            tabs.scrollTo({ left: nextLeft, behavior: 'smooth' });
        } else {
            tabs.scrollLeft = nextLeft;
        }
    }

    var tabAliases = {
        lenders: { tab: 'banking', section: 'lenders' },
        queries: { tab: 'banking', section: 'queries' },
        sanction: { tab: 'banking', section: 'sanction' },
        disbursement: { tab: 'banking', section: 'disbursement' },
        visits: { tab: 'followups', section: 'visits' },
        activity: { tab: 'followups', section: 'activity' }
    };

    function resolveTab(key, section) {
        if (tabAliases[key]) {
            return { tab: tabAliases[key].tab, section: tabAliases[key].section };
        }
        if (key === 'banking') {
            return { tab: 'banking', section: section || 'lenders' };
        }
        if (key === 'followups') {
            return { tab: 'followups', section: section || 'visits' };
        }
        return { tab: key, section: section || '' };
    }

    function activateSection(pane, section) {
        if (!pane || !section) return;
        // Banking has no subnav — keep all sections visible and scroll to the target.
        if (pane.getAttribute('data-pane') === 'banking') {
            pane.querySelectorAll('.cw-section').forEach(function (sec) {
                sec.classList.add('is-active');
            });
            var bankTarget = pane.querySelector('.cw-section[data-section="' + section + '"]');
            if (bankTarget && typeof bankTarget.scrollIntoView === 'function') {
                setTimeout(function () {
                    bankTarget.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 40);
            }
            return;
        }
        pane.querySelectorAll('.cw-subnav-btn').forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-cw-section') === section);
        });
        pane.querySelectorAll('.cw-section').forEach(function (sec) {
            sec.classList.toggle('is-active', sec.getAttribute('data-section') === section);
        });
    }

    function activateTab(key, section) {
        var resolved = resolveTab(key, section || '');
        var tab = resolved.tab;
        var sec = resolved.section;
        var activeBtn = null;

        // If role-hidden tab is requested, fall back to overview.
        if (!page.querySelector('.cw-tab[data-cw-tab="' + tab + '"]')) {
            tab = 'overview';
            sec = '';
        }

        page.querySelectorAll('.cw-tab').forEach(function (btn) {
            var on = btn.getAttribute('data-cw-tab') === tab;
            btn.classList.toggle('active', on);
            btn.setAttribute('aria-selected', on ? 'true' : 'false');
            if (on) activeBtn = btn;
        });
        page.querySelectorAll('.cw-pane').forEach(function (pane) {
            var on = pane.getAttribute('data-pane') === tab;
            pane.classList.toggle('active', on);
            if (on && sec) activateSection(pane, sec);
        });
        page.querySelectorAll('input[name="cw_tab"]').forEach(function (inp) {
            if (inp.getAttribute('data-cw-fixed-tab') === '1') return;
            inp.value = tab;
        });
        page.setAttribute('data-active-tab', tab);
        page.setAttribute('data-active-section', sec || '');
        try {
            var qs = '?tab=' + encodeURIComponent(tab);
            if (sec) qs += '&section=' + encodeURIComponent(sec);
            history.replaceState(null, '', qs);
        } catch (e) {}
        requestAnimationFrame(function () { centerActiveTab(activeBtn); });
    }

    page.querySelectorAll('.cw-tab').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var key = btn.getAttribute('data-cw-tab');
            var defaultSection = key === 'banking' ? 'lenders' : (key === 'followups' ? 'visits' : '');
            activateTab(key, defaultSection);
        });
    });
    page.querySelectorAll('.cw-subnav-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateTab(btn.getAttribute('data-cw-parent'), btn.getAttribute('data-cw-section'));
        });
    });
    page.querySelectorAll('[data-cw-tab-jump]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            activateTab(el.getAttribute('data-cw-tab-jump'));
            var f = el.getAttribute('data-cw-filter');
            var sel = document.getElementById('cwActivityFilter');
            if (f && sel) { sel.value = f; sel.dispatchEvent(new Event('change')); }
        });
    });

    var wsForm = document.getElementById('cwWorkspaceForm');
    if (wsForm) {
        wsForm.addEventListener('submit', function () {
            var nameEl = wsForm.querySelector('[name="customer_details[applicant][name]"]');
            var mobEl = wsForm.querySelector('[name="customer_details[applicant][mobile]"]');
            var hiddenName = document.getElementById('cw_customer_name');
            var hiddenMob = document.getElementById('cw_mobile');
            if (nameEl && hiddenName && nameEl.value) hiddenName.value = nameEl.value;
            if (mobEl && hiddenMob && mobEl.value) hiddenMob.value = mobEl.value;
        });
    }

    (function initCwAjaxSave() {
        function errorKeyToName(key) {
            var parts = String(key || '').split('.');
            if (!parts.length) return '';
            return parts.map(function (part, i) {
                return i === 0 ? part : '[' + part + ']';
            }).join('');
        }

        function clearFieldErrors(form) {
            form.querySelectorAll('.cw-field-error').forEach(function (el) { el.remove(); });
            form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
            form.querySelectorAll('.invalid-feedback.cw-ajax-err').forEach(function (el) { el.remove(); });
        }

        function markInvalid(control) {
            if (!control) return;
            control.classList.add('is-invalid');
            var group = control.closest('.cw-input-group');
            if (group) group.classList.add('is-invalid');
            if (control.classList.contains('js-select2') || control.classList.contains('select2-hidden-accessible')) {
                var s2 = control.nextElementSibling;
                if (s2 && s2.classList.contains('select2-container')) {
                    var sel = s2.querySelector('.select2-selection');
                    if (sel) sel.classList.add('is-invalid');
                }
            }
        }

        function showFieldError(form, key, message) {
            var name = errorKeyToName(key);
            var control = name ? form.querySelector('[name="' + name + '"]') : null;
            if (!control) {
                if (typeof showFlashSwal === 'function') showFlashSwal('error', message);
                return null;
            }

            markInvalid(control);

            var host = control.closest('.cw-field-row')
                || control.closest('.cw-case-info-grid > div')
                || control.closest('.cw-emp-row > div')
                || control.closest('.mb-3')
                || control.closest('.col-md-6')
                || control.closest('.col-md-4')
                || control.closest('.col-md-12')
                || control.parentElement;
            var group = control.closest('.cw-input-group');
            if (group && host && (host === group || group.contains(host))) {
                host = group.parentElement || host;
            }
            if (host && host.classList && host.classList.contains('cw-input-group')) {
                host = host.parentElement || host;
            }
            if (!host) return control;

            var err = document.createElement('div');
            err.className = host.classList.contains('cw-field-row') || host.classList.contains('cw-emp-row')
                ? 'cw-field-error is-visible'
                : 'invalid-feedback d-block cw-ajax-err';
            err.setAttribute('data-error-for', name);
            err.textContent = message;
            if (group && group.parentElement === host) {
                group.insertAdjacentElement('afterend', err);
            } else {
                host.appendChild(err);
            }
            return control;
        }

        function applyErrors(form, errors) {
            clearFieldErrors(form);
            if (!errors || typeof errors !== 'object') return;
            var firstControl = null;
            Object.keys(errors).forEach(function (key) {
                var msgs = errors[key];
                var msg = Array.isArray(msgs) ? msgs[0] : msgs;
                if (!msg) return;
                var control = showFieldError(form, key, String(msg));
                if (!firstControl && control) firstControl = control;
            });
            if (firstControl && typeof firstControl.focus === 'function') {
                try { firstControl.focus({ preventScroll: false }); } catch (e) { firstControl.focus(); }
                firstControl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        function tabQuery(tab) {
            var section = '';
            if (tab === 'lenders' || tab === 'queries' || tab === 'sanction' || tab === 'disbursement') {
                section = tab;
                tab = 'banking';
            } else if (tab === 'visits' || tab === 'activity') {
                section = tab;
                tab = 'followups';
            }
            var qs = '?tab=' + encodeURIComponent(tab || 'overview');
            if (section) qs += '&section=' + encodeURIComponent(section);
            return qs;
        }

        function confirmIfNeeded(form, onYes) {
            var title = form.getAttribute('data-confirm-title');
            if (!title) {
                onYes();
                return;
            }
            var text = form.getAttribute('data-confirm-text') || '';
            var theme = (getComputedStyle(document.documentElement).getPropertyValue('--theme-primary') || '').trim() || '#009B80';
            if (window.Swal && typeof Swal.fire === 'function') {
                Swal.fire({
                    icon: 'question',
                    title: title,
                    text: text,
                    showCancelButton: true,
                    focusCancel: true,
                    confirmButtonColor: theme,
                    cancelButtonColor: '#94a3b8',
                    confirmButtonText: 'Yes',
                    cancelButtonText: 'Cancel'
                }).then(function (r) { if (r.isConfirmed) onYes(); });
                return;
            }
            if (window.confirm(title + (text ? '\n\n' + text : ''))) onYes();
        }

        function setProfileInput(form, party, key, value) {
            if (!form || value === undefined || value === null) return;
            var el = form.querySelector('[name="bm_reco[profile][' + party + '][' + key + ']"]');
            if (!el) return;
            var str = String(value);
            if (el.classList.contains('js-decimal') && window.DecimalInput && typeof DecimalInput.setValue === 'function') {
                DecimalInput.setValue(el, str, { forceDecimals: true });
            } else if (el._flatpickr) {
                try { el._flatpickr.setDate(str || null, true); } catch (e) { el.value = str; }
            } else {
                el.value = str;
            }
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function isBlankLive(v) {
            var s = String(v == null ? '' : v).trim();
            return s === '' || s === '—' || s === '-' || s === '–';
        }

        function setFormFieldValue(form, name, value) {
            if (!form || value === undefined || value === null) return;
            var el = form.querySelector('[name="' + name + '"]');
            if (!el) return;
            var str = String(value);
            if (el.tagName === 'SELECT') {
                el.value = str;
                if (window.jQuery && jQuery(el).data('select2')) {
                    jQuery(el).val(str).trigger('change');
                } else {
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
                return;
            }
            if (el._flatpickr) {
                try { el._flatpickr.setDate(str || null, true); } catch (e) { el.value = str; }
            } else {
                el.value = str;
            }
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function applyLiveDisplays(live) {
            if (!live || !page) return;
            page.querySelectorAll('[data-cw-live]').forEach(function (el) {
                var key = el.getAttribute('data-cw-live');
                if (!key || !(key in live)) return;
                var val = live[key];
                var text = isBlankLive(val) ? '—' : String(val);
                if (el.getAttribute('data-cw-live-tel') === '1') {
                    var digits = String(live.mobile_digits || '').replace(/\D+/g, '');
                    if (digits) {
                        el.setAttribute('href', 'tel:+91' + digits);
                        el.style.display = '';
                        var span = el.querySelector('span[data-cw-live="mobile_display"]');
                        if (span) span.textContent = text;
                        else if (!el.querySelector('i')) el.textContent = text;
                        else {
                            var label = el.childNodes[el.childNodes.length - 1];
                            if (label && label.nodeType === 3) label.textContent = text;
                            else el.innerHTML = '<i class="bi bi-telephone"></i>' + text;
                        }
                    } else {
                        el.style.display = 'none';
                    }
                    return;
                }
                if (el.getAttribute('data-cw-live-mailto') === '1') {
                    if (isBlankLive(val) || text === '—') {
                        el.removeAttribute('href');
                    } else {
                        el.setAttribute('href', 'mailto:' + text);
                        el.textContent = text;
                    }
                    return;
                }
                if (el.getAttribute('data-cw-live-hide-empty') === '1') {
                    if (isBlankLive(val) || text === '—') {
                        el.style.display = 'none';
                        el.textContent = '';
                    } else {
                        el.style.display = '';
                        el.textContent = text;
                    }
                    return;
                }
                if (el.getAttribute('data-cw-live-hide-blank') === '1' && isBlankLive(val)) {
                    el.style.display = 'none';
                    return;
                }
                if (el.getAttribute('data-cw-live-hide-blank') === '1') el.style.display = '';
                el.textContent = text;
            });

            page.querySelectorAll('[data-cw-live-row]').forEach(function (row) {
                var key = row.getAttribute('data-cw-live-row');
                if (!key || !(key in live)) return;
                row.classList.toggle('is-empty', isBlankLive(live[key]));
            });

            // Rebuild simple linked / pill cells when empty ↔ filled flips
            page.querySelectorAll('[data-cw-live-html="mobile_link"]').forEach(function (box) {
                var digits = String(live.mobile_digits || '').replace(/\D+/g, '');
                var disp = live.mobile_display;
                if (digits && !isBlankLive(disp)) {
                    box.innerHTML = '<i class="bi bi-telephone"></i><a href="tel:+91' + digits + '" data-cw-live="mobile_display" data-cw-live-tel="1">' + String(disp) + '</a>';
                } else {
                    box.textContent = '—';
                }
            });
            page.querySelectorAll('[data-cw-live-html="email_link"]').forEach(function (box) {
                var email = live.email;
                if (!isBlankLive(email) && email !== '—') {
                    box.innerHTML = '<i class="bi bi-envelope"></i><a href="mailto:' + String(email) + '" data-cw-live="email" data-cw-live-mailto="1">' + String(email) + '</a>';
                } else {
                    box.textContent = '—';
                }
            });
            page.querySelectorAll('[data-cw-live-html="product_pill"]').forEach(function (box) {
                var product = live.product;
                if (!isBlankLive(product) && product !== '—') {
                    box.innerHTML = '<span class="pill-soft product" data-cw-live="product">' + String(product) + '</span>';
                } else {
                    box.textContent = '—';
                }
            });
            page.querySelectorAll('[data-cw-live-pref-contact]').forEach(function (box) {
                var pref = live.preferred_contact_time;
                if (!isBlankLive(pref) && pref !== '—') {
                    box.innerHTML = '<i class="bi bi-clock"></i><span data-cw-live="preferred_contact_time">' + String(pref) + '</span>';
                } else {
                    box.textContent = '—';
                }
            });
        }

        function applyCustomerFormFromSave(payload) {
            var form = document.getElementById('cwWorkspaceForm');
            if (!form || !payload) return;
            var cd = payload.customer_details || {};
            var app = cd.applicant || {};
            var co = cd.co_applicant || {};
            var emp = cd.employment || {};
            var pairs = [
                ['customer_details[applicant][name]', app.name || payload.customer_name],
                ['customer_details[applicant][mobile]', app.mobile || payload.mobile],
                ['customer_details[applicant][email]', app.email],
                ['customer_details[applicant][official_email]', app.official_email],
                ['customer_details[applicant][father_name]', app.father_name],
                ['customer_details[applicant][mother_name]', app.mother_name],
                ['customer_details[applicant][dob]', app.dob],
                ['customer_details[applicant][age]', app.age],
                ['customer_details[applicant][pan]', app.pan],
                ['customer_details[applicant][marital_status]', app.marital_status],
                ['customer_details[applicant][marriage_date]', app.marriage_date],
                ['customer_details[co_applicant][name]', co.name],
                ['customer_details[co_applicant][mobile]', co.mobile],
                ['customer_details[co_applicant][email]', co.email],
                ['customer_details[co_applicant][official_email]', co.official_email],
                ['customer_details[co_applicant][father_name]', co.father_name],
                ['customer_details[co_applicant][mother_name]', co.mother_name],
                ['customer_details[co_applicant][dob]', co.dob],
                ['customer_details[co_applicant][age]', co.age],
                ['customer_details[co_applicant][pan]', co.pan],
                ['customer_details[co_applicant][marital_status]', co.marital_status],
                ['customer_details[co_applicant][marriage_date]', co.marriage_date],
                ['customer_details[co_applicant][relationship]', co.relationship],
                ['customer_details[employment][type_applicant]', emp.type_applicant],
                ['customer_details[employment][type_co]', emp.type_co],
                ['customer_details[employment][designation_applicant]', emp.designation_applicant],
                ['customer_details[employment][designation_co]', emp.designation_co],
                ['customer_details[employment][income_applicant]', emp.income_applicant],
                ['customer_details[employment][income_co]', emp.income_co],
                ['customer_details[employment][employer_applicant]', emp.employer_applicant],
                ['customer_details[employment][employer_co]', emp.employer_co]
            ];
            pairs.forEach(function (pair) {
                if (pair[1] !== undefined && pair[1] !== null && String(pair[1]).trim() !== '') {
                    setFormFieldValue(form, pair[0], pair[1]);
                }
            });
        }

        function applyBorrowerProfileFromSave(payload) {
            var recoForm = document.getElementById('cwRecommendationForm');
            if (!payload) return;
            if (recoForm) {
                var profile = payload.borrower_profile || {};
                ['applicant', 'co_applicant'].forEach(function (party) {
                    var row = profile[party] || {};
                    ['name', 'age', 'dob', 'pan', 'relationship', 'profession', 'gross_income', 'net_income'].forEach(function (key) {
                        if (row[key] !== undefined && row[key] !== null && String(row[key]).trim() !== '') {
                            setProfileInput(recoForm, party, key, row[key]);
                        }
                    });
                });
                var cd = payload.customer_details || {};
                var map = {
                    applicant: {
                        name: (cd.applicant && cd.applicant.name) || payload.customer_name,
                        age: cd.applicant && cd.applicant.age,
                        dob: cd.applicant && cd.applicant.dob,
                        pan: cd.applicant && cd.applicant.pan,
                        relationship: (cd.applicant && cd.applicant.relationship) || 'Self',
                        profession: cd.employment && (cd.employment.designation_applicant || cd.employment.type_applicant),
                        net_income: cd.employment && cd.employment.income_applicant,
                        gross_income: cd.employment && (cd.employment.gross_income_applicant || cd.employment.income_applicant)
                    },
                    co_applicant: {
                        name: cd.co_applicant && cd.co_applicant.name,
                        age: cd.co_applicant && cd.co_applicant.age,
                        dob: cd.co_applicant && cd.co_applicant.dob,
                        pan: cd.co_applicant && cd.co_applicant.pan,
                        relationship: cd.co_applicant && cd.co_applicant.relationship,
                        profession: cd.employment && (cd.employment.designation_co || cd.employment.type_co),
                        net_income: cd.employment && cd.employment.income_co,
                        gross_income: cd.employment && (cd.employment.gross_income_co || cd.employment.income_co)
                    }
                };
                Object.keys(map).forEach(function (party) {
                    Object.keys(map[party]).forEach(function (key) {
                        var next = map[party][key];
                        if (next !== undefined && next !== null && String(next).trim() !== '') {
                            setProfileInput(recoForm, party, key, next);
                        }
                    });
                });
                var hiddenName = recoForm.querySelector('input[name="customer_name"]');
                var hiddenMob = recoForm.querySelector('input[name="mobile"]');
                if (hiddenName && payload.customer_name) hiddenName.value = payload.customer_name;
                if (hiddenMob && payload.mobile) hiddenMob.value = payload.mobile;
                var banner = recoForm.querySelector('.cw-reco-banner-sub strong');
                if (banner && payload.customer_name) banner.textContent = String(payload.customer_name).toUpperCase();
                applyRecommendationFromCustomerSave(payload, recoForm);
            }
            applyCustomerFormFromSave(payload);
            applyLiveDisplays(payload.live || {
                customer_name: payload.customer_name,
                mobile: payload.mobile,
                mobile_display: payload.mobile,
                email: (payload.customer_details && payload.customer_details.applicant && payload.customer_details.applicant.email) || '—',
                employment_type: (payload.customer_details && payload.customer_details.employment && payload.customer_details.employment.type_applicant) || '—',
                monthly_income_display: (payload.live && payload.live.monthly_income_display) || '—'
            });
            if (typeof bindAllDobAge === 'function') bindAllDobAge();
        }

        function applyRecommendationFromCustomerSave(payload, recoForm) {
            if (!payload || !recoForm) return;
            var live = payload.live || {};
            var required = document.getElementById('cwBmRequiredAmount');
            var amount = live.loan_amount;
            if (required && amount !== undefined && amount !== null && String(amount).trim() !== '' && Number(amount) > 0) {
                var baseline = required.getAttribute('data-from-amount');
                if (baseline === null) baseline = required.value || '';
                var current = parseMoneyInput(required.value);
                var baseAmount = parseMoneyInput(baseline);
                var followsCustomer = current === null || current <= 0 || (baseAmount !== null && Math.abs(current - baseAmount) < 0.009);
                if (followsCustomer) {
                    if (window.DecimalInput && typeof DecimalInput.setValue === 'function') {
                        DecimalInput.setValue(required, amount, { forceDecimals: true });
                    } else {
                        required.value = String(amount);
                    }
                    required.setAttribute('data-from-amount', required.value);
                    required.dispatchEvent(new Event('input', { bubbles: true }));
                    required.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            var requirement = document.getElementById('cwBmRequirement');
            var product = live.product && live.product !== '—' ? String(live.product) : '';
            if (requirement && product) {
                var productBaseline = requirement.getAttribute('data-from-product');
                if (productBaseline === null) productBaseline = requirement.value || '';
                if (!requirement.value || requirement.value === productBaseline) {
                    setFormFieldValue(recoForm, 'bm_reco[requirement]', product);
                    requirement.setAttribute('data-from-product', product);
                }
            }
        }

        function parseMoneyInput(v) {
            var n = parseFloat(String(v == null ? '' : v).replace(/[^\d.\-]/g, ''));
            return isFinite(n) ? n : null;
        }

        function validateRecommendedAmount(form) {
            var reqEl = document.getElementById('cwBmRequiredAmount');
            var recEl = document.getElementById('cwBmRecommendedAmount');
            if (!reqEl || !recEl) return true;
            // Only gate recommendation-related forms.
            var recoForms = {
                cwRecommendationForm: 1,
                cwBmRecoSubmitForm: 1,
                cwBmRecoApproveForm: 1
            };
            if (!form || !recoForms[form.id]) return true;
            var requiredAmt = parseMoneyInput(reqEl.value);
            var recommendedAmt = parseMoneyInput(recEl.value);
            if (requiredAmt === null || recommendedAmt === null) return true;
            if (recommendedAmt <= requiredAmt + 0.009) return true;

            var msg = 'Recommended amount must be less than or equal to required amount.';
            applyErrors(form, { 'bm_reco.recommended_amount': msg });
            if (window.Swal && typeof Swal.fire === 'function') {
                var theme = (getComputedStyle(document.documentElement).getPropertyValue('--theme-primary') || '').trim() || '#009B80';
                Swal.fire({
                    icon: 'warning',
                    title: 'Invalid recommended amount',
                    text: msg,
                    confirmButtonColor: theme,
                    confirmButtonText: 'OK'
                }).then(function () {
                    try { recEl.focus(); } catch (e) {}
                });
            }
            return false;
        }

        function validateCustomerCaseInfo(form) {
            if (!form || form.id !== 'cwWorkspaceForm') return true;
            var errors = {};
            var product = form.querySelector('[name="product"]');
            var amount = form.querySelector('[name="loan_amount"]');
            var consent = form.querySelector('[name="consent_recorded"]');
            if (product && String(product.value || '').trim() === '') {
                errors.product = 'Product is required.';
            }
            var rawAmount = amount ? String(amount.value || '').replace(/[^\d.]/g, '') : '';
            var amountValue = rawAmount === '' ? NaN : Number(rawAmount);
            if (!amount || !isFinite(amountValue) || amountValue <= 0) {
                errors.loan_amount = 'Requested amount is required.';
            }
            if (consent && !consent.checked) {
                errors.consent_recorded = 'Consent recorded is required.';
            }
            if (Object.keys(errors).length) {
                applyErrors(form, errors);
                return false;
            }
            return true;
        }

        function submitAjaxForm(form) {
            if (form.id === 'cwWorkspaceForm') {
                var nameEl = form.querySelector('[name="customer_details[applicant][name]"]');
                var mobEl = form.querySelector('[name="customer_details[applicant][mobile]"]');
                var hiddenName = document.getElementById('cw_customer_name');
                var hiddenMob = document.getElementById('cw_mobile');
                if (nameEl && hiddenName && nameEl.value) hiddenName.value = nameEl.value;
                if (mobEl && hiddenMob && mobEl.value) hiddenMob.value = mobEl.value;
            }

            if (!validateCustomerCaseInfo(form)) {
                return;
            }

            if (!validateRecommendedAmount(form)) {
                return;
            }

            clearFieldErrors(form);
            if (window.GoalPageLoader) GoalPageLoader.show();

            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
            }

            var token = document.querySelector('meta[name="csrf-token"]');
            // Prefer getAttribute: a control named "action" shadows HTMLFormElement.action
            // (became "[object HTMLInputElement]" on BM reco approve/reject).
            var formAction = form.getAttribute('action') || form.getAttribute('data-action') || '';
            fetch(formAction, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token ? token.getAttribute('content') : ''
                },
                credentials: 'same-origin'
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (payload) {
                    return { ok: res.ok, status: res.status, payload: payload || {} };
                });
            }).then(function (result) {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.removeAttribute('aria-busy');
                }

                if (result.ok && result.payload.success) {
                    if (typeof showFlashSwal === 'function') {
                        showFlashSwal('success', result.payload.message || 'Saved.');
                    }
                    var modalEl = form.closest('.modal');
                    if (modalEl && window.bootstrap && bootstrap.Modal) {
                        var inst = bootstrap.Modal.getInstance(modalEl);
                        if (inst) inst.hide();
                    }
                    if (result.payload.redirect) {
                        window.location.href = result.payload.redirect;
                        return;
                    }
                    var shouldReload = result.payload.reload === true || form.getAttribute('data-ajax-reload') === '1';
                    if (shouldReload) {
                        var tab = result.payload.cw_tab || page.getAttribute('data-active-tab') || 'overview';
                        window.location.href = window.location.pathname + tabQuery(tab);
                        return;
                    }
                    // Refresh Overview / Recommendation / Customer displays without full page reload.
                    if (form.id === 'cwWorkspaceForm' || form.id === 'cwRecommendationForm' || form.classList.contains('js-cw-ajax-save')) {
                        if (result.payload.live || result.payload.borrower_profile || result.payload.customer_details) {
                            applyBorrowerProfileFromSave(result.payload);
                        }
                    }
                    if (window.GoalPageLoader) GoalPageLoader.hide();
                    return;
                }

                if (window.GoalPageLoader) GoalPageLoader.hide();

                if (result.status === 422 || result.status === 423) {
                    applyErrors(form, result.payload.errors || {});
                    var errMsg = result.payload.message || 'Please fix the highlighted fields.';
                    var goCustomer = result.payload.cw_tab === 'customer'
                        && (form.id === 'cwBmRecoSubmitForm' || form.id === 'cwBmRecoApproveForm' || form.id === 'cwRecommendationForm');
                    if (typeof showFlashSwal === 'function') {
                        var theme = (getComputedStyle(document.documentElement).getPropertyValue('--theme-primary') || '').trim() || '#009B80';
                        if (goCustomer && window.Swal && typeof Swal.fire === 'function') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Customer details incomplete',
                                text: errMsg,
                                confirmButtonColor: theme,
                                confirmButtonText: 'Go to Customer tab'
                            }).then(function () {
                                window.location.href = window.location.pathname + tabQuery('customer');
                            });
                        } else {
                            showFlashSwal('error', errMsg);
                        }
                    } else if (goCustomer) {
                        window.alert(errMsg);
                        window.location.href = window.location.pathname + tabQuery('customer');
                    }
                    return;
                }

                if (typeof showFlashSwal === 'function') {
                    showFlashSwal('error', (result.payload && result.payload.message) || 'Could not save. Please try again.');
                }
            }).catch(function () {
                if (window.GoalPageLoader) GoalPageLoader.hide();
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.removeAttribute('aria-busy');
                }
                if (typeof showFlashSwal === 'function') {
                    showFlashSwal('error', 'Could not save. Please try again.');
                }
            });
        }

        window.__cwApplyWorkspaceSave = applyBorrowerProfileFromSave;

        window.CwAjaxSave = {
            submit: function (form, opts) {
                if (!form) return;
                form.setAttribute('data-no-loader', '1');
                if (opts && opts.skipConfirm) {
                    submitAjaxForm(form);
                    return;
                }
                confirmIfNeeded(form, function () { submitAjaxForm(form); });
            }
        };

        var initialErrors = @json(isset($errors) ? $errors->messages() : new \stdClass());
        document.querySelectorAll('form.js-cw-ajax-save').forEach(function (form) {
            if (initialErrors && Object.keys(initialErrors).length && (form.id === 'cwWorkspaceForm' || form.id === 'cwRecommendationForm' || form.id === 'cwBranchMisForm')) {
                applyErrors(form, initialErrors);
            }

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                confirmIfNeeded(form, function () { submitAjaxForm(form); });
            });
        });
    })();

    var consentBox = document.getElementById('cwConsentRecorded');
    if (consentBox) {
        var syncConsentCheck = function () {
            var wrap = consentBox.closest('.cw-consent-check');
            var label = wrap ? wrap.querySelector('span') : null;
            if (label) label.textContent = consentBox.checked ? 'Consent recorded' : 'Not recorded';
            if (wrap) {
                wrap.classList.toggle('cw-consent-ok', consentBox.checked);
                wrap.classList.toggle('cw-consent-warn', !consentBox.checked);
            }
        };
        consentBox.addEventListener('change', syncConsentCheck);
        syncConsentCheck();
    }

    var custLayout = document.getElementById('cwCustomerLayout');
    if (custLayout) {
        function syncEmpPartyRequired(party) {
            var mobileOnly = window.matchMedia('(max-width: 1023.98px)').matches;
            custLayout.querySelectorAll('.cw-emp-grid [data-party-field]').forEach(function (field) {
                var match = field.getAttribute('data-party-field') === party;
                field.querySelectorAll('input, select, textarea').forEach(function (el) {
                    if (!Object.prototype.hasOwnProperty.call(el.dataset, 'origRequired')) {
                        el.dataset.origRequired = (el.required || el.hasAttribute('required')) ? '1' : '0';
                    }
                    el.required = (!mobileOnly || match) && el.dataset.origRequired === '1';
                });
            });
        }
        function setCustomerParty(party) {
            custLayout.setAttribute('data-party', party);
            custLayout.querySelectorAll('.cust-party-btn').forEach(function (btn) {
                btn.classList.toggle('active', btn.getAttribute('data-party') === party);
            });
            custLayout.querySelectorAll('.cust-party-panel').forEach(function (panel) {
                panel.classList.toggle('is-active', panel.getAttribute('data-party-panel') === party);
            });
            custLayout.querySelectorAll('.cust-party-field').forEach(function (field) {
                var match = field.getAttribute('data-party-field') === party;
                field.classList.toggle('d-none', !match);
            });
            syncEmpPartyRequired(party);
            if (window.IsarvaSelect2 && typeof window.IsarvaSelect2.init === 'function') {
                window.IsarvaSelect2.init(custLayout);
            }
        }
        custLayout.querySelectorAll('.cust-party-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setCustomerParty(btn.getAttribute('data-party'));
            });
        });
        setCustomerParty(custLayout.getAttribute('data-party') || 'applicant');
        window.addEventListener('resize', function () {
            syncEmpPartyRequired(custLayout.getAttribute('data-party') || 'applicant');
        });
        if (window.IsarvaSelect2 && typeof window.IsarvaSelect2.init === 'function') {
            window.IsarvaSelect2.init(custLayout);
        }

        function syncMarriageDateRow(selectEl) {
            if (!selectEl) return;
            var targetId = selectEl.getAttribute('data-marriage-target');
            var row = targetId ? document.getElementById(targetId) : null;
            if (!row) return;
            var married = String(selectEl.value || '') === 'Married';
            row.style.display = married ? '' : 'none';
            var input = row.querySelector('input[name*="[marriage_date]"]');
            if (!married && input) {
                if (input._flatpickr) input._flatpickr.clear();
                else input.value = '';
            } else if (married && input && window.IsarvaDatepicker && typeof window.IsarvaDatepicker.initOne === 'function') {
                window.IsarvaDatepicker.initOne(input);
            }
        }

        custLayout.querySelectorAll('.js-marital-status').forEach(function (el) {
            syncMarriageDateRow(el);
            el.addEventListener('change', function () { syncMarriageDateRow(el); });
            if (window.jQuery) {
                window.jQuery(el).on('change select2:select select2:clear', function () {
                    syncMarriageDateRow(el);
                });
            }
        });
    }

    page.querySelectorAll('.js-mobile').forEach(function (el) {
        el.addEventListener('input', function () {
            el.value = String(el.value || '').replace(/\D+/g, '').slice(0, 10);
        });
    });

    page.querySelectorAll('.js-pan-input').forEach(function (el) {
        el.addEventListener('input', function () {
            el.value = String(el.value || '').toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10);
        });
    });

    function parseDobToAge(raw, minAge) {
        var s = String(raw || '').trim();
        if (!s && !(raw && typeof raw.getFullYear === 'function')) return '';
        var d = null;
        var m1 = s.match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/); // dd-mm-yyyy
        var m2 = s.match(/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/); // yyyy-mm-dd
        if (raw && typeof raw.getFullYear === 'function') d = new Date(raw.getTime());
        else if (m1) d = new Date(parseInt(m1[3], 10), parseInt(m1[2], 10) - 1, parseInt(m1[1], 10));
        else if (m2) d = new Date(parseInt(m2[1], 10), parseInt(m2[2], 10) - 1, parseInt(m2[3], 10));
        if (!d || isNaN(d.getTime())) return '';
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        d.setHours(0, 0, 0, 0);
        if (d > today) return '';
        var age = today.getFullYear() - d.getFullYear();
        var md = today.getMonth() - d.getMonth();
        if (md < 0 || (md === 0 && today.getDate() < d.getDate())) age--;
        var need = parseInt(minAge, 10);
        if (!isNaN(need) && need > 0 && age < need) return '';
        return age >= 0 && age < 130 ? String(age) : '';
    }

    function syncAgeFromDob(dobEl) {
        if (!dobEl) return;
        var party = dobEl.getAttribute('data-party') || '';
        if (!party) return;
        var ageEl = page.querySelector('.js-age-from-dob[data-party="' + party + '"]');
        if (!ageEl) return;
        ageEl.readOnly = true;
        var raw = dobEl.value;
        if (dobEl._flatpickr && dobEl._flatpickr.selectedDates && dobEl._flatpickr.selectedDates[0]) {
            raw = dobEl._flatpickr.selectedDates[0];
        }
        var minAge = dobEl.getAttribute('data-min-age') || '18';
        var age = parseDobToAge(raw, minAge);
        ageEl.value = age;
        ageEl.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function hookDobAge(el) {
        if (!el) return;

        function run() { syncAgeFromDob(el); }

        if (el.dataset.ageBound !== '1') {
            el.dataset.ageBound = '1';
            el.addEventListener('change', run);
            el.addEventListener('input', run);
            el.addEventListener('blur', run);
        }

        function attachFlatpickrHook() {
            var fp = el._flatpickr;
            if (!fp) return false;
            if (fp.__ageHooked) return true;
            fp.__ageHooked = true;
            fp.config.onChange.push(function () { run(); });
            if (fp.altInput) {
                fp.altInput.addEventListener('change', run);
                fp.altInput.addEventListener('blur', run);
            }
            return true;
        }

        if (!attachFlatpickrHook() && el.dataset.agePoll !== '1') {
            el.dataset.agePoll = '1';
            var tries = 0;
            var timer = setInterval(function () {
                tries += 1;
                if (attachFlatpickrHook() || tries > 40) {
                    clearInterval(timer);
                    run();
                }
            }, 50);
        } else {
            run();
        }
    }

    function bindAllDobAge() {
        page.querySelectorAll('.js-dob-input[data-party]').forEach(hookDobAge);
    }

    bindAllDobAge();
    document.addEventListener('DOMContentLoaded', bindAllDobAge);
    // Flatpickr global init also runs on DOMContentLoaded — re-bind shortly after
    setTimeout(bindAllDobAge, 0);
    setTimeout(bindAllDobAge, 200);

    (function initBankerPicker() {
        var input = document.getElementById('cwBmBankerName');
        var menu = document.getElementById('cwBmBankerMenu');
        var pick = document.getElementById('cwBmBankerPick');
        if (!input || !menu || !pick) return;
        var urlTpl = input.getAttribute('data-bankers-url') || '';
        var contactEl = document.getElementById('cwBmBankerContact');
        var mailEl = document.getElementById('cwBmBankerMail');
        var cache = {};
        var list = [];
        var active = -1;

        function bankKey() {
            var id = String((document.getElementById('cwBmBankId') || {}).value || '').trim();
            if (/^\d+$/.test(id)) return id;
            return String((document.getElementById('cwBmBankName') || {}).value || '').trim();
        }
        function editable() { return !input.readOnly && !input.disabled; }
        function esc(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }
        function hide() { menu.hidden = true; active = -1; }
        function setVal(el, v) {
            if (!el) return;
            el.value = v;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
        function choose(b) {
            setVal(input, b.name);
            setVal(contactEl, b.contact || '');
            setVal(mailEl, b.email || '');
            hide();
        }
        function render() {
            var term = String(input.value || '').trim().toLowerCase();
            var key = bankKey();
            if (!key) {
                menu.innerHTML = '<div class="cw-banker-empty">Select a Suggested Bank to see its bankers.</div>';
                menu.hidden = false;
                return;
            }
            var all = cache[key];
            if (!all) {
                menu.innerHTML = '<div class="cw-banker-empty">Loading bankers…</div>';
                menu.hidden = false;
                return;
            }
            list = all.filter(function (b) {
                if (!term) return true;
                return (b.name + ' ' + b.contact + ' ' + b.email).toLowerCase().indexOf(term) !== -1;
            });
            if (!list.length) {
                menu.innerHTML = '<div class="cw-banker-empty">' + (all.length
                    ? 'No saved banker matches. A new banker is saved when you save the recommendation.'
                    : 'No bankers saved for this bank yet. Type the details; they are saved with the recommendation.') + '</div>';
                menu.hidden = false;
                return;
            }
            menu.innerHTML = list.map(function (b, i) {
                var meta = [b.contact, b.email].filter(Boolean).join(' · ');
                return '<button type="button" class="cw-banker-opt' + (i === active ? ' is-active' : '') + '" data-i="' + i + '">'
                    + '<span class="cw-banker-opt-name">' + esc(b.name) + '</span>'
                    + (meta ? '<span class="cw-banker-opt-meta">' + esc(meta) + '</span>' : '')
                    + '</button>';
            }).join('');
            menu.hidden = false;
        }
        function load(force) {
            var key = bankKey();
            if (!key || !urlTpl) { render(); return; }
            if (cache[key] && !force) { render(); return; }
            render();
            var url = urlTpl.replace('__BANK__', encodeURIComponent(key));
            var code = String((document.getElementById('cwBmBankCode') || {}).value || '').trim();
            if (code) url += (url.indexOf('?') === -1 ? '?' : '&') + 'code=' + encodeURIComponent(code);
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : { results: [] }; })
                .then(function (j) { cache[key] = (j && j.results) || []; if (!menu.hidden) render(); })
                .catch(function () { cache[key] = []; if (!menu.hidden) render(); });
        }

        input.addEventListener('focus', function () { if (editable()) load(true); });
        input.addEventListener('input', function () { if (editable() && document.activeElement === input) { active = -1; render(); } });
        input.addEventListener('keydown', function (e) {
            if (menu.hidden || !list.length) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, list.length - 1); render(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); render(); }
            else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); choose(list[active]); }
            else if (e.key === 'Escape') { hide(); }
        });
        menu.addEventListener('mousedown', function (e) {
            var btn = e.target.closest('.cw-banker-opt');
            if (!btn) return;
            e.preventDefault();
            choose(list[+btn.getAttribute('data-i')]);
        });
        var caret = pick.querySelector('.cw-banker-caret');
        if (caret) caret.addEventListener('mousedown', function (e) {
            e.preventDefault();
            if (!editable()) return;
            if (menu.hidden) { input.focus(); load(false); } else { hide(); }
        });
        input.addEventListener('blur', function () { setTimeout(hide, 120); });
        document.addEventListener('click', function (e) { if (!pick.contains(e.target)) hide(); });
        // Bank changed: clear banker details so a banker of the new bank is picked.
        var lastBank = bankKey();
        function onBankChange() {
            // Run after the bank fields (id/name) have been updated by the bank picker.
            setTimeout(function () {
                var now = bankKey();
                if (now === lastBank) return;
                lastBank = now;
                hide();
                if (!editable()) return;
                setVal(input, '');
                setVal(contactEl, '');
                setVal(mailEl, '');
            }, 0);
        }
        if (window.jQuery) {
            jQuery(document).on('change select2:select select2:clear', '#cwBmSuggestedBank', onBankChange);
        }
    })();

    (function initBmSuggestedBank() {
        if (!window.jQuery || !jQuery.fn.select2) return;
        var $sel = jQuery('#cwBmSuggestedBank');
        if (!$sel.length) return;

        var searchUrl = $sel.data('bank-search-url') || '';
        var $id = jQuery('#cwBmBankId');
        var $name = jQuery('#cwBmBankName');
        var $nameDisplay = jQuery('#cwBmBankNameDisplay');
        var $code = jQuery('#cwBmBankCode');
        var $branch = jQuery('#cwBmBankBranch');

        function todayRecoDate() {
            var d = new Date();
            var dd = String(d.getDate()).padStart(2, '0');
            var mm = String(d.getMonth() + 1).padStart(2, '0');
            var yyyy = d.getFullYear();
            return dd + '-' + mm + '-' + yyyy;
        }

        function currentBankKey() {
            return String($id.val() || '').trim().toLowerCase()
                + '|' + String($name.val() || '').trim().toLowerCase()
                + '|' + String($code.val() || '').trim().toLowerCase();
        }

        function stampBankRecommendedBy(force) {
            var byEl = document.getElementById('cwBmRecoBy');
            var dateEl = document.getElementById('cwBmRecoDate');
            var prevKey = dateEl ? String(dateEl.getAttribute('data-prev-bank-key') || '') : '';
            var nextKey = currentBankKey();
            var hasBank = nextKey !== '' && nextKey !== '||';
            var bankChanged = hasBank && nextKey !== prevKey;
            var byEmpty = byEl && !String(byEl.value || '').trim();
            var dateEmpty = dateEl && !String(dateEl.value || '').trim();
            // Stamp on bank change, or when submitting/approving with bank but by/date still blank.
            if (!force && !bankChanged && !(hasBank && byEmpty)) return;
            if (!hasBank) return;

            // Never overwrite an existing Recommended by unless the bank changed.
            if (byEl && (bankChanged || byEmpty)) {
                var authName = String(byEl.getAttribute('data-auth-name') || '').trim();
                if (authName) {
                    byEl.value = authName;
                    byEl.setAttribute('data-by-locked', '1');
                }
            }
            if (dateEl && (bankChanged || dateEmpty)) {
                var next = todayRecoDate();
                dateEl.value = next;
                dateEl.setAttribute('data-prev-bank-key', nextKey);
                try {
                    if (dateEl._flatpickr) {
                        dateEl._flatpickr.setDate(next, true, 'd-m-Y');
                    } else {
                        dateEl.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                } catch (e) {
                    dateEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
            } else if (dateEl && hasBank) {
                dateEl.setAttribute('data-prev-bank-key', nextKey);
            }
        }

        function parseBankLabel(text) {
            var raw = String(text || '').trim();
            var m = raw.match(/^(.*)\s*\(([^)]+)\)\s*$/);
            if (m) {
                return { name: String(m[1] || '').trim(), code: String(m[2] || '').trim() };
            }
            return { name: raw, code: '' };
        }

        function applyBank(data, opts) {
            opts = opts || {};
            var rawText = (data && (data.text || data.name)) ? String(data.text || data.name) : '';
            var parsed = parseBankLabel(rawText);
            var name = (data && data.name) ? String(data.name) : parsed.name;
            var code = (data && data.code != null && String(data.code) !== '') ? String(data.code) : parsed.code;
            var branch = (data && data.branch != null) ? String(data.branch) : '';
            var id = (data && data.id != null && data.id !== '') ? String(data.id) : '';
            // Select2 change events often drop custom fields (code/branch) and only keep id/text.
            // Never wipe values that were already filled from a full select payload.
            if (!code) code = String($code.val() || '').trim();
            if (!branch && $branch.length) {
                // Keep user/master branch unless this payload explicitly clears it.
                if (!(data && Object.prototype.hasOwnProperty.call(data, 'branch'))) {
                    branch = String($branch.val() || '').trim();
                }
            }
            if (name && name.indexOf(' (') !== -1 && !(data && data.name)) {
                name = name.replace(/\s*\([^)]*\)\s*$/, '');
            }
            if (id) $id.val(id);
            if (name) {
                $name.val(name);
                $nameDisplay.val(name);
            }
            if (code) $code.val(code);
            if ($branch.length && (branch || (data && Object.prototype.hasOwnProperty.call(data, 'branch')))) {
                $branch.val(branch);
                $branch.data('from-master', branch ? 1 : 0);
            }
            // Keep option data attrs in sync so later syncBankFromSelect still has code/branch.
            var selected = $sel.find('option:selected');
            if (selected.length) {
                if (name) selected.attr('data-name', name);
                if (code) selected.attr('data-code', code);
                if (branch || (data && Object.prototype.hasOwnProperty.call(data, 'branch'))) {
                    selected.attr('data-branch', branch);
                }
                if (name || code) {
                    selected.text(code ? (name + ' (' + code + ')') : name);
                }
            }
            if (opts.stamp === true && (id || name)) {
                stampBankRecommendedBy();
            }
        }

        function clearBank() {
            $id.val('');
            $name.val('');
            $nameDisplay.val('');
            $code.val('');
            if ($branch.length && $branch.data('from-master')) {
                $branch.val('');
                $branch.data('from-master', 0);
            }
        }

        function syncBankFromSelect(opts) {
            opts = opts || {};
            var selected = $sel.find('option:selected');
            var optName = selected.length ? String(selected.attr('data-name') || selected.data('name') || '') : '';
            var optCode = selected.length ? String(selected.attr('data-code') || selected.data('code') || '') : '';
            var optBranch = selected.length ? String(selected.attr('data-branch') || selected.data('branch') || '') : '';
            var data = null;
            try {
                data = $sel.select2('data');
                data = (data && data[0]) ? data[0] : null;
            } catch (e) {
                data = null;
            }
            if (data && (data.id != null && String(data.id) !== '')) {
                applyBank({
                    id: data.id,
                    text: data.text || optName,
                    name: data.name || optName || undefined,
                    code: (data.code != null && String(data.code) !== '') ? data.code : optCode,
                    branch: (data.branch != null && String(data.branch) !== '') ? data.branch : optBranch
                }, opts);
                return;
            }
            if (selected.length && selected.val()) {
                applyBank({
                    id: selected.val(),
                    name: optName || undefined,
                    code: optCode,
                    branch: optBranch,
                    text: selected.text()
                }, opts);
            }
        }

        function fieldVal(selector) {
            var el = document.querySelector(selector);
            return el ? String(el.value || '').trim() : '';
        }

        function ensureFormCarriesBank(form) {
            if (!form) return;
            syncBankFromSelect();
            // Direct submit/approve without Save — stamp by/date if bank is set but fields empty.
            stampBankRecommendedBy(true);
            var requirementEl = document.getElementById('cwBmRequirement');
            var requirementVal = '';
            if (requirementEl) {
                requirementVal = String(requirementEl.value || '').trim();
                if (!requirementVal && window.jQuery) {
                    try { requirementVal = String(jQuery(requirementEl).val() || '').trim(); } catch (e) {}
                }
            }
            [
                ['bm_reco[bank_id]', $id.val() || ''],
                ['bm_reco[suggested_bank]', $name.val() || ''],
                ['bm_reco[bank_code]', $code.val() || ''],
                ['bm_reco[bank_branch]', $branch.length ? ($branch.val() || '') : fieldVal('#cwBmBankBranch')],
                ['bm_reco[banker_name]', fieldVal('#cwBmBankerName')],
                ['bm_reco[banker_contact]', fieldVal('#cwBmBankerContact')],
                ['bm_reco[banker_mail]', fieldVal('#cwBmBankerMail')],
                ['bm_reco[amount]', fieldVal('#cwBmRequiredAmount')],
                ['bm_reco[requirement]', requirementVal],
                ['bm_reco[remarks]', fieldVal('textarea[name="bm_reco[remarks]"]')],
                ['bm_reco[by]', fieldVal('#cwBmRecoBy')],
                ['bm_reco[date]', fieldVal('#cwBmRecoDate')]
            ].forEach(function (pair) {
                var input = form.querySelector('input[name="' + pair[0] + '"]');
                if (!input) {
                    input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = pair[0];
                    form.appendChild(input);
                }
                input.value = pair[1];
            });
        }

        function ensureSubmitCarriesBank() {
            ensureFormCarriesBank(document.getElementById('cwBmRecoSubmitForm'));
        }

        function ensureApproveCarriesBank() {
            ensureFormCarriesBank(document.getElementById('cwBmRecoApproveForm'));
        }

        function ensureWorkspaceCarriesBank() {
            ensureFormCarriesBank(document.getElementById('cwRecommendationForm'));
        }

        if ($branch.length) {
            $branch.on('input change', function () {
                $branch.data('from-master', 0);
            });
        }

        if ($sel.data('select2')) {
            try { $sel.select2('destroy'); } catch (e) {}
        }

        $sel.select2({
            width: '100%',
            placeholder: $sel.data('placeholder') || 'Type bank name or code',
            allowClear: true,
            dropdownParent: jQuery(document.body),
            minimumInputLength: 0,
            ajax: {
                url: searchUrl,
                dataType: 'json',
                delay: 200,
                data: function (params) { return { q: params.term || '' }; },
                processResults: function (data) {
                    return { results: (data && data.results) ? data.results : [] };
                }
            }
        });

        $sel.on('select2:select', function (e) {
            applyBank(e.params && e.params.data ? e.params.data : null, { stamp: true });
        });
        $sel.on('select2:clear', clearBank);
        $sel.on('change', function () {
            // User-driven change only (select2:select already stamps).
            if ($sel.data('skip-stamp')) return;
            syncBankFromSelect({ stamp: true });
        });

        // Initial sync from existing selection — do not overwrite saved by/date.
        syncBankFromSelect({ stamp: false });

        var submitForm = document.getElementById('cwBmRecoSubmitForm');
        if (submitForm) {
            submitForm.addEventListener('submit', ensureSubmitCarriesBank);
        }
        document.querySelectorAll('button[form="cwBmRecoSubmitForm"]').forEach(function (btn) {
            btn.addEventListener('click', ensureSubmitCarriesBank);
        });

        var approveForm = document.getElementById('cwBmRecoApproveForm');
        if (approveForm) {
            approveForm.addEventListener('submit', ensureApproveCarriesBank);
        }
        document.querySelectorAll('button[form="cwBmRecoApproveForm"]').forEach(function (btn) {
            btn.addEventListener('click', ensureApproveCarriesBank);
        });

        var recoForm = document.getElementById('cwRecommendationForm');
        if (recoForm) {
            recoForm.addEventListener('submit', ensureWorkspaceCarriesBank);
        }

        var rejectBtn = document.getElementById('cwBmRecoRejectBtn');
        if (rejectBtn) {
            rejectBtn.addEventListener('click', function () {
                var reasonEl = document.getElementById('cwBmRecoRejectReason');
                var form = document.getElementById('cwBmRecoRejectForm');
                var reason = reasonEl ? String(reasonEl.value || '').trim() : '';
                if (!reasonEl || !form || !reason) {
                    var theme = (getComputedStyle(document.documentElement).getPropertyValue('--theme-primary') || '').trim() || '#009B80';
                    if (window.Swal && typeof Swal.fire === 'function') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Rejection reason required',
                            text: 'Please enter a rejection reason before rejecting.',
                            confirmButtonColor: theme,
                            confirmButtonText: 'OK'
                        }).then(function () {
                            if (reasonEl) reasonEl.focus();
                        });
                    } else {
                        window.alert('Rejection reason is required.');
                        if (reasonEl) reasonEl.focus();
                    }
                    return;
                }
                var reasonInput = form.querySelector('[name=rejection_reason]');
                if (reasonInput) reasonInput.value = reason;
                if (window.jQuery) {
                    jQuery(form).trigger('submit');
                } else if (form.requestSubmit) {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        }
    })();

    (function initBtSourceRows() {
        var list = document.getElementById('cwBtSourceList');
        var tpl = document.getElementById('cwBtRowTpl');
        var addBtn = document.getElementById('cwAddBtRow');
        if (!list || !tpl) return;

        function reindexBt() {
            list.querySelectorAll('[data-bt-row]').forEach(function (row, i) {
                row.querySelectorAll('[name]').forEach(function (el) {
                    el.name = String(el.name || '').replace(/existing_loans\[bt_source\]\[\d+\]/, 'existing_loans[bt_source][' + i + ']');
                });
            });
        }

        if (addBtn) {
            addBtn.addEventListener('click', function () {
                var idx = list.querySelectorAll('[data-bt-row]').length;
                var html = tpl.innerHTML.replace(/__i__/g, String(idx));
                var wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                var row = wrap.firstElementChild;
                if (!row) return;
                list.appendChild(row);
                if (window.DecimalInput && typeof window.DecimalInput.init === 'function') {
                    window.DecimalInput.init(row);
                }
            });
        }

        list.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-remove-bt]');
            if (!btn) return;
            var rows = list.querySelectorAll('[data-bt-row]');
            if (rows.length <= 1) {
                var only = rows[0];
                if (!only) return;
                only.querySelectorAll('input, select').forEach(function (el) {
                    if (el.tagName === 'SELECT') el.selectedIndex = 0;
                    else el.value = '';
                });
                return;
            }
            var row = btn.closest('[data-bt-row]');
            if (row) row.remove();
            reindexBt();
        });
    })();

    (function initPartyDropdowns() {
        function closeAll(except) {
            page.querySelectorAll('[data-party-dd].is-open').forEach(function (dd) {
                if (except && dd === except) return;
                dd.classList.remove('is-open');
                var menu = dd.querySelector('.cw-party-menu');
                var chip = dd.querySelector('.cw-party-chip');
                if (menu) menu.hidden = true;
                if (chip) chip.setAttribute('aria-expanded', 'false');
            });
        }

        function setParty(dd, value) {
            var isCo = value === 'co_applicant';
            var label = isCo ? 'Co-Applicant' : 'Applicant';
            dd.classList.toggle('is-co', isCo);
            dd.classList.toggle('is-app', !isCo);
            var labelEl = dd.querySelector('.cw-party-label');
            if (labelEl) labelEl.textContent = label;
            var hidden = dd.querySelector('input[type="hidden"]');
            if (hidden) hidden.value = value;
            dd.querySelectorAll('.cw-party-menu [data-value]').forEach(function (opt) {
                opt.classList.toggle('is-selected', opt.getAttribute('data-value') === value);
            });
            closeAll();
        }

        page.addEventListener('click', function (e) {
            var chip = e.target.closest('[data-party-dd] .cw-party-chip');
            if (chip) {
                e.preventDefault();
                if (chip.disabled) return;
                var dd = chip.closest('[data-party-dd]');
                var willOpen = !dd.classList.contains('is-open');
                closeAll();
                if (willOpen) {
                    dd.classList.add('is-open');
                    var menu = dd.querySelector('.cw-party-menu');
                    if (menu) menu.hidden = false;
                    chip.setAttribute('aria-expanded', 'true');
                }
                return;
            }

            var opt = e.target.closest('[data-party-dd] .cw-party-menu [data-value]');
            if (opt) {
                e.preventDefault();
                setParty(opt.closest('[data-party-dd]'), opt.getAttribute('data-value'));
                return;
            }

            if (!e.target.closest('[data-party-dd]')) {
                closeAll();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeAll();
        });
    })();

    var toSel = document.getElementById('cwToStatus');
    function syncTransitionFields() {
        var to = toSel ? toSel.value : '';
        var q = document.getElementById('cwQueryFields');
        var s = document.getElementById('cwSancFields');
        var r = document.getElementById('cwRejectFields');
        var lenderBox = document.querySelector('.cw-req-lender');
        if (q) q.classList.toggle('d-none', to !== 'Bank Query');
        if (s) s.classList.toggle('d-none', to !== 'Sanctioned');
        if (r) r.classList.toggle('d-none', to !== 'Rejected' && to !== 'Closed');
        if (lenderBox) lenderBox.classList.toggle('d-none', to !== 'Bank Login');
    }
    if (toSel) { toSel.addEventListener('change', syncTransitionFields); syncTransitionFields(); }

    var actFilter = document.getElementById('cwActivityFilter');
    if (actFilter) {
        actFilter.addEventListener('change', function () {
            var v = actFilter.value;
            page.querySelectorAll('[data-activity-type]').forEach(function (row) {
                var t = row.getAttribute('data-activity-type');
                row.style.display = (!v || v === 'all' || t === v) ? '' : 'none';
            });
        });
    }

    if (window.IsarvaDatepicker) { window.IsarvaDatepicker.init(page); }

    function syncCwPreferredContactTime() {
        var fromEl = document.getElementById('cw_preferred_contact_from');
        var toEl = document.getElementById('cw_preferred_contact_to');
        var hidden = document.getElementById('cw_preferred_contact_time');
        if (!hidden) return;
        var from = (fromEl && fromEl.value ? fromEl.value : '').trim();
        var to = (toEl && toEl.value ? toEl.value : '').trim();
        if (from && to) hidden.value = from + ' - ' + to;
        else if (from) hidden.value = from;
        else if (to) hidden.value = to;
        else hidden.value = '';
    }
    ['cw_preferred_contact_from', 'cw_preferred_contact_to'].forEach(function (id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('change', syncCwPreferredContactTime);
        el.addEventListener('input', syncCwPreferredContactTime);
    });
    syncCwPreferredContactTime();

    activateTab(page.getAttribute('data-active-tab') || 'overview');

    page.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var sel = btn.getAttribute('data-copy');
            var el = sel ? document.querySelector(sel) : null;
            var text = el ? (el.textContent || '').trim() : '';
            if (!text || !navigator.clipboard) return;
            navigator.clipboard.writeText(text).then(function () {
                btn.setAttribute('title', 'Copied');
                btn.innerHTML = '<i class="bi bi-check2"></i>';
                setTimeout(function () {
                    btn.setAttribute('title', 'Copy case reference');
                    btn.innerHTML = '<i class="bi bi-copy"></i>';
                }, 1200);
            }).catch(function () {});
        });
    });

    var equifaxClear = page.querySelector('.js-cw-equifax-clear');
    var equifaxRemoveForm = document.getElementById('cwEquifaxRemoveForm');
    if (equifaxClear && equifaxRemoveForm) {
        equifaxClear.addEventListener('click', function (e) {
            e.preventDefault();
            var title = equifaxClear.getAttribute('data-swal-title') || 'Clear Equifax record?';
            var text = equifaxClear.getAttribute('data-swal-text') || '';
            var go = function () {
                if (window.CwAjaxSave && typeof window.CwAjaxSave.submit === 'function') {
                    window.CwAjaxSave.submit(equifaxRemoveForm, { skipConfirm: true });
                } else if (typeof equifaxRemoveForm.requestSubmit === 'function') {
                    equifaxRemoveForm.requestSubmit();
                } else {
                    HTMLFormElement.prototype.submit.call(equifaxRemoveForm);
                }
            };
            if (window.Swal && typeof Swal.fire === 'function') {
                Swal.fire({
                    icon: 'warning',
                    title: title,
                    text: text,
                    showCancelButton: true,
                    focusCancel: true,
                    confirmButtonText: 'Yes, clear',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#94a3b8'
                }).then(function (r) { if (r.isConfirmed) go(); });
                return;
            }
            if (window.confirm(title + (text ? '\n\n' + text : ''))) go();
        });
    }

    var equifaxFile = page.querySelector('.js-cw-equifax-file');
    var equifaxFileName = page.querySelector('.js-cw-equifax-file-name');
    if (equifaxFile && equifaxFileName) {
        equifaxFile.addEventListener('change', function () {
            var file = equifaxFile.files && equifaxFile.files[0];
            equifaxFileName.textContent = file ? file.name : 'No file chosen';
        });
    }

    // Requested Amount: auto-fill from lead when case amount is blank.
    (function fillRequestedAmountFromLead() {
        var el = document.getElementById('cwRequestedAmount');
        if (!el || el.readOnly || el.disabled) return;
        var current = String(el.value || '').replace(/[^\d.]/g, '');
        if (current !== '' && parseFloat(current) > 0) {
            if (window.DecimalInput && typeof window.DecimalInput.setValue === 'function') {
                window.DecimalInput.setValue(el, current);
            }
            return;
        }
        var leadAmt = el.getAttribute('data-lead-amount') || '';
        if (!leadAmt) return;
        if (window.DecimalInput && typeof window.DecimalInput.setValue === 'function') {
            window.DecimalInput.setValue(el, leadAmt);
        } else {
            el.value = leadAmt;
        }
    })();
})();
</script>
@endpush
