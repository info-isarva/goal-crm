<?php

namespace App\Http\Controllers\Goal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Goal\Concerns\AuthorizesGoal;
use App\Models\GoalAccountsItem;
use App\Models\GoalAccountsPayinReceipt;
use App\Models\GoalOrgUnit;
use App\Models\GoalPayoutReceipt;
use App\Services\Goal\GoalAccountsQueueService;
use App\Services\Goal\GoalAccountsWorkspaceService;
use App\Services\Goal\GoalAuditService;
use App\Services\Goal\GoalPayoutReceiptService;
use App\Services\Goal\Pd01Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GoalAccountsController extends Controller
{
    use AuthorizesGoal;

    public function __construct(
        protected GoalAccountsQueueService $accounts,
        protected GoalAccountsWorkspaceService $workspace,
    ) {}

    public function index(Request $request)
    {
        $this->requireGoalPermission('accounts_queue_guard');

        $filters = $this->accounts->validatedFilters($request);
        $base = $this->scopeByLoanCase(GoalAccountsItem::query());
        $kpis = $this->accounts->kpis(clone $base);
        $tabCounts = $this->accounts->tabCounts(clone $base);

        $items = $this->accounts->applyFilters(clone $base, $filters)
            ->with([
                'loanCase.orgUnit',
                'disbursement',
                'payout.receipts',
                'payout.adjustments',
                'updater',
                'approver',
            ])
            ->paginate(20)
            ->withQueryString();

        $selectedId = (int) ($filters['selected'] ?? ($items->first()?->id ?? 0));
        $selected = null;
        $workflow = [];
        $confirmations = [];
        $reconciliation = $this->accounts->reconciliationSummary(null);
        $activity = [];

        if ($selectedId > 0) {
            $selected = (clone $base)->with([
                'loanCase.orgUnit',
                'disbursement',
                'payout.receipts',
                'payout.adjustments',
                'updater',
                'approver',
                'submitter',
            ])->find($selectedId);
            if ($selected) {
                $workflow = $this->accounts->workflowEvents($selected);
                $confirmations = $this->accounts->confirmations($selected);
                $reconciliation = $this->accounts->reconciliationSummary($selected->payout);
                $activity = $this->accounts->recentActivity($selected);
            }
        }

        $branches = $this->scopedBranches();
        $lenders = $this->scopeByLoanCase(GoalAccountsItem::query())
            ->join('goal_loan_cases', 'goal_loan_cases.id', '=', 'goal_accounts_items.goal_loan_case_id')
            ->whereNotNull('goal_loan_cases.lender_name')
            ->where('goal_loan_cases.lender_name', '!=', '')
            ->distinct()
            ->orderBy('goal_loan_cases.lender_name')
            ->pluck('goal_loan_cases.lender_name');
        $missingOrgScope = $this->scopedOrgIds() === [];

        $payload = compact(
            'items', 'kpis', 'tabCounts', 'filters', 'branches', 'lenders',
            'selected', 'workflow', 'confirmations', 'reconciliation', 'activity', 'missingOrgScope'
        );

        if ($request->boolean('partial') || $request->ajax()) {
            return response()
                ->view('goal.accounts.partials.queue_results', $payload)
                ->header('Cache-Control', 'no-store');
        }

        return view('goal.accounts.index', $payload);
    }

    public function show(GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);

        $item->load([
            'loanCase.orgUnit',
            'loanCase.owner',
            'loanCase.bankApplications',
            'loanCase.party',
            'disbursement.verifier',
            'disbursement.application',
            'payout.receipts',
            'payout.adjustments',
            'payinReceipts.recorder',
            'updater',
            'approver',
            'submitter',
            'bankInvoiceVerifier',
            'companyInvoiceSender',
            'payoutRequester',
            'payoutReleaser',
        ]);

        $workflow = $this->accounts->workflowEvents($item);
        $steps = $this->workspace->workflowSteps($item);
        $nextAction = $this->workspace->nextAction($item);
        $confirmations = $this->accounts->confirmations($item);
        $reconciliation = $this->accounts->reconciliationSummary($item->payout);
        $commercial = $this->accounts->commercialTerms(
            is_array($item->loanCase?->branch_mis) ? $item->loanCase->branch_mis : []
        );
        $payinSummary = $this->workspace->payinSummary($item);
        $documents = $this->workspace->documents($item);
        $activity = $this->accounts->recentActivity($item, 16);
        $defaultBankerEmail = $this->workspace->defaultBankerEmail($item);
        $invoiceLoanAmount = $this->workspace->invoiceLoanAmount($item);
        $suggestedCompanyInvoiceNo = $item->company_invoice_number ?: '';
        $canApprove = auth()->user()?->hasCrmPermission('accounts_approve_guard') ?? false;
        $canReceipt = auth()->user()?->hasCrmPermission('record_receipt_guard') ?? false;
        // Mirror GoalLoanCaseController::show access so the "Open case" link only shows when it will open.
        // Accounts users never open the loan case workspace from here, even if their guard/scope would allow it.
        $canOpenCase = false;
        if (($u = auth()->user()) && $u->hasCrmPermission('view_loan_cases_guard') && $item->loanCase) {
            $roleKey = app(\App\Services\Goal\GoalDashboardService::class)->resolveRoleKey($u);
            $scopeIds = array_map('intval', $this->scopedOrgIds());
            $caseOrg = (int) ($item->loanCase->goal_org_unit_id ?? 0);
            $canOpenCase = $roleKey !== 'accounts'
                && $scopeIds !== [] && $caseOrg && in_array($caseOrg, $scopeIds, true);
        }

        return view('goal.accounts.show', compact(
            'item', 'workflow', 'steps', 'nextAction', 'confirmations', 'reconciliation',
            'commercial', 'payinSummary', 'documents', 'activity', 'defaultBankerEmail',
            'invoiceLoanAmount', 'suggestedCompanyInvoiceNo', 'canApprove', 'canReceipt', 'canOpenCase'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->requireGoalPermission('accounts_queue_guard');

        $filters = $this->accounts->validatedFilters($request);
        $rows = $this->accounts->applyFilters($this->scopeByLoanCase(GoalAccountsItem::query()), $filters)
            ->with(['loanCase.orgUnit', 'disbursement', 'payout'])
            ->limit(5000)
            ->get();
        $filename = 'accounts-queue-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Case', 'Customer', 'Branch', 'Lender', 'Disbursement Date', 'Report Number',
                'Expected Payout', 'Received', 'Outstanding', 'Payout Status', 'Accounts Status', 'Approved At',
            ]);
            foreach ($rows as $item) {
                $payout = $item->payout;
                $recon = $this->accounts->reconciliationSummary($payout);
                fputcsv($out, [
                    $item->loanCase?->case_no,
                    $item->loanCase?->customer_name,
                    $item->loanCase?->orgUnit?->name,
                    $item->loanCase?->lender_name,
                    optional($item->disbursement?->disbursed_on)->format('Y-m-d'),
                    $item->report_number,
                    $recon['expected'],
                    $recon['received'],
                    $recon['outstanding'],
                    $payout?->status,
                    $item->status,
                    optional($item->approved_at)->format('Y-m-d H:i'),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function updateReport(Request $request, GoalAccountsItem $item, Pd01Service $pd01)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);

        $data = $request->validate([
            'report_number' => 'required|string|max:100',
            'report_date' => 'nullable|date',
            'remarks' => 'nullable|string|max:2000',
            'report_document' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
        ]);

        $path = $item->report_document_path;
        if ($request->hasFile('report_document')) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            $path = $request->file('report_document')->store('goal/accounts/reports', 'local');
        }

        $item->update([
            'report_number' => $data['report_number'],
            'report_date' => $data['report_date'] ?? null,
            'remarks' => $data['remarks'] ?? $item->remarks,
            'report_document_path' => $path,
            'status' => 'Report Entered',
            'updated_by' => auth()->id(),
            'approved_by' => null,
            'approved_at' => null,
            'submitted_by' => null,
            'submitted_for_approval_at' => null,
        ]);

        $pd01->refreshPayoutEligibility($item->loanCase);
        if ($item->loanCase) {
            GoalAuditService::recordFinancial(
                $item->loanCase,
                GoalAuditService::TYPE_ACCOUNTS,
                'Report number captured',
                $item->fresh(),
                auth()->user(),
                ['to' => 'Report Entered', 'body' => $data['report_number']]
            );
        }

        return back()->with('success', 'Report number saved.');
    }

    public function saveBankInvoice(Request $request, GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);

        if ($request->has('loan_amount') && is_string($request->input('loan_amount'))) {
            $request->merge([
                'loan_amount' => str_replace(',', '', trim($request->input('loan_amount'))),
            ]);
        }

        $data = $request->validate([
            'bank_invoice_number' => 'required|string|max:100',
            'bank_invoice_date' => 'required|date',
            'loan_amount' => 'required|numeric|min:0.01',
            'payin_pct' => 'required|numeric|min:0|max:100',
            'gst_pct' => 'required|numeric|min:0|max:100',
            'remarks' => 'nullable|string|max:2000',
            'bank_invoice' => 'nullable|file|max:10240|mimes:pdf,xls,xlsx,csv,jpg,jpeg,png,webp',
            'mode' => 'required|in:draft,continue',
        ]);

        try {
            $this->workspace->saveBankInvoice(
                $item,
                $data,
                auth()->user(),
                $request->file('bank_invoice')
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with(
            'success',
            $data['mode'] === 'draft'
                ? 'Bank invoice draft saved.'
                : 'Bank invoice saved. Continue to company invoice.'
        );
    }

    public function prepareCompanyInvoice(Request $request, GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);

        $data = $request->validate([
            'company_invoice_number' => 'nullable|string|max:100',
            'company_invoice_date' => 'nullable|date',
            'remarks' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|max:10240|mimes:pdf,xls,xlsx,csv,jpg,jpeg,png,webp',
            'mode' => 'required|in:draft,prepare',
        ]);

        try {
            $this->workspace->saveCompanyInvoice(
                $item,
                $data,
                auth()->user(),
                $request->file('attachment')
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with(
            'success',
            $data['mode'] === 'draft'
                ? 'Company invoice draft saved.'
                : 'Company invoice details saved.'
        );
    }

    public function downloadCompanyInvoicePdf(GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);

        $binary = $this->workspace->companyInvoicePdfBinary($item);
        $name = ($item->company_invoice_number ?: 'company-invoice-'.$item->id).'.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$name.'"',
        ]);
    }

    public function sendCompanyInvoice(Request $request, GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);

        $data = $request->validate([
            'to' => 'nullable|email|max:255',
            'subject' => 'nullable|string|max:255',
            'body' => 'nullable|string|max:5000',
            'company_invoice_number' => 'nullable|string|max:100',
            'company_invoice_date' => 'nullable|date',
            'remarks' => 'nullable|string|max:2000',
            'confirm' => 'accepted',
        ]);

        try {
            $this->workspace->sendCompanyInvoice(
                $item,
                $data + ['confirm' => true],
                auth()->user()
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('success', 'Company invoice sent to bank.');
    }

    public function submitPayoutRequest(Request $request, GoalAccountsItem $item)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $this->assertItemInScope($item);

        // BM role preferred; Cluster+ with workspace edit can also submit for the branch.
        $user = auth()->user();
        $isBm = (int) ($user?->crm_role_type ?? 0) === 8
            || in_array(strtolower((string) ($user?->job_role ?? '')), ['bm', 'branch_manager'], true);
        if (! $isBm && ! ($user?->hasCrmPermission('accounts_approve_guard') ?? false)) {
            // Allow BM-equivalent via edit_case_workspace already checked; tighten to branch BM/cluster.
            $role = (int) ($user?->crm_role_type ?? 0);
            if (! in_array($role, [7, 8], true)) {
                abort(403, 'Only Branch Manager can raise payout request.');
            }
        }

        $item->loadMissing(['loanCase']);
        $mis = is_array($item->loanCase?->branch_mis) ? $item->loanCase->branch_mis : [];
        $maxPayinPct = isset($mis['payin_pct']) && (float) $mis['payin_pct'] > 0 ? (float) $mis['payin_pct'] : 100.0;

        $data = $request->validate([
            'referral_pct' => 'nullable|numeric|min:0|max:'.$maxPayinPct,
            'referral_name' => 'nullable|string|max:160',
            'referral_note' => 'nullable|string|max:2000',
            'payout_request_note' => 'nullable|string|max:2000',
        ], [
            'referral_pct.max' => 'Connector % cannot exceed Pay-in % ('.rtrim(rtrim(number_format($maxPayinPct, 2), '0'), '.').'%).',
        ]);

        try {
            $this->workspace->submitPayoutRequest($item, $data, $user);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('success', 'Payout request sent to Accounts.');
    }

    public function releasePayoutRequest(Request $request, GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_approve_guard');
        $this->assertItemInScope($item);

        $data = $request->validate([
            'release_note' => 'nullable|string|max:2000',
            'confirm' => 'accepted',
        ]);

        try {
            $this->workspace->releasePayoutRequest($item, auth()->user(), $data['release_note'] ?? null);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('success', 'Payout released to branch. Eligibility refreshed.');
    }

    public function rejectPayoutRequest(Request $request, GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_approve_guard');
        $this->assertItemInScope($item);

        $data = $request->validate([
            'reject_reason' => 'required|string|max:2000',
        ], [
            'reject_reason.required' => 'Please enter a reason for rejecting the payout request.',
        ]);

        try {
            $this->workspace->rejectPayoutRequest($item, $data['reject_reason'], auth()->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()
            ->route('goal.accounts.show', $item)
            ->with('success', 'Payout request rejected. Branch Manager has been notified to resubmit.');
    }

    public function updatePayoutTerms(Request $request, GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);
        $item->loadMissing(['loanCase', 'payout', 'disbursement']);

        if ($item->payout?->status === 'Paid') {
            return back()->withErrors(['payout' => 'Payout details cannot be edited after payout is completed.']);
        }

        if ($request->has('expected_amount') && is_string($request->input('expected_amount'))) {
            $request->merge([
                'expected_amount' => str_replace(',', '', trim($request->input('expected_amount'))),
            ]);
        }

        $misExisting = is_array($item->loanCase?->branch_mis) ? $item->loanCase->branch_mis : [];
        $maxPayinPct = (! $request->boolean('no_payout_split') && isset($misExisting['payin_pct']) && (float) $misExisting['payin_pct'] > 0)
            ? (float) $misExisting['payin_pct']
            : 100.0;

        $data = $request->validate([
            'payout_pct' => 'required|numeric|min:0|max:'.$maxPayinPct,
            'referral_pct' => 'nullable|numeric|min:0|max:100',
            'referral_note' => 'nullable|string|max:2000',
            'tally_reference_no' => 'nullable|string|max:120',
            'member_shares' => 'nullable|array',
            'member_shares.*' => 'nullable|numeric|min:0|max:100',
        ], [
            'payout_pct.max' => 'Payout % cannot exceed Pay-in % ('.rtrim(rtrim(number_format($maxPayinPct, 2), '0'), '.').'%).',
        ]);

        $refPctVal = isset($data['referral_pct']) && $data['referral_pct'] !== '' ? (float) $data['referral_pct'] : 0.0;
        $memberSharesClean = [];
        $memberSum = 0.0;
        if (! empty($data['member_shares']) && is_array($data['member_shares'])) {
            foreach ($data['member_shares'] as $uid => $pctVal) {
                if ($pctVal !== null && $pctVal !== '') {
                    $p = round((float) $pctVal, 2);
                    $memberSharesClean[(string) (int) $uid] = $p;
                    $memberSum += $p;
                }
            }
        }
        if (round($refPctVal + $memberSum, 2) > 100.0) {
            return back()->withErrors([
                'member_shares' => 'Total percentage (Connector + Team shares) cannot exceed 100%.',
            ])->withInput();
        }

        $payoutPct = round((float) $data['payout_pct'], 4);
        $baseLoan = (float) ($item->disbursement?->amount ?? $item->loanCase?->sanctioned_amount ?? $item->loanCase?->loan_amount ?? 0);
        $expected = round($baseLoan * $payoutPct / 100, 2);

        if ($item->loanCase) {
            $mis = is_array($item->loanCase->branch_mis) ? $item->loanCase->branch_mis : [];
            if ($payoutPct !== null) {
                $mis['payout_pct'] = $payoutPct;
            }
            $mis['payout_amt'] = $expected;
            $mis['payout_amount'] = $expected;
            $item->loanCase->branch_mis = app(\App\Services\Goal\GoalBranchMisService::class)->apply($item->loanCase, $mis);
            $item->loanCase->save();

            // Keep active bank application's disbursement stage snapshot in sync
            $app = $item->loanCase->bankApplications()->latest('id')->first();
            if ($app && is_array($app->process_stages) && isset($app->process_stages['disbursement'])) {
                $stages = $app->process_stages;
                $stages['disbursement']['payout_pct'] = $payoutPct;
                $stages['disbursement']['payout_amt'] = $expected;
                $payinAmtStage = (float) ($stages['disbursement']['payin_amt'] ?? $item->loanCase->branch_mis['payin_amt'] ?? 0);
                $stages['disbursement']['net_revenue'] = round($payinAmtStage - $expected, 2);
                $app->process_stages = $stages;
                $app->save();
            }
        }

        if ($item->payout) {
            $item->payout->expected_amount = $expected;
            $item->payout->save();
        } elseif ($item->loanCase && $item->disbursement) {
            \App\Models\GoalPayout::create([
                'goal_loan_case_id' => $item->loanCase->id,
                'goal_disbursement_id' => $item->disbursement->id,
                'expected_amount' => $expected,
                'received_amount' => 0,
                'status' => 'On Hold',
                'reconciliation_status' => 'Pending',
            ]);
        }

        if (! $request->boolean('no_payout_split') && $payoutPct !== null) {
            $item->referral_pct = round($payoutPct, 2);
        } elseif (array_key_exists('referral_pct', $data)) {
            $item->referral_pct = ($data['referral_pct'] !== null && $data['referral_pct'] !== '')
                ? round((float) $data['referral_pct'], 2)
                : null;
        }
        if (array_key_exists('referral_note', $data)) {
            $item->referral_note = trim((string) ($data['referral_note'] ?? '')) ?: null;
        }
        $meta = is_array($item->workspace_meta) ? $item->workspace_meta : [];
        if (array_key_exists('member_shares', $data)) {
            $meta['member_shares'] = $memberSharesClean;
        }
        if (array_key_exists('tally_reference_no', $data)) {
            $meta['tally_reference_no'] = trim((string) ($data['tally_reference_no'] ?? '')) ?: null;
        }
        $item->workspace_meta = $meta;
        $item->save();

        if ($request->boolean('no_payout_split') && $item->payinCompleted()) {
            $mis = is_array($item->loanCase?->branch_mis) ? $item->loanCase->branch_mis : [];
            $payinBase = (float) ($mis['payin_amt'] ?? $mis['payin_amount'] ?? $item->payin_received_amount ?? 0);
            if ($payinBase > 0) {
                app(\App\Services\Goal\GoalPayoutSplitService::class)->recordNoPayoutTeamRevenues($item, auth()->user(), $payinBase);
            }
        }

        return redirect()
            ->route('goal.accounts.show', $item)
            ->with('success', $request->boolean('no_payout_split') ? 'Team revenue split saved.' : 'Payout details updated.');
    }

    public function storePayinReceipt(Request $request, GoalAccountsItem $item)
    {
        $this->requireGoalPermission('record_receipt_guard');
        $this->assertItemInScope($item);

        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'received_on' => 'required|date',
            'reference' => 'nullable|string|max:100',
            'payment_mode' => 'nullable|string|max:60',
            'remarks' => 'nullable|string|max:2000',
            'document' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
            'mark_completed' => 'nullable|boolean',
        ]);

        try {
            $this->workspace->recordPayin(
                $item,
                $data,
                auth()->user(),
                $request->file('document')
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('success', 'Pay-in receipt recorded.');
    }

    public function submit(Request $request, GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);

        if (! $item->hasReportNumber()) {
            return back()->withErrors(['report_number' => 'Enter a report number before submitting for verification.']);
        }

        $data = $request->validate([
            'remarks' => 'nullable|string|max:2000',
        ]);

        $item->update([
            'remarks' => $data['remarks'] ?? $item->remarks,
            'submitted_by' => auth()->id(),
            'submitted_for_approval_at' => now(),
            'updated_by' => auth()->id(),
            'status' => 'Report Entered',
        ]);

        if ($item->loanCase) {
            GoalAuditService::recordFinancial(
                $item->loanCase,
                GoalAuditService::TYPE_ACCOUNTS,
                'Submitted for Accounts verification',
                $item->fresh(),
                auth()->user(),
                ['to' => 'Report Entered']
            );
        }

        return back()->with('success', 'Submitted for verification.');
    }

    public function approve(Request $request, GoalAccountsItem $item, Pd01Service $pd01)
    {
        $this->requireGoalPermission('accounts_approve_guard');
        $this->assertItemInScope($item);

        if (! $item->hasReportNumber()) {
            return back()->withErrors(['report_number' => 'Enter a report number before approval.']);
        }

        // After pay-in, payout unlocks only via BM request + Accounts release (not plain Approve).
        if ($item->payinCompleted() && ! $item->payoutRequestReleased()) {
            if ($item->payoutRequestAwaitingBm()) {
                return back()->withErrors([
                    'payout_request' => 'Pay-in is completed. Wait for Branch Manager to raise the payout request, then use Release Payout.',
                ]);
            }

            return back()->withErrors([
                'payout_request' => 'BM has raised a payout request. Use “Review & Release Payout to Branch” instead of Approve.',
            ]);
        }

        $data = $request->validate([
            'remarks' => 'nullable|string|max:2000',
            'confirm' => 'nullable|accepted',
        ]);

        $item->update([
            'status' => 'Approved',
            'remarks' => $data['remarks'] ?? $item->remarks,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'updated_by' => auth()->id(),
            'submitted_by' => $item->submitted_by ?: auth()->id(),
            'submitted_for_approval_at' => $item->submitted_for_approval_at ?: now(),
        ]);

        $case = $item->loanCase;
        $pd01->refreshPayoutEligibility($case);
        if ($case) {
            GoalAuditService::recordFinancial(
                $case,
                GoalAuditService::TYPE_ACCOUNTS,
                'Accounts approved',
                $item->fresh(),
                auth()->user(),
                ['to' => 'Approved', 'body' => $item->report_number]
            );
        }

        return back()->with('success', 'Accounts item approved. Payout eligibility refreshed.');
    }

    public function storeReceipt(Request $request, GoalAccountsItem $item, GoalPayoutReceiptService $receipts)
    {
        $this->requireGoalPermission('record_receipt_guard');
        $this->assertItemInScope($item);

        $item->loadMissing('payout');
        $payout = $item->payout;
        if (! $payout) {
            return back()->withErrors(['amount' => 'No payout record linked to this accounts item.']);
        }

        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'received_on' => 'required|date',
            'reference' => 'nullable|string|max:100',
            'difference_reason' => 'nullable|string|max:255',
            'payment_mode' => 'nullable|string|max:60',
            'remarks' => 'nullable|string|max:2000',
            'document' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
            'mark_completed' => 'nullable|boolean',
        ]);

        if ($request->hasFile('document')) {
            $data['document_path'] = $request->file('document')->store(
                'goal/accounts/payout-receipts/'.$item->id,
                'local'
            );
        }

        if ($request->has('mark_completed')) {
            $data['mark_completed'] = $request->boolean('mark_completed');
        }

        try {
            $receipts->record($payout, $data, auth()->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('success', 'Payout receipt recorded.');
    }

    public function downloadBankInvoice(GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);
        if (! $item->bank_invoice_path
            || ! Storage::disk('local')->exists($item->bank_invoice_path)
            || Storage::disk('local')->size($item->bank_invoice_path) <= 0) {
            abort(404, 'Bank invoice file is missing or empty.');
        }

        return Storage::disk('local')->response($item->bank_invoice_path);
    }

    public function downloadCompanyAttachment(GoalAccountsItem $item)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);
        $meta = is_array($item->workspace_meta) ? $item->workspace_meta : [];
        $path = $meta['company_attachment_path'] ?? null;
        if (! $path
            || ! Storage::disk('local')->exists($path)
            || Storage::disk('local')->size($path) <= 0) {
            abort(404, 'Company invoice file is missing or empty.');
        }

        return Storage::disk('local')->response($path, $meta['company_attachment_name'] ?? null);
    }

    public function downloadPayinDocument(GoalAccountsItem $item, GoalAccountsPayinReceipt $receipt)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);
        if ((int) $receipt->goal_accounts_item_id !== (int) $item->id) {
            abort(404);
        }
        if (! $receipt->document_path || ! Storage::disk('local')->exists($receipt->document_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($receipt->document_path);
    }

    public function downloadPayoutReceiptDocument(GoalAccountsItem $item, GoalPayoutReceipt $receipt)
    {
        $this->requireGoalPermission('accounts_queue_guard');
        $this->assertItemInScope($item);
        $item->loadMissing('payout');
        if (! $item->payout || (int) $receipt->goal_payout_id !== (int) $item->payout->id) {
            abort(404);
        }
        if (! $receipt->document_path || ! Storage::disk('local')->exists($receipt->document_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($receipt->document_path);
    }

    private function scopedBranches()
    {
        $ids = $this->scopedOrgIds();
        if ($ids === []) {
            return collect();
        }

        return GoalOrgUnit::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function assertItemInScope(GoalAccountsItem $item): void
    {
        $item->loadMissing('loanCase');
        $scope = $this->scopedOrgIds();
        $orgId = (int) ($item->loanCase?->goal_org_unit_id ?? 0);
        if ($scope === [] || ! $orgId || ! in_array($orgId, array_map('intval', $scope), true)) {
            abort(403, 'Unauthorized action.');
        }
    }
}
