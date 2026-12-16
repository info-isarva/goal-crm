<?php

namespace App\Http\Controllers\Goal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Goal\Concerns\AuthorizesGoal;
use App\Models\GoalBankApplication;
use App\Models\GoalBankQuery;
use App\Models\GoalDisbursement;
use App\Models\GoalLoanCase;
use App\Models\GoalPmsItem;
use App\Models\GoalSanction;
use App\Models\User;
use App\Services\Goal\GoalNotify;
use App\Library\MpdfDocument;
use App\Services\Goal\GoalCaseAudit;
use App\Services\Goal\GoalCaseRequiredFields;
use App\Services\Goal\GoalPmsQueueService;
use App\Services\Goal\GoalWorkflow;
use App\Services\Goal\Pd01Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class GoalCaseWorkspaceController extends Controller
{
    use AuthorizesGoal;

    public function reassign(Request $request, GoalLoanCase $case)
    {
        $this->requireGoalPermission('bm_allocation_guard');
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'overview')) {
            return $redirect;
        }

        $data = $request->validate([
            'owner_id' => 'required|integer|exists:users,id',
            'reason' => 'required|string|max:500',
        ]);

        $scope = $this->scopedOrgIds();
        $owner = User::query()->findOrFail($data['owner_id']);
        if ($scope !== [] && $owner->goal_org_unit_id && !in_array((int) $owner->goal_org_unit_id, array_map('intval', $scope), true)) {
            return $this->ajaxFail(['owner_id' => 'Selected employee is outside your organizational scope.'], 'overview');
        }
        if ($case->goal_org_unit_id && $owner->goal_org_unit_id && (int) $owner->goal_org_unit_id !== (int) $case->goal_org_unit_id) {
            return $this->ajaxFail(['owner_id' => 'Assignee must belong to the case branch.'], 'overview');
        }

        $from = $case->owner_id;
        $case->owner_id = $owner->id;
        $case->save();

        GoalCaseAudit::record($case, 'assignment', 'Case reassigned', auth()->user(), [
            'from' => (string) $from,
            'to' => (string) $owner->id,
            'body' => $data['reason'],
            'meta' => ['reason' => $data['reason'], 'new_owner' => $owner->name],
        ]);

        $this->notifyUser($owner, 'Case reassigned to you', $case->case_no.' — '.$case->customer_name, route('goal.cases.show', $case), 'reassignment-'.$case->id.'-'.$owner->id, 'assign', $case->case_no);

        return $this->ajaxOk('Case reassigned to '.$owner->name.'.', 'overview');
    }

    public function storeApplication(Request $request, GoalLoanCase $case)
    {
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'lenders')) {
            return $redirect;
        }

        $data = $request->validate([
            'lender_name' => 'required|string|max:150',
            'application_ref' => 'required|string|max:100',
            'login_date' => 'nullable|date',
            'status' => 'nullable|in:Bank Login,Bank Query,Processing,Sanctioned,Rejected,Disbursed',
            'requested_amount' => 'nullable|numeric|min:0',
            'follow_up_at' => 'nullable|date',
            'banker_name' => 'nullable|string|max:150',
            'banker_contact' => 'nullable|string|max:30',
            'banker_email' => 'nullable|email|max:150',
            'notes' => 'nullable|string|max:1000',
            'evidence' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png,webp',
        ], [
            'application_ref.required' => 'Bank Login ID is required when adding a lender application.',
        ]);

        $lenderName = trim((string) $data['lender_name']);
        $duplicate = GoalBankApplication::query()
            ->where('goal_loan_case_id', $case->id)
            ->whereRaw('LOWER(lender_name) = ?', [mb_strtolower($lenderName)])
            ->where('status', '!=', 'Rejected')
            ->exists();
        if ($duplicate) {
            return $this->ajaxFail([
                'lender_name' => 'This case already has a '.$lenderName.' application. Edit the existing Bank Login ID instead of adding a duplicate.',
            ], 'lenders');
        }

        $path = null;
        $name = null;
        if ($request->hasFile('evidence')) {
            $file = $request->file('evidence');
            $name = $file->getClientOriginalName();
            $path = $file->store('goal/bank-applications/'.$case->id, 'public');
        }

        $app = GoalBankApplication::create([
            'goal_loan_case_id' => $case->id,
            'lender_name' => $lenderName,
            'application_ref' => $data['application_ref'] ?? null,
            'login_date' => $data['login_date'] ?? now()->toDateString(),
            'status' => $data['status'] ?? 'Bank Login',
            'requested_amount' => $data['requested_amount'] ?? $case->loan_amount,
            'follow_up_at' => $data['follow_up_at'] ?? null,
            'banker_name' => $data['banker_name'] ?? null,
            'banker_contact' => $data['banker_contact'] ?? null,
            'banker_email' => $data['banker_email'] ?? null,
            'notes' => $data['notes'] ?? null,
            'evidence_path' => $path,
            'evidence_name' => $name,
            'created_by' => auth()->id(),
        ]);

        if (!$case->lender_name) {
            $case->lender_name = $app->lender_name;
            $case->application_ref = $app->application_ref;
        }

        if (in_array($case->status, ['Draft', 'Ready for Login'], true) && $case->status !== 'Bank Login') {
            // Do not auto-jump Draft; Ready for Login → Bank Login still needs explicit transition.
            // Mirror lender onto case for legacy transition context.
            $case->save();
        } else {
            $case->save();
        }

        GoalCaseAudit::record($case, 'application', 'Lender application added', auth()->user(), [
            'to' => $app->lender_name,
            'related_type' => GoalBankApplication::class,
            'related_id' => $app->id,
            'body' => 'Bank Login ID: '.$app->application_ref,
            'meta' => ['application_ref' => $app->application_ref],
        ]);

        return $this->ajaxOk('Lender application saved.', 'lenders');
    }

    /**
     * Set / update Bank Login ID (application_ref) on a lender application.
     */
    public function updateApplicationLoginId(Request $request, GoalBankApplication $application)
    {
        $case = $application->loanCase;
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'lenders')) {
            return $redirect;
        }

        $data = $request->validate([
            'application_ref' => 'required|string|max:100',
        ], [
            'application_ref.required' => 'Bank Login ID is required.',
        ]);

        $from = $application->application_ref;
        $loginId = trim((string) $data['application_ref']);
        $application->application_ref = $loginId;
        if (! $application->login_date) {
            $application->login_date = now()->toDateString();
        }
        // Adding the Login ID means the file is logged in with the lender. Later statuses (Query, Processing, …) are kept.
        if (! filled($application->status) || $application->status === 'Ready for Login') {
            $application->status = 'Bank Login';
        }

        $stages = $application->normalizedProcessStages();
        $stages['login']['note'] = $loginId;
        $stages['login']['noted_at'] = now()->toDateTimeString();
        $stages['login']['noted_by'] = auth()->id();
        // Login ID = Login complete; unlocks all later lender stages for Sanction.
        $stages['login']['completed'] = true;
        if (empty($stages['login']['completed_at'])) {
            $stages['login']['completed_at'] = now()->toDateTimeString();
            $stages['login']['completed_by'] = auth()->id();
        }
        $application->process_stages = $stages;
        $application->save();

        if (! filled($case->application_ref) || (string) $case->lender_name === (string) $application->lender_name) {
            $case->application_ref = $loginId;
            if (! filled($case->lender_name)) {
                $case->lender_name = $application->lender_name;
            }
            $case->save();
        }

        GoalWorkflow::syncCaseFromLenderApplication($case->fresh(), $application->fresh(), auth()->user());

        GoalCaseAudit::record($case, 'application', 'Bank Login ID '.($from ? 'updated' : 'added'), auth()->user(), [
            'from' => $from,
            'to' => $loginId,
            'related_type' => GoalBankApplication::class,
            'related_id' => $application->id,
            'body' => 'Bank Login ID: '.$loginId,
            'meta' => ['application_ref' => $loginId, 'lender_name' => $application->lender_name],
        ]);

        return $this->ajaxOk('Bank Login ID saved.', 'lenders');
    }

    public function saveProcessStageNote(Request $request, GoalBankApplication $application)
    {
        $case = $application->loanCase;
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'lenders')) {
            return $redirect;
        }

        if ($application->disbursementReported()) {
            return $this->ajaxFail(['stage' => 'Disbursement reported — lender stages are locked.'], 'lenders');
        }

        $data = $request->validate([
            'stage' => 'required|in:legal,technical,credit,sanction',
            'status' => 'nullable|in:pending,completed',
            'remark' => 'nullable|string|max:2000',
            'note' => 'nullable|string|max:2000',
        ]);

        $stage = $data['stage'];
        if (! $application->isStageUnlocked($stage)) {
            return $this->ajaxFail(['stage' => 'Add Bank Login ID first to unlock lender stages.'], 'lenders');
        }

        $stages = $application->normalizedProcessStages();
        $now = now()->toDateTimeString();
        $actorName = auth()->user()?->name;
        $changed = [];
        $okMessage = $application->stageLabel($stage).' updated.';

        // Multi-query append (Add Query popup).
        $remarkText = trim((string) ($data['remark'] ?? ''));
        if ($request->exists('remark')) {
            if ($remarkText === '') {
                return $this->ajaxFail(['remark' => 'Query is required.'], 'lenders');
            }
            $remarks = is_array($stages[$stage]['remarks'] ?? null) ? $stages[$stage]['remarks'] : [];
            $remarks[] = [
                'text' => $remarkText,
                'at' => $now,
                'by' => auth()->id(),
                'by_name' => $actorName,
            ];
            $stages[$stage]['remarks'] = array_values($remarks);
            $stages[$stage]['note'] = $remarkText;
            $stages[$stage]['noted_at'] = $now;
            $stages[$stage]['noted_by'] = auth()->id();
            $changed[] = 'remark';
            $okMessage = $application->stageLabel($stage).' query added.';
            $this->syncStageNoteBankQuery($case, $application, $stage, $remarkText);
            $application->status = 'Bank Query';
            if (in_array($case->status, ['Bank Login', 'Processing', 'Ready for Login'], true)) {
                $case->status = 'Bank Query';
                $case->bank_query = $remarkText;
                $case->bank_query_due = now()->addDays(3)->toDateString();
                $case->save();
            }
        }

        // Legacy / query modal — overwrite query note (only while Pending).
        if ($request->exists('note') && ! $request->exists('remark')) {
            if ($application->isStageCompleted($stage) && ($data['status'] ?? null) !== 'pending') {
                return $this->ajaxFail(['stage' => 'This stage is already completed.'], 'lenders');
            }
            $note = trim((string) ($data['note'] ?? ''));
            $stages[$stage]['note'] = $note;
            $stages[$stage]['noted_at'] = $note !== '' ? $now : null;
            $stages[$stage]['noted_by'] = $note !== '' ? auth()->id() : null;
            $changed[] = 'query';
            $okMessage = $application->stageLabel($stage).' query saved.';
            $this->syncStageNoteBankQuery($case, $application, $stage, $note);
            if ($note !== '') {
                $application->status = 'Bank Query';
                if (in_array($case->status, ['Bank Login', 'Processing', 'Ready for Login'], true)) {
                    $case->status = 'Bank Query';
                    $case->bank_query = $note;
                    $case->bank_query_due = now()->addDays(3)->toDateString();
                    $case->save();
                }
            }
        }

        $wantStatus = $data['status'] ?? null;
        $isCompletedNow = (bool) ($stages[$stage]['completed'] ?? false);
        if ($wantStatus === 'completed' && ! $isCompletedNow) {
            if ($stage === 'sanction') {
                if (! filled($stages['sanction']['file_path'] ?? null)) {
                    return $this->ajaxFail(['status' => 'Upload the sanction file before marking Completed.'], 'lenders');
                }
                if (empty($stages['sanction']['sanction_amount'])) {
                    return $this->ajaxFail(['status' => 'Enter sanctioned amount before marking Completed.'], 'lenders');
                }
            }
            $stages[$stage]['completed'] = true;
            $stages[$stage]['completed_at'] = $now;
            $stages[$stage]['completed_by'] = auth()->id();
            $changed[] = 'status';
            $okMessage = $application->stageLabel($stage).' marked Completed.';
            if ($stage === 'sanction') {
                $application->status = 'Sanctioned';
            } elseif (in_array((string) $application->status, ['Bank Login', 'Bank Query', ''], true) || ! filled($application->status)) {
                $application->status = 'Processing';
            }
            $this->syncStageNoteBankQuery($case, $application, $stage, '', true);
        } elseif ($wantStatus === 'pending' && $isCompletedNow) {
            $stages[$stage]['completed'] = false;
            $stages[$stage]['completed_at'] = null;
            $stages[$stage]['completed_by'] = null;
            $changed[] = 'status';
            $okMessage = $application->stageLabel($stage).' set to Pending.';
        }

        if ($changed === []) {
            return $this->ajaxFail(['stage' => 'No changes to save.'], 'lenders');
        }

        $application->process_stages = $stages;
        $application->save();

        if (in_array('status', $changed, true)) {
            GoalWorkflow::syncCaseFromLenderApplication($case->fresh(), $application->fresh(), auth()->user());
        }

        GoalCaseAudit::record($case, 'application', $okMessage, auth()->user(), [
            'related_type' => GoalBankApplication::class,
            'related_id' => $application->id,
            'body' => $remarkText !== '' ? Str::limit($remarkText, 200) : null,
            'meta' => ['stage' => $stage, 'changed' => $changed],
        ]);

        return $this->ajaxOk($okMessage, 'lenders');
    }

    public function saveSanctionStageUpload(Request $request, GoalBankApplication $application)
    {
        $case = $application->loanCase;
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'lenders')) {
            return $redirect;
        }

        if (! $application->isStageUnlocked('sanction')) {
            return $this->ajaxFail(['stage' => 'Add Bank Login ID first to unlock Sanction.'], 'lenders');
        }
        if ($application->isStageCompleted('sanction')) {
            return $this->ajaxFail(['stage' => 'Sanction is already completed.'], 'lenders');
        }

        $stages = $application->normalizedProcessStages();
        $hasExistingFile = filled($stages['sanction']['file_path'] ?? null);

        $data = $request->validate([
            'file' => ($hasExistingFile ? 'nullable' : 'required').'|file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
            'sanction_amount' => 'required|numeric|min:0.01',
            'note' => 'nullable|string|max:2000',
        ], [
            'file.required' => 'Sanction file is required.',
            'sanction_amount.required' => 'Sanctioned amount is required.',
        ]);

        $prevPath = (string) ($stages['sanction']['file_path'] ?? '');
        $file = $request->file('file');
        $path = $prevPath;
        $fileName = (string) ($stages['sanction']['file_name'] ?? '');

        if ($file) {
            $path = $file->store('goal/bank-applications/'.$case->id.'/sanction', 'public');
            $fileName = $file->getClientOriginalName();
            if ($prevPath !== '' && $prevPath !== $path && Storage::disk('public')->exists($prevPath)) {
                Storage::disk('public')->delete($prevPath);
            }
            $stages['sanction']['file_uploaded_at'] = now()->toDateTimeString();
            $stages['sanction']['file_uploaded_by'] = auth()->id();
        }

        if (! filled($path)) {
            return $this->ajaxFail(['file' => 'Sanction file is required.'], 'lenders');
        }

        $note = trim((string) ($data['note'] ?? ''));
        $amount = round((float) $data['sanction_amount'], 2);
        $stages['sanction']['file_path'] = $path;
        $stages['sanction']['file_name'] = $fileName;
        $stages['sanction']['sanction_amount'] = $amount;
        $stages['sanction']['note'] = $note;
        $stages['sanction']['noted_at'] = $note !== '' ? now()->toDateTimeString() : null;
        $stages['sanction']['noted_by'] = $note !== '' ? auth()->id() : null;
        $application->process_stages = $stages;
        $application->save();

        $case->sanction_amount = $amount;
        if (! $case->sanction_date) {
            $case->sanction_date = now()->toDateString();
        }
        $case->save();

        GoalCaseAudit::record($case, 'application', 'Sanction details saved', auth()->user(), [
            'related_type' => GoalBankApplication::class,
            'related_id' => $application->id,
            'body' => $fileName !== '' ? $fileName : null,
            'to' => (string) $amount,
            'meta' => [
                'stage' => 'sanction',
                'file_path' => $path,
                'sanction_amount' => $amount,
                'note' => $note !== '' ? Str::limit($note, 200) : null,
            ],
        ]);

        return $this->ajaxOk('Sanction details saved.', 'lenders');
    }

    public function downloadSanctionStageFile(Request $request, GoalBankApplication $application)
    {
        $this->requireGoalPermission('view_loan_cases_guard');
        $case = $application->loanCase;
        $this->assertCaseInScope($case);

        $stages = $application->normalizedProcessStages();
        $path = (string) ($stages['sanction']['file_path'] ?? '');
        $name = (string) ($stages['sanction']['file_name'] ?? 'sanction.pdf');
        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            abort(404, 'Sanction file not found.');
        }

        $mime = Storage::disk('public')->mimeType($path) ?: 'application/octet-stream';
        $safeName = str_replace(['"', "\r", "\n"], '', $name);
        $asDownload = $request->boolean('download');

        return Storage::disk('public')->response($path, $safeName, [
            'Content-Type' => $mime,
            'Content-Disposition' => ($asDownload ? 'attachment' : 'inline').'; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function completeProcessStage(Request $request, GoalBankApplication $application)
    {
        $case = $application->loanCase;
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'lenders')) {
            return $redirect;
        }

        $data = $request->validate([
            'stage' => 'required|in:login,legal,technical,credit,sanction',
        ]);

        $stage = $data['stage'];
        if ($stage === 'login') {
            return $this->ajaxFail(['stage' => 'Login completes automatically when Bank Login ID is saved.'], 'lenders');
        }
        if (! $application->isStageUnlocked($stage)) {
            return $this->ajaxFail(['stage' => 'Add Bank Login ID first to unlock lender stages.'], 'lenders');
        }
        if ($application->isStageCompleted($stage)) {
            return $this->ajaxOk('Stage already completed.', 'lenders');
        }

        $stages = $application->normalizedProcessStages();
        if ($stage === 'sanction') {
            if (! filled($stages['sanction']['file_path'] ?? null)) {
                return $this->ajaxFail(['stage' => 'Upload the sanction file before marking completed.'], 'lenders');
            }
            if (empty($stages['sanction']['sanction_amount'])) {
                return $this->ajaxFail(['stage' => 'Enter sanctioned amount before marking completed.'], 'lenders');
            }
        }

        $stages[$stage]['completed'] = true;
        $stages[$stage]['completed_at'] = now()->toDateTimeString();
        $stages[$stage]['completed_by'] = auth()->id();
        $application->process_stages = $stages;

        if ($stage === 'login') {
            $application->status = 'Bank Login';
        } elseif (in_array($stage, ['legal', 'technical', 'credit'], true)) {
            if (in_array((string) $application->status, ['Bank Login', 'Bank Query', ''], true) || ! filled($application->status)) {
                $application->status = 'Processing';
            }
            $this->syncStageNoteBankQuery($case, $application, $stage, '', true);
        } elseif ($stage === 'sanction') {
            $application->status = 'Sanctioned';
        }
        $application->save();

        GoalWorkflow::syncCaseFromLenderApplication($case->fresh(), $application->fresh(), auth()->user());

        GoalCaseAudit::record($case, 'application', $application->stageLabel($stage).' marked completed', auth()->user(), [
            'related_type' => GoalBankApplication::class,
            'related_id' => $application->id,
            'meta' => ['stage' => $stage, 'process_stages' => $stages],
        ]);

        return $this->ajaxOk($application->stageLabel($stage).' completed.', 'lenders');
    }

    public function saveDisbursementDetails(Request $request, GoalBankApplication $application)
    {
        $case = $application->loanCase;
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'lenders')) {
            return $redirect;
        }

        if (! $application->isStageCompleted('sanction')) {
            return $this->ajaxFail(['stage' => 'Complete Sanction before entering disbursement details.'], 'lenders');
        }
        if ($application->disbursementReported()) {
            return $this->ajaxFail(['stage' => 'Disbursement already reported. Details are locked.'], 'lenders');
        }

        $defaultPayin = \App\Services\Goal\GoalCommercialRates::payinPct();
        $defaultPayout = \App\Services\Goal\GoalCommercialRates::payoutPct();

        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payin_pct' => 'required|numeric|min:0|max:100',
            'payout_pct' => 'required|numeric|min:0|max:100',
            'disbursed_on' => 'required|date',
            'bank_reference' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:2000',
        ]);

        $sanctionAmt = (float) (
            data_get($application->normalizedProcessStages(), 'sanction.sanction_amount')
            ?? $case->sanction_amount
            ?? 0
        );
        if ($sanctionAmt > 0 && (float) $data['amount'] > ($sanctionAmt + 0.01)) {
            return $this->ajaxFail(['amount' => 'Disbursed amount cannot exceed sanctioned amount (₹ '.number_format($sanctionAmt, 0).').'], 'lenders');
        }

        $amount = round((float) $data['amount'], 2);
        $payinPct = round((float) $data['payin_pct'], 4);
        $payoutPct = $case->isDirectSource() ? 0.0 : round((float) $data['payout_pct'], 4);
        $payinAmt = round($amount * ($payinPct / 100), 2);
        $payoutAmt = round($amount * ($payoutPct / 100), 2);
        $net = round($payinAmt - $payoutAmt, 2);
        $ref = trim((string) ($data['bank_reference'] ?? ''));
        if ($ref === '') {
            $ref = 'DISB-'.$case->id.'-'.now()->format('ymdHis');
        }

        $stages = is_array($application->process_stages) ? $application->process_stages : [];
        $prev = is_array($stages['disbursement'] ?? null) ? $stages['disbursement'] : [];
        $stages['disbursement'] = array_merge($prev, [
            'amount' => $amount,
            'payin_pct' => $payinPct,
            'payout_pct' => $payoutPct,
            'payin_amt' => $payinAmt,
            'payout_amt' => $payoutAmt,
            'net_revenue' => $net,
            'disbursed_on' => $data['disbursed_on'],
            'bank_reference' => $ref,
            'note' => trim((string) ($data['note'] ?? '')),
            'updated_at' => now()->toDateTimeString(),
            'updated_by' => auth()->id(),
            'defaults_used' => [
                'payin_pct' => $defaultPayin,
                'payout_pct' => $defaultPayout,
            ],
        ]);
        $application->process_stages = $stages;
        $application->save();

        // Keep Branch MIS commercials in sync for later PD-01 / reports.
        $mis = is_array($case->branch_mis) ? $case->branch_mis : [];
        $mis['disb_amount'] = $amount;
        $mis['disb_amt'] = $amount;
        $mis['disb_date'] = $data['disbursed_on'];
        $mis['payin_pct'] = $payinPct;
        $mis['payout_pct'] = $payoutPct;
        $case->branch_mis = app(\App\Services\Goal\GoalBranchMisService::class)->apply($case, $mis);
        $case->save();

        GoalCaseAudit::record($case, 'disbursement', 'Disbursement details saved', auth()->user(), [
            'related_type' => GoalBankApplication::class,
            'related_id' => $application->id,
            'to' => (string) $amount,
            'meta' => [
                'payin_pct' => $payinPct,
                'payout_pct' => $payoutPct,
                'payin_amt' => $payinAmt,
                'payout_amt' => $payoutAmt,
                'net_revenue' => $net,
            ],
        ]);

        return $this->ajaxOk('Disbursement details saved.', 'lenders');
    }

    public function reportDisbursementDetails(Request $request, GoalBankApplication $application, Pd01Service $pd01)
    {
        $case = $application->loanCase;
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'lenders')) {
            return $redirect;
        }

        if (! $application->isStageCompleted('sanction')) {
            return $this->ajaxFail(['stage' => 'Complete Sanction first.'], 'lenders');
        }
        if (! $application->disbursementDetailsReady()) {
            return $this->ajaxFail(['stage' => 'Enter disbursed amount, payin % and payout % first.'], 'lenders');
        }
        if ($application->disbursementReported()) {
            return $this->ajaxOk('Already reported to Accounts, PMS and Cluster.', 'lenders');
        }

        // Bank-reply fields (LAN, OTC/PDD, insurance, PF, DSA, etc.) are filled by the bank
        // via empty Excel template — not collected from the user on Confirm Report.

        // Ensure case is at least Sanctioned before PD-01.
        GoalWorkflow::syncCaseFromLenderApplication($case->fresh(), $application->fresh(), auth()->user());
        $case->refresh();

        $details = $application->normalizedDisbursementDetails();
        $amount = (float) $details['amount'];
        $disbursedOn = $details['disbursed_on'] ?: now()->toDateString();
        $ref = filled($details['bank_reference'])
            ? $details['bank_reference']
            : 'DISB-'.$case->id.'-'.now()->format('ymdHis');

        $mailSnapshot = [];

        // Keep Branch MIS disbursement commercials in sync for Accounts / MIS.
        $misIncoming = array_filter([
            'disb_amount' => $amount,
            'disb_amt' => $amount,
            'disb_date' => $disbursedOn,
            'payin_pct' => $details['payin_pct'],
            'payout_pct' => $details['payout_pct'],
        ], static fn ($v) => $v !== null && $v !== '');
        $case->branch_mis = app(\App\Services\Goal\GoalBranchMisService::class)->apply($case, $misIncoming);
        $case->save();

        try {
            $row = $pd01->recordPending($case, [
                'amount' => $amount,
                'disbursed_on' => $disbursedOn,
                'bank_reference' => $ref,
                'evidence_note' => 'Reported from Banking disbursement details'
                    .($details['note'] !== '' ? ' | '.$details['note'] : ''),
                'goal_bank_application_id' => $application->id,
                'sanction_cap' => data_get($application->normalizedProcessStages(), 'sanction.sanction_amount')
                    ?? $case->sanction_amount,
                'idempotency_key' => 'banking-disb-report-'.$application->id,
            ], auth()->user());

            $pd01->verify($row, auth()->user());
        } catch (\Throwable $e) {
            return $this->ajaxFail(['amount' => $e->getMessage()], 'lenders');
        }

        $stages = is_array($application->process_stages) ? $application->process_stages : [];
        $prev = is_array($stages['disbursement'] ?? null) ? $stages['disbursement'] : [];
        $stages['disbursement'] = array_merge($prev, $mailSnapshot, [
            'reported_at' => now()->toDateTimeString(),
            'reported_by' => auth()->id(),
            'disbursement_id' => $row->id,
            'bank_reference' => $ref,
        ]);
        $application->process_stages = $stages;
        $application->status = 'Disbursed';
        $application->save();

        $details = $application->fresh()->normalizedDisbursementDetails();
        $this->notifyDisbursementReportRecipients($case, $row, $details);

        GoalCaseAudit::record($case, 'disbursement', 'Disbursement reported to Accounts, PMS & Cluster', auth()->user(), [
            'related_type' => GoalDisbursement::class,
            'related_id' => $row->id,
            'to' => (string) $amount,
            'meta' => [
                'payin_pct' => $details['payin_pct'],
                'payout_pct' => $details['payout_pct'],
                'net_revenue' => $details['net_revenue'],
                'bank_mail' => $mailSnapshot,
                'recipients' => ['accounts', 'pms', 'cluster'],
            ],
        ]);

        return $this->ajaxOk('Reported to Accounts, PMS and Cluster.', 'lenders');
    }

    public function updateApplicationStatus(Request $request, GoalBankApplication $application)
    {
        $case = $application->loanCase;
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'lenders')) {
            return $redirect;
        }

        $data = $request->validate([
            'status' => 'required|in:Bank Login,Bank Query,Processing,Sanctioned,Rejected,Disbursed',
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        $from = $application->status;
        $case->loadMissing(['sanctions', 'disbursements']);
        $gate = \App\Services\Goal\GoalWorkflow::validateApplication($from, $data['status'], [
            'reason' => $data['rejection_reason'] ?? null,
            'hasActiveSanction' => $case->sanctions->contains(fn ($s) => $s->status === 'Active'),
            'verifiedDisbursement' => $case->disbursements->whereNotNull('verified_at')->isNotEmpty(),
        ]);
        if (! $gate['ok']) {
            return $this->ajaxFail(['status' => implode(' ', $gate['errors'])], 'lenders');
        }

        $application->status = $data['status'];
        $application->save();

        GoalCaseAudit::record($case, 'application', 'Application status updated', auth()->user(), [
            'from' => $from,
            'to' => $data['status'],
            'related_type' => GoalBankApplication::class,
            'related_id' => $application->id,
            'body' => $data['rejection_reason'] ?? null,
        ]);

        return $this->ajaxOk('Application status updated.', 'lenders');
    }

    public function storeQuery(Request $request, GoalBankApplication $application)
    {
        $case = $application->loanCase;
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'queries')) {
            return $redirect;
        }

        $data = $request->validate([
            'details' => 'required|string|max:2000',
            'responsible_user_id' => 'required|integer|exists:users,id',
            'due_at' => 'required|date',
            'blocks_processing' => 'nullable|boolean',
            'attachment' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png,webp',
        ]);

        $query = GoalBankQuery::create([
            'query_ref' => 'BQ-'.now()->format('ymd').'-'.Str::upper(Str::random(4)),
            'goal_loan_case_id' => $case->id,
            'goal_bank_application_id' => $application->id,
            'details' => $data['details'],
            'responsible_user_id' => $data['responsible_user_id'],
            'raised_at' => now(),
            'due_at' => $data['due_at'],
            'status' => 'Open',
            'blocks_processing' => $request->boolean('blocks_processing', true),
            'created_by' => auth()->id(),
        ]);

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('goal/bank-queries/'.$query->id, 'public');
            $query->resolution_evidence_path = $path; // holding slot until dedicated column; evidence on raise
            $query->save();
        }

        $application->status = 'Bank Query';
        $application->save();

        if (in_array($case->status, ['Bank Login', 'Processing'], true)) {
            $case->status = 'Bank Query';
            $case->bank_query = $data['details'];
            $case->bank_query_due = $data['due_at'];
            $case->save();
        }

        GoalCaseAudit::record($case, 'query', 'Bank query raised', auth()->user(), [
            'related_type' => GoalBankQuery::class,
            'related_id' => $query->id,
            'body' => Str::limit($data['details'], 200),
            'to' => $query->query_ref,
        ]);

        if ($query->responsible_user_id) {
            $this->notifyUser(
                User::find($query->responsible_user_id),
                'Bank query assigned',
                $query->query_ref.' due '.optional($query->due_at)->format('d M Y'),
                route('goal.cases.show', ['case' => $case, 'tab' => 'queries']),
                'bank_query-'.$query->id,
                'task',
                $case->case_no
            );
        }

        return $this->ajaxOk('Bank query recorded.', 'queries');
    }

    public function resolveQuery(Request $request, GoalBankQuery $query)
    {
        $case = $query->loanCase;
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'queries')) {
            return $redirect;
        }

        $data = $request->validate([
            'resolution_remarks' => 'required|string|max:2000',
            'mark_non_blocking' => 'nullable|boolean',
            'evidence' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png,webp',
        ]);

        if ($request->hasFile('evidence')) {
            $query->resolution_evidence_path = $request->file('evidence')->store('goal/bank-queries/'.$query->id, 'public');
        }

        $query->resolution_remarks = $data['resolution_remarks'];
        $query->resolved_by = auth()->id();
        $query->resolved_at = now();
        $query->status = 'Resolved';
        if ($request->boolean('mark_non_blocking')) {
            $query->blocks_processing = false;
        }
        $query->save();

        GoalCaseAudit::record($case, 'query', 'Bank query resolved', auth()->user(), [
            'related_type' => GoalBankQuery::class,
            'related_id' => $query->id,
            'body' => Str::limit($data['resolution_remarks'], 200),
            'from' => 'Open',
            'to' => 'Resolved',
        ]);

        $blockingOpen = $case->bankQueries()
            ->where('blocks_processing', true)
            ->where('status', '!=', 'Resolved')
            ->exists();

        if (!$blockingOpen && $case->status === 'Bank Query') {
            $case->status = 'Processing';
            $case->save();
            GoalCaseAudit::record($case, 'status', 'Case moved to Processing', auth()->user(), [
                'from' => 'Bank Query',
                'to' => 'Processing',
            ]);
        }

        return $this->ajaxOk('Query resolved.', 'queries');
    }

    public function storeSanction(Request $request, GoalBankApplication $application)
    {
        $case = $application->loanCase;
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'sanction')) {
            return $redirect;
        }

        $data = $request->validate([
            'sanction_amount' => 'required|numeric|min:0.01',
            'sanction_date' => 'required|date',
            'validity_until' => 'nullable|date|after_or_equal:sanction_date',
            'terms' => 'nullable|string|max:2000',
            'change_reason' => 'nullable|string|max:500',
            'evidence' => 'required|file|max:5120|mimes:pdf,jpg,jpeg,png,webp',
        ]);

        $file = $request->file('evidence');
        $path = $file->store('goal/sanctions/'.$case->id, 'public');

        $sanction = DB::transaction(function () use ($application, $case, $data, $file, $path) {
            $prev = $application->sanctions()->where('status', 'Active')->orderByDesc('revision')->first();
            if ($prev) {
                $prev->status = 'Superseded';
                $prev->save();
            }

            $revision = $prev ? ((int) $prev->revision + 1) : 1;

            $row = GoalSanction::create([
                'goal_loan_case_id' => $case->id,
                'goal_bank_application_id' => $application->id,
                'sanction_amount' => $data['sanction_amount'],
                'sanction_date' => $data['sanction_date'],
                'validity_until' => $data['validity_until'] ?? null,
                'status' => 'Active',
                'revision' => $revision,
                'terms' => $data['terms'] ?? null,
                'evidence_path' => $path,
                'evidence_name' => $file->getClientOriginalName(),
                'recorded_by' => auth()->id(),
                'change_reason' => $data['change_reason'] ?? ($prev ? 'Revision' : null),
            ]);

            $application->status = 'Sanctioned';
            $application->save();

            $case->sanction_amount = $data['sanction_amount'];
            $case->sanction_date = $data['sanction_date'];
            if (in_array($case->status, ['Processing', 'Bank Query', 'Bank Login'], true)) {
                $case->status = 'Sanctioned';
            }
            $case->save();

            return $row;
        });

        GoalCaseAudit::record($case, 'sanction', 'Sanction recorded', auth()->user(), [
            'to' => (string) $data['sanction_amount'],
            'related_type' => GoalSanction::class,
            'related_id' => $sanction->id,
        ]);

        return $this->ajaxOk('Sanction saved.', 'sanction');
    }

    public function storeDisbursement(Request $request, GoalLoanCase $case, Pd01Service $pd01)
    {
        $this->assertCaseInScope($case);
        $this->requireCaseBankingEdit($case);

        $data = $request->validate([
            'goal_bank_application_id' => 'nullable|integer|exists:goal_bank_applications,id',
            'goal_sanction_id' => 'nullable|integer|exists:goal_sanctions,id',
            'amount' => 'required|numeric|min:0.01',
            'disbursed_on' => 'required|date',
            'bank_reference' => 'required|string|max:100',
            'evidence_note' => 'nullable|string|max:500',
            'evidence' => 'required|file|max:5120|mimes:pdf,jpg,jpeg,png,webp',
            'idempotency_key' => 'nullable|string|max:100',
        ]);

        if (!empty($data['goal_bank_application_id'])) {
            $owns = GoalBankApplication::query()
                ->where('id', $data['goal_bank_application_id'])
                ->where('goal_loan_case_id', $case->id)
                ->exists();
            if (!$owns) {
                return $this->ajaxFail(['goal_bank_application_id' => 'Invalid lender application.'], 'disbursement');
            }
        }

        $file = $request->file('evidence');
        $path = $file->store('goal/disbursements/'.$case->id, 'public');

        try {
            $activeSanction = $case->sanctions()->where('status', 'Active')->orderByDesc('id')->first();
            $row = $pd01->recordPending($case, [
                'amount' => $data['amount'],
                'disbursed_on' => $data['disbursed_on'],
                'bank_reference' => $data['bank_reference'],
                'evidence_note' => ($data['evidence_note'] ?? '').' | evidence:'.$path,
                'goal_bank_application_id' => $data['goal_bank_application_id'] ?? null,
                'goal_sanction_id' => $data['goal_sanction_id'] ?? $activeSanction?->id,
                'sanction_cap' => $activeSanction?->sanction_amount ?? $case->sanction_amount,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ], auth()->user());
        } catch (\Throwable $e) {
            return $this->ajaxFail(['amount' => $e->getMessage()], 'disbursement');
        }

        GoalCaseAudit::record($case, 'disbursement', 'Disbursement recorded (pending verification)', auth()->user(), [
            'to' => (string) $data['amount'],
            'related_type' => GoalDisbursement::class,
            'related_id' => $row->id,
        ]);

        if ($case->owner_id && (int) $case->owner_id !== (int) auth()->id()) {
            $this->notifyUser(
                $case->owner,
                'Disbursement awaiting verification',
                $case->case_no.' — ₹ '.number_format((float) $data['amount'], 0),
                route('goal.cases.show', ['case' => $case, 'tab' => 'disbursement']),
                'disbursement_pending-'.$row->id,
                'pd01',
                $case->case_no
            );
        }

        return $this->ajaxOk('Disbursement recorded — awaiting verification.', 'disbursement');
    }

    public function verifyDisbursement(GoalDisbursement $disbursement, Pd01Service $pd01)
    {
        $this->requireGoalPermission('record_disbursement_guard');
        $case = $disbursement->loanCase;
        $this->assertCaseInScope($case);

        try {
            $pd01->verify($disbursement, auth()->user());
        } catch (\Throwable $e) {
            return $this->ajaxFail(['disbursement' => $e->getMessage()], 'disbursement');
        }

        return $this->ajaxOk('Disbursement verified — revenue recognized.', 'disbursement');
    }

    /**
     * Mark document(s) as received/collected without attaching a file (checklist-first).
     */
    public function receiveDocument(Request $request, GoalLoanCase $case)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'documents')) {
            return $redirect;
        }

        $data = $request->validate([
            'key' => 'nullable|string|max:60',
            'label' => 'nullable|string|max:120',
            'party' => 'nullable|in:Applicant,Co-Applicant',
            'mandatory' => 'nullable|boolean',
            'keys' => 'nullable|array',
            'keys.*' => 'string|max:60',
            'parties' => 'nullable|array',
            'parties.*' => 'nullable|in:Applicant,Co-Applicant',
            'bulk_missing' => 'nullable|boolean',
        ]);

        $details = is_array($case->customer_details) ? $case->customer_details : [];
        $docs = array_values($details['documents'] ?? []);

        $user = auth()->user();
        $now = now()->toDateTimeString();
        $recorded = 0;

        $targets = [];
        if (! empty($data['bulk_missing'])) {
            foreach ($docs as $doc) {
                $st = \App\Services\Goal\GoalDocumentCatalog::normalizeStatus($doc);
                if (! empty($doc['mandatory'])
                    && $st !== 'Verified'
                    && ! \App\Services\Goal\GoalDocumentCatalog::isReceived($doc)) {
                    $targets[] = [
                        'key' => (string) ($doc['key'] ?? ''),
                        'label' => (string) ($doc['label'] ?? $doc['key'] ?? 'Document'),
                        'party' => (string) ($doc['party'] ?? 'Applicant'),
                        'mandatory' => true,
                    ];
                }
            }
        } elseif (! empty($data['keys']) && is_array($data['keys'])) {
            foreach (array_values($data['keys']) as $i => $key) {
                $party = $data['parties'][$i] ?? 'Applicant';
                $existing = collect($docs)->first(fn ($d) => ($d['key'] ?? '') === $key && ($d['party'] ?? 'Applicant') === $party);
                $targets[] = [
                    'key' => (string) $key,
                    'label' => (string) ($existing['label'] ?? $key),
                    'party' => (string) $party,
                    'mandatory' => (bool) ($existing['mandatory'] ?? false),
                ];
            }
        } else {
            if (empty($data['key'])) {
                return $this->ajaxFail(['key' => 'Document key is required.'], 'documents');
            }
            $targets[] = [
                'key' => (string) $data['key'],
                'label' => (string) ($data['label'] ?? $data['key']),
                'party' => (string) ($data['party'] ?? 'Applicant'),
                'mandatory' => (bool) ($data['mandatory'] ?? false),
            ];
        }

        foreach ($targets as $target) {
            if ($target['key'] === '') {
                continue;
            }
            $found = false;
            foreach ($docs as &$doc) {
                if (($doc['key'] ?? '') === $target['key'] && ($doc['party'] ?? 'Applicant') === $target['party']) {
                    $doc['label'] = $doc['label'] ?? $target['label'];
                    $doc['party'] = $target['party'];
                    $doc['uploaded_at'] = $now;
                    $doc['uploaded_by'] = $user->name;
                    $doc['uploaded_by_id'] = $user->id;
                    $doc['received_at'] = $now;
                    $doc['status'] = 'Pending';
                    $doc['reviewer'] = null;
                    $doc['reviewed_at'] = null;
                    $doc['rejection_reason'] = null;
                    if (! array_key_exists('mandatory', $doc)) {
                        $doc['mandatory'] = $target['mandatory'];
                    }
                    $found = true;
                    $recorded++;
                    break;
                }
            }
            unset($doc);

            if (! $found) {
                $docs[] = [
                    'key' => $target['key'],
                    'label' => $target['label'],
                    'party' => $target['party'],
                    'uploaded_at' => $now,
                    'uploaded_by' => $user->name,
                    'uploaded_by_id' => $user->id,
                    'received_at' => $now,
                    'status' => 'Pending',
                    'mandatory' => $target['mandatory'],
                ];
                $recorded++;
            }

            GoalCaseAudit::record($case, 'document', 'Document recorded', $user, [
                'to' => $target['label'],
                'body' => 'Marked received (no file)',
            ]);
        }

        $details['documents'] = $docs;
        $case->customer_details = $details;
        $case->save();

        $msg = $recorded === 1
            ? 'Document marked as received (pending verification).'
            : $recorded.' documents marked as received (pending verification).';

        return $this->ajaxOk($msg, 'documents');
    }

    /**
     * Add a checklist document (no file). Staff choose whether it is required for this case.
     */
    public function addDocument(Request $request, GoalLoanCase $case)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'documents')) {
            return $redirect;
        }

        $data = $request->validate([
            'label' => 'required|string|max:120',
            'party' => 'nullable|in:Applicant,Co-Applicant',
            'mandatory' => 'nullable|boolean',
        ]);

        $party = $data['party'] ?? 'Applicant';
        $label = trim($data['label']);
        $mandatory = $request->boolean('mandatory');
        $baseKey = Str::slug($label);
        if ($baseKey === '') {
            $baseKey = 'doc';
        }
        $baseKey = Str::limit($baseKey, 50, '');

        $details = is_array($case->customer_details) ? $case->customer_details : [];
        $docs = array_values($details['documents'] ?? []);
        $used = [];
        foreach ($docs as $d) {
            if (($d['party'] ?? 'Applicant') === $party) {
                $used[(string) ($d['key'] ?? '')] = true;
            }
        }
        $key = $baseKey;
        $n = 2;
        while (isset($used[$key])) {
            $key = Str::limit($baseKey, 46, '').'-'.$n;
            $n++;
        }

        $docs[] = [
            'key' => $key,
            'label' => $label,
            'party' => $party,
            'mandatory' => $mandatory,
            'status' => 'Pending',
        ];

        $details['documents'] = $docs;
        $case->customer_details = $details;
        $case->save();

        GoalCaseAudit::record($case, 'document', 'Document added to checklist', auth()->user(), [
            'to' => $label,
            'body' => $mandatory ? 'Required' : 'Optional',
        ]);

        return $this->ajaxOk('Document added to checklist.', 'documents');
    }

    /**
     * Toggle whether a checklist document is required for this case.
     */
    public function updateDocumentMeta(Request $request, GoalLoanCase $case)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'documents')) {
            return $redirect;
        }

        $data = $request->validate([
            'key' => 'required|string|max:60',
            'party' => 'nullable|in:Applicant,Co-Applicant',
            'mandatory' => 'nullable|boolean',
        ]);

        $party = $data['party'] ?? 'Applicant';
        $mandatory = $request->boolean('mandatory');
        $details = is_array($case->customer_details) ? $case->customer_details : [];
        $docs = array_values($details['documents'] ?? []);
        $updated = false;
        foreach ($docs as &$doc) {
            if (($doc['key'] ?? '') === $data['key'] && ($doc['party'] ?? 'Applicant') === $party) {
                $doc['mandatory'] = $mandatory;
                $updated = true;
                break;
            }
        }
        unset($doc);

        if (! $updated) {
            return $this->ajaxFail(['key' => 'Document not found.'], 'documents');
        }

        $details['documents'] = $docs;
        $case->customer_details = $details;
        $case->save();

        return $this->ajaxOk($mandatory ? 'Document marked required.' : 'Document marked optional.', 'documents');
    }

    public function verifyDocument(Request $request, GoalLoanCase $case)
    {
        // Authorized reviewer: BM allocation or edit workspace (permission-based, not title).
        $user = auth()->user();
        if (!$user->hasCrmPermission('bm_allocation_guard') && !$user->hasCrmPermission('edit_case_workspace_guard')) {
            abort(403, 'Unauthorized action.');
        }
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'documents')) {
            return $redirect;
        }

        $data = $request->validate([
            'key' => 'required|string|max:60',
            'party' => 'nullable|string|max:40',
            'action' => 'required|in:Verified,Rejected',
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        if ($data['action'] === 'Rejected' && empty(trim((string) ($data['rejection_reason'] ?? '')))) {
            return $this->ajaxFail(['rejection_reason' => 'Rejection reason is mandatory.'], 'documents');
        }

        // Only BM (or users with bm_allocation) can verify/reject — SM may upload only.
        if ($data['action'] === 'Verified' && !$user->hasCrmPermission('bm_allocation_guard') && !$user->hasCrmPermission('pms_verification_guard')) {
            // Allow Super Admin style: if they have both edit + view they can still verify when granted bm or pms.
            if (!$user->hasCrmPermission('manage_permissions_guard')) {
                return $this->ajaxFail(['action' => 'You are not authorized to verify documents.'], 'documents');
            }
        }

        $details = is_array($case->customer_details) ? $case->customer_details : [];
        $docs = array_values($details['documents'] ?? []);
        $party = $data['party'] ?? 'Applicant';
        $updated = false;
        foreach ($docs as &$doc) {
            if (($doc['key'] ?? '') === $data['key'] && ($doc['party'] ?? 'Applicant') === $party) {
                $from = $doc['status'] ?? 'Pending';
                $doc['status'] = $data['action'];
                $doc['reviewer'] = $user->name;
                $doc['reviewed_at'] = now()->toDateTimeString();
                $doc['rejection_reason'] = $data['action'] === 'Rejected' ? $data['rejection_reason'] : null;
                $updated = true;
                GoalCaseAudit::record($case, 'document', 'Document '.$data['action'], $user, [
                    'from' => $from,
                    'to' => $data['action'],
                    'body' => $doc['label'] ?? $data['key'],
                ]);
                break;
            }
        }
        unset($doc);

        if (!$updated) {
            return $this->ajaxFail(['key' => 'Document not found.'], 'documents');
        }

        $details['documents'] = $docs;
        $case->customer_details = $details;
        $case->save();

        return $this->ajaxOk('Document '.$data['action'].'.', 'documents');
    }

    /**
     * After PMS reject: resubmit to PMS so they can mail the empty Excel template again.
     * Bank-reply fields are not collected from the user — bank fills the Excel.
     */
    public function updateMailToBankPack(Request $request, GoalBankApplication $application)
    {
        $case = $application->loanCase;
        $this->assertCaseInScope($case);
        $case->loadMissing('pmsItems', 'owner');

        if (! $case->hasPmsRejected()) {
            return $this->ajaxFail(['pms' => 'Resubmit is only allowed after a PMS bank reject.'], 'banking');
        }

        $user = auth()->user();
        $isOwner = (int) ($case->owner_id ?? 0) === (int) $user->id;
        $canBanking = $this->userCanEditCaseBanking($case, $user);
        $canOverride = $user->hasCrmPermission('manage_permissions_guard');
        if (! $isOwner && ! $canBanking && ! $canOverride) {
            abort(403, 'Only the case Sales owner or a Banking editor (BM) can resubmit to PMS.');
        }

        $data = $request->validate([
            'resubmit' => 'nullable|boolean',
            'pms_item_id' => 'nullable|integer',
        ]);

        if (! $request->boolean('resubmit')) {
            return $this->ajaxFail(['pms' => 'Nothing to save — bank reply fields are filled by the bank in Excel.'], 'banking');
        }

        $itemId = (int) ($data['pms_item_id'] ?? 0);
        $item = $case->pmsItems->first(
            fn ($p) => (int) $p->id === $itemId && $p->status === 'Rejected'
        ) ?: $case->pmsItems->first(fn ($p) => $p->status === 'Rejected');

        if (! $item) {
            return $this->ajaxFail(['pms' => 'No rejected PMS item found to resubmit.'], 'banking');
        }

        try {
            app(GoalPmsQueueService::class)->resubmitToPms($item, $user);
        } catch (Throwable $e) {
            return $this->ajaxFail(['pms' => $e->getMessage()], 'banking');
        }

        GoalCaseAudit::record($case, 'disbursement', 'Resubmitted to PMS after bank reject', $user, [
            'related_type' => GoalBankApplication::class,
            'related_id' => $application->id,
            'meta' => ['pms_item_id' => $item->id],
        ]);

        return $this->ajaxOk('Resubmitted to PMS. PMS will review and mail the empty Excel template again.', 'banking', true);
    }

    /**
     * Sales owner or BM with banking edit: resubmit a Rejected PMS item after correcting Banking fields.
     */
    public function resubmitPms(Request $request, GoalPmsItem $item, GoalPmsQueueService $pms)
    {
        $item->loadMissing('loanCase.owner');
        $case = $item->loanCase;
        if (! $case) {
            return $this->ajaxFail(['pms' => 'No loan case linked to this PMS item.'], 'banking');
        }

        $this->assertCaseInScope($case);

        $user = auth()->user();
        $isOwner = (int) ($case->owner_id ?? 0) === (int) $user->id;
        $canBanking = $this->userCanEditCaseBanking($case, $user);
        $canOverride = $user->hasCrmPermission('manage_permissions_guard');
        if (! $isOwner && ! $canBanking && ! $canOverride) {
            abort(403, 'Only the case Sales owner or a Banking editor (BM) can resubmit to PMS.');
        }

        try {
            $pms->resubmitToPms($item, $user);
        } catch (Throwable $e) {
            return $this->ajaxFail(['pms' => $e->getMessage()], 'banking');
        }

        return $this->ajaxOk('Resubmitted to PMS. PMS will review and mail the banker again.', 'banking', true, [
            'redirect' => route('goal.cases.show', ['case' => $case, 'tab' => 'banking']),
        ]);
    }

    public function transferPms(Request $request, GoalLoanCase $case)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $this->assertCaseInScope($case);

        if ($case->status !== 'Disbursed') {
            return $this->ajaxFail(['pms' => 'Only Disbursed cases are eligible for PMS transfer.'], 'overview');
        }

        $verified = $case->disbursements()->whereNotNull('verified_at')->exists();
        if (!$verified) {
            return $this->ajaxFail(['pms' => 'Verified disbursement required before PMS transfer.'], 'overview');
        }

        $pending = $case->pmsItems()
            ->whereIn('status', ['Pending', 'Pending Verification', 'In Progress'])
            ->first();
        if ($pending) {
            $pending->status = 'Verified';
            $pending->verified_by = auth()->id();
            $pending->verified_at = now();
            $pending->save();
        }

        $case->status = 'PMS';
        $case->save();

        GoalCaseAudit::record($case, 'status', 'Transferred to PMS', auth()->user(), [
            'from' => 'Disbursed',
            'to' => 'PMS',
        ]);

        if ($this->wantsAjaxResponse($request)) {
            return $this->ajaxOk('Case '.$case->case_no.' transferred to PMS.', 'overview', true, [
                'redirect' => route('goal.pms.index'),
            ]);
        }

        return redirect()
            ->route('goal.pms.index')
            ->with('success', 'Case '.$case->case_no.' transferred to PMS.');
    }

    /**
     * Save Equifax / credit-bureau on BM Reco — upload a file and/or enter bureau data.
     */
    public function uploadBmRecoEquifax(Request $request, GoalLoanCase $case)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'recommendation')) {
            return $redirect;
        }

        $data = $request->validate([
            'file' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
            'score' => 'nullable|string|max:80',
            'notes' => 'nullable|string|max:2000',
        ]);

        $score = trim((string) ($data['score'] ?? ''));
        $notes = trim((string) ($data['notes'] ?? ''));
        $file = $request->file('file');

        $bm = is_array($case->bm_reco) ? $case->bm_reco : [];
        $prev = is_array(data_get($bm, 'equifax')) ? data_get($bm, 'equifax') : [];
        $prevPath = $prev['path'] ?? null;

        if (! $file && $score === '' && $notes === '' && empty($prevPath)) {
            return $this->ajaxFail(
                ['file' => 'Upload an Equifax file or enter score / bureau data.'],
                'recommendation'
            );
        }

        $equifax = [
            'score' => $score !== '' ? $score : null,
            'notes' => $notes !== '' ? $notes : null,
            'path' => $prevPath,
            'file_name' => $prev['file_name'] ?? null,
            'mime' => $prev['mime'] ?? null,
            'size' => $prev['size'] ?? null,
            'uploaded_at' => $prev['uploaded_at'] ?? null,
            'uploaded_by' => $prev['uploaded_by'] ?? null,
            'uploaded_by_id' => $prev['uploaded_by_id'] ?? null,
            'received' => true,
            'recorded_at' => now()->toDateTimeString(),
            'recorded_by' => auth()->user()?->name,
            'recorded_by_id' => auth()->id(),
        ];

        if ($file) {
            $path = $file->store('goal/bm-reco/'.$case->id, 'local');
            if ($prevPath && $prevPath !== $path && Storage::disk('local')->exists($prevPath)) {
                Storage::disk('local')->delete($prevPath);
            }
            $equifax['path'] = $path;
            $equifax['file_name'] = $file->getClientOriginalName();
            $equifax['mime'] = $file->getClientMimeType();
            $equifax['size'] = $file->getSize();
            $equifax['uploaded_at'] = now()->toDateTimeString();
            $equifax['uploaded_by'] = auth()->user()?->name;
            $equifax['uploaded_by_id'] = auth()->id();
        }

        $bm['equifax'] = $equifax;
        $case->bm_reco = $bm;
        $case->save();

        $msg = $file
            ? 'Equifax report saved.'
            : 'Equifax / bureau data saved.';
        GoalCaseAudit::record($case, 'document', $msg.' (BM Reco)', auth()->user());

        return $this->ajaxOk($msg, 'recommendation');
    }

    public function downloadBmRecoEquifax(GoalLoanCase $case)
    {
        $this->requireGoalPermission('view_loan_cases_guard');
        $this->assertCaseInScope($case);

        $path = data_get($case->bm_reco, 'equifax.path');
        $name = data_get($case->bm_reco, 'equifax.file_name') ?: 'equifax-report.pdf';
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Equifax file not found.');
        }

        $mime = Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';

        return Storage::disk('local')->response($path, $name, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($name).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function removeBmRecoEquifax(GoalLoanCase $case)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'recommendation')) {
            return $redirect;
        }

        $bm = is_array($case->bm_reco) ? $case->bm_reco : [];
        $path = data_get($bm, 'equifax.path');
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
        unset($bm['equifax']);
        $case->bm_reco = $bm;
        $case->save();

        GoalCaseAudit::record($case, 'document', 'Equifax cleared from BM Reco', auth()->user());

        return $this->ajaxOk('Equifax cleared.', 'recommendation');
    }

    /**
     * Sales submits recommendation → BM review queue.
     */
    public function submitBmReco(Request $request, GoalLoanCase $case)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'recommendation')) {
            return $redirect;
        }

        if ($customerErrors = $this->recommendationBlockedByCustomer($case)) {
            return $customerErrors;
        }

        $prevBr = is_array($case->bm_reco) ? $case->bm_reco : [];
        $br = $prevBr;
        $status = $this->normalizeRecoStatus((string) ($br['approval_status'] ?? $br['status'] ?? 'Draft'));
        if (! in_array($status, ['Draft', 'Rejected'], true)) {
            return $this->ajaxFail([
                'bm_reco' => 'Recommendation is already '.$status.'.',
            ], 'recommendation');
        }

        // Allow submit to carry the currently selected bank (UI may not have been "Saved" yet).
        $postedBankId = trim((string) $request->input('bm_reco.bank_id', $request->input('bank_id', '')));
        $postedBankName = trim((string) $request->input('bm_reco.suggested_bank', $request->input('suggested_bank', '')));
        $postedBankCode = trim((string) $request->input('bm_reco.bank_code', $request->input('bank_code', '')));
        if ($postedBankId !== '') {
            $br['bank_id'] = $postedBankId;
        }
        if ($postedBankName !== '') {
            $br['suggested_bank'] = $postedBankName;
        }
        if ($postedBankCode !== '') {
            $br['bank_code'] = $postedBankCode;
        }
        $postedBranch = trim((string) $request->input('bm_reco.bank_branch', $request->input('bank_branch', '')));
        if ($postedBranch !== '') {
            $br['bank_branch'] = $postedBranch;
        }
        $postedBm = is_array($request->input('bm_reco')) ? $request->input('bm_reco') : [];
        foreach (['amount', 'recommended_amount', 'requirement', 'bank_code', 'bank_branch', 'banker_name', 'banker_contact', 'banker_mail', 'remarks'] as $amtKey) {
            if (! array_key_exists($amtKey, $postedBm)) {
                continue;
            }
            // Recommended Amount may be submitted empty; other fields keep previous when blank.
            if ($amtKey === 'recommended_amount' || filled($postedBm[$amtKey] ?? null)) {
                $br[$amtKey] = is_string($postedBm[$amtKey]) ? trim($postedBm[$amtKey]) : $postedBm[$amtKey];
            }
        }
        // Fill code/branch from bank master when missing.
        $bankId = (int) ($br['bank_id'] ?? 0);
        if ($bankId > 0) {
            $bank = \App\Models\GoalBank::query()->find($bankId);
            if ($bank) {
                if (! filled($br['suggested_bank'] ?? null)) {
                    $br['suggested_bank'] = (string) $bank->name;
                }
                if (! filled($br['bank_code'] ?? null) && filled($bank->code)) {
                    $br['bank_code'] = (string) $bank->code;
                }
                if (! filled($br['bank_branch'] ?? null) && filled($bank->branch)) {
                    $br['bank_branch'] = (string) $bank->branch;
                }
            }
        }
        if ($msg = $this->recommendedAmountExceedsRequired($br)) {
            return $this->ajaxFail([
                'bm_reco.recommended_amount' => $msg,
            ], 'recommendation');
        }

        // Suggested Bank is optional at submit — BM/Cluster can select it during review if empty.

        $user = auth()->user();
        $role = (int) ($user->crm_role_type ?? -1);
        $job = strtolower(trim((string) ($user->job_role ?? '')));
        $isSuper = $user->isSuperAdmin() || $user->hasCrmPermission('manage_permissions_guard');
        $isBm = $role === 8
            || in_array($job, ['bm', 'branch_manager'], true)
            || $user->hasCrmPermission('bm_allocation_guard');
        $isCluster = $role === 7 || $user->hasCrmPermission('approve_bm_reco_guard');
        $isCaseAssignee = (int) ($case->owner_id ?? 0) === (int) $user->id;

        // Sales assignee → BM (always, including after Cluster/BM reject).
        // BM → Cluster. Sales never skips BM on resubmit.
        $bmSubmittingToCluster = $isBm && ! $isCluster;
        $salesSubmittingToBm = ($isCaseAssignee || $isSuper) && ! $isBm && ! $isCluster;

        if (! $isSuper && ! $bmSubmittingToCluster && ! $salesSubmittingToBm) {
            return $this->ajaxFail([
                'bm_reco' => 'You are not allowed to submit this recommendation.',
            ], 'recommendation');
        }

        $sendToCluster = $bmSubmittingToCluster || ($isSuper && $isBm && ! $salesSubmittingToBm);

        // Stamp Bank Recommended by / date from bank select (or fill if still empty).
        $br = $this->stampBmRecoBankSelector($br, $prevBr, $status, $user);

        $br['submitted_at'] = now()->toDateTimeString();
        $br['submitted_by'] = (string) ($user->name ?? '');
        $br['submitted_by_id'] = (int) $user->id;
        if (! filled($br['date'] ?? null)) {
            $br['date'] = now()->format('d-m-Y');
        }

        // Keep prior rejection so BM (and Cluster) can see why it was sent back.
        if (
            filled($br['rejection_reason'] ?? null)
            || filled($br['rejected_by'] ?? null)
            || filled($br['rejected_stage'] ?? null)
        ) {
            $prior = [
                'reason' => $br['rejection_reason'] ?? null,
                'by' => $br['rejected_by'] ?? null,
                'by_id' => $br['rejected_by_id'] ?? null,
                'stage' => $br['rejected_stage'] ?? null,
                'at' => $br['rejected_at'] ?? null,
                'resubmitted_at' => now()->toDateTimeString(),
                'resubmitted_by' => (string) ($user->name ?? ''),
            ];
            $br['prior_rejection'] = $prior;
            $history = is_array($br['rejection_history'] ?? null) ? $br['rejection_history'] : [];
            $history[] = $prior;
            $br['rejection_history'] = $history;
        }

        unset(
            $br['rejection_reason'],
            $br['rejected_at'],
            $br['rejected_by'],
            $br['rejected_by_id'],
            $br['rejected_stage'],
            $br['approved_at'],
            $br['approved_by'],
            $br['approved_by_id']
        );

        if ($sendToCluster) {
            // BM submit — Cluster review. Sales can no longer submit once Pending Cluster.
            $br['approval_status'] = 'Pending Cluster';
            $br['status'] = 'Pending Cluster';
            if ($bmSubmittingToCluster || $isSuper) {
                $br['bm_reviewed_at'] = now()->toDateTimeString();
                $br['bm_reviewed_by'] = (string) ($user->name ?? '');
                $br['bm_reviewed_by_id'] = (int) $user->id;
            }
            $auditMsg = 'Recommendation submitted for Cluster review';
            $okMsg = 'Recommendation submitted for Cluster review.';
        } else {
            unset($br['bm_reviewed_at'], $br['bm_reviewed_by'], $br['bm_reviewed_by_id']);
            $br['approval_status'] = 'Pending BM';
            $br['status'] = 'Pending BM';
            $auditMsg = 'Recommendation resubmitted for BM review';
            if ($status !== 'Rejected') {
                $auditMsg = 'Recommendation submitted for BM review';
            }
            $okMsg = $status === 'Rejected'
                ? 'Recommendation resubmitted for BM review. Prior rejection details are visible to BM.'
                : 'Recommendation submitted for BM review.';
        }

        $case->bm_reco = $br;
        $case->save();

        GoalCaseAudit::record($case, 'bm_reco', $auditMsg, $user, [
            'by' => $br['by'],
            'suggested_bank' => $br['suggested_bank'] ?? null,
            'status' => $br['approval_status'] ?? null,
            'prior_rejection' => $br['prior_rejection'] ?? null,
        ]);

        return $this->ajaxOk($okMsg, 'recommendation');
    }

    /**
     * Two-step review: BM approve/reject → Cluster (final) approve/reject.
     * RD / MD are not part of this chain — Cluster is last.
     */
    public function reviewBmReco(Request $request, GoalLoanCase $case)
    {
        $user = auth()->user();
        $this->assertCaseInScope($case);
        if ($locked = $this->assertCaseWorkspaceUnlocked($case, 'recommendation')) {
            return $locked;
        }

        $data = $request->validate([
            'review_action' => 'required|in:Approved,Rejected',
            'rejection_reason' => 'nullable|string|max:500',
            'bm_reco' => 'nullable|array',
            'bm_reco.bank_id' => 'nullable|string|max:50',
            'bm_reco.suggested_bank' => 'nullable|string|max:150',
            'bm_reco.bank_code' => 'nullable|string|max:50',
            'bm_reco.bank_branch' => 'nullable|string|max:150',
            'bm_reco.banker_name' => 'nullable|string|max:150',
            'bm_reco.banker_contact' => 'nullable|string|max:20',
            'bm_reco.banker_mail' => 'nullable|email|max:150',
            'bm_reco.amount' => 'nullable|string|max:30',
            'bm_reco.recommended_amount' => 'nullable|string|max:30',
            'bm_reco.requirement' => 'nullable|string|max:100',
        ]);
        $reviewAction = (string) ($data['review_action'] ?? $request->input('action') ?? '');

        $prevBr = is_array($case->bm_reco) ? $case->bm_reco : [];
        $br = $prevBr;
        $status = $this->normalizeRecoStatus((string) ($br['approval_status'] ?? $br['status'] ?? 'Draft'));

        $role = (int) ($user->crm_role_type ?? -1);
        $job = strtolower(trim((string) ($user->job_role ?? '')));
        $isSuper = $user->isSuperAdmin() || $user->hasCrmPermission('manage_permissions_guard');
        $isBm = $role === 8 || in_array($job, ['bm', 'branch_manager'], true)
            || $user->hasCrmPermission('bm_allocation_guard');
        $isCluster = $role === 7 || $user->hasCrmPermission('approve_bm_reco_guard');

        $stage = null;
        if (in_array($status, ['Pending BM', 'Submitted'], true)) {
            $stage = 'bm';
            if (! $isBm && ! $isSuper) {
                abort(403, 'Only the Branch Manager can review this recommendation.');
            }
        } elseif ($status === 'Pending Cluster') {
            $stage = 'cluster';
            if (! $isCluster && ! $isSuper) {
                abort(403, 'Only the Cluster Head can give final approval.');
            }
        } elseif ($status === 'Draft' && ($isCluster || $isSuper)) {
            // BM never submitted — Cluster may fill and give final approval from Draft.
            $stage = 'cluster';
        } else {
            return $this->ajaxFail([
                'bm_reco' => 'This recommendation is not awaiting review ('.$status.').',
            ], 'recommendation');
        }

        // Reviewer may complete / correct bank + requirement fields before approve.
        $postedBm = is_array($request->input('bm_reco')) ? $request->input('bm_reco') : [];
        $coreKeys = [
            'bank_id', 'suggested_bank', 'bank_code', 'bank_branch',
            'banker_name', 'banker_contact', 'banker_mail',
            'amount', 'recommended_amount', 'requirement', 'remarks',
        ];
        foreach ($coreKeys as $key) {
            if (! array_key_exists($key, $postedBm)) {
                continue;
            }
            // Recommended Amount is optional and may be cleared; other blank posts keep previous.
            if ($key === 'recommended_amount' || filled($postedBm[$key] ?? null)) {
                $br[$key] = is_string($postedBm[$key]) ? trim($postedBm[$key]) : $postedBm[$key];
            }
        }

        // Stamp Bank Recommended by / date when bank selected/changed or still empty.
        $br = $this->stampBmRecoBankSelector($br, $prevBr, $status, $user);

        if ($reviewAction === 'Rejected' && ! filled(trim((string) ($data['rejection_reason'] ?? '')))) {
            return $this->ajaxFail([
                'rejection_reason' => 'Rejection reason is required.',
            ], 'recommendation');
        }

        if ($msg = $this->recommendedAmountExceedsRequired($br)) {
            return $this->ajaxFail([
                'bm_reco.recommended_amount' => $msg,
            ], 'recommendation');
        }

        if ($reviewAction === 'Approved') {
            if ($customerErrors = $this->recommendationBlockedByCustomer($case)) {
                return $customerErrors;
            }
            $missing = $this->missingBmRecoApprovalFields($br);
            if ($missing !== []) {
                return $this->ajaxFail([
                    'bm_reco' => 'Complete required fields before approving: '.implode(', ', $missing).'.',
                ], 'recommendation');
            }
        }

        $advanced = false;
        $bankAppCreated = false;
        $nextStatus = $status;

        if ($reviewAction === 'Rejected') {
            $br['approval_status'] = 'Rejected';
            $br['status'] = 'Rejected';
            $br['rejection_reason'] = trim((string) $data['rejection_reason']);
            $br['rejected_at'] = now()->toDateTimeString();
            $br['rejected_by'] = (string) ($user->name ?? '');
            $br['rejected_by_id'] = (int) $user->id;
            $br['rejected_stage'] = $stage;
            $nextStatus = 'Rejected';
        } elseif ($stage === 'bm') {
            // BM approve → send to Cluster (not final)
            $br['approval_status'] = 'Pending Cluster';
            $br['status'] = 'Pending Cluster';
            $br['bm_reviewed_at'] = now()->toDateTimeString();
            $br['bm_reviewed_by'] = (string) ($user->name ?? '');
            $br['bm_reviewed_by_id'] = (int) $user->id;
            unset($br['rejection_reason'], $br['rejected_at'], $br['rejected_by'], $br['rejected_by_id'], $br['rejected_stage']);
            $nextStatus = 'Pending Cluster';
        } else {
            // Cluster approve → final
            $br['approval_status'] = 'Approved';
            $br['status'] = 'Approved';
            $br['approved_at'] = now()->toDateTimeString();
            $br['approved_by'] = (string) ($user->name ?? '');
            $br['approved_by_id'] = (int) $user->id;
            unset($br['rejection_reason'], $br['rejected_at'], $br['rejected_by'], $br['rejected_by_id'], $br['rejected_stage']);
            $nextStatus = 'Approved';

            $case->bm_reco = $br;
            $bankAppCreated = $this->syncApprovedRecoToBanking($case, $br, $user);

            if ($case->status === 'Draft') {
                $detailsOk = filled($case->customer_name) && filled($case->product);
                if ($detailsOk) {
                    $gate = GoalWorkflow::validateCase('Draft', 'Ready for Login', [
                        'caseDetailsComplete' => true,
                        'bmRecoApproved' => true,
                    ]);
                    if ($gate['ok']) {
                        $case->status = 'Ready for Login';
                        $advanced = true;
                    }
                }
            }
        }

        $case->bm_reco = $br;
        if (filled($br['suggested_bank'] ?? null)) {
            $case->lender_name = (string) $br['suggested_bank'];
        }
        if (filled($br['requirement'] ?? null)) {
            $case->product = (string) $br['requirement'];
        }
        if ($reviewAction === 'Approved') {
            $this->syncBmRecoIntoBranchMis($case, $br);
        }
        $case->save();

        if ($reviewAction === 'Rejected') {
            $auditTitle = 'Recommendation rejected by '.($stage === 'bm' ? 'BM' : 'Cluster');
            if (filled($br['rejection_reason'] ?? null)) {
                $auditTitle .= ' — '.$br['rejection_reason'];
            }
            $msg = 'Recommendation rejected. Sales can revise and resubmit.';
            $tab = 'recommendation';
        } elseif ($stage === 'bm') {
            $auditTitle = 'BM approved recommendation — sent to Cluster';
            $msg = 'BM approved. Recommendation sent to Cluster for final approval.';
            $tab = 'recommendation';
        } else {
            $auditTitle = 'Cluster approved recommendation'
                .($advanced ? ' — case moved to Ready for Login' : '')
                .($bankAppCreated ? ' — bank application created' : '');
            $msg = 'Cluster approved recommendation.'
                .($bankAppCreated ? ' Bank details added under Banking.' : '')
                .($advanced ? ' Case is Ready for Login.' : '');
            $tab = 'banking';
        }

        GoalCaseAudit::record(
            $case,
            'bm_reco',
            $auditTitle,
            $user,
            [
                'body' => $reviewAction === 'Rejected' && filled($br['rejection_reason'] ?? null)
                    ? ('Reason: '.$br['rejection_reason'])
                    : null,
                'meta' => [
                    'action' => $reviewAction,
                    'stage' => $stage,
                    'next_status' => $nextStatus,
                    'rejection_reason' => $br['rejection_reason'] ?? null,
                    'rejected_by' => $br['rejected_by'] ?? null,
                    'bm_reviewed_by' => $br['bm_reviewed_by'] ?? null,
                    'approved_by' => $br['approved_by'] ?? null,
                    'case_status' => $case->status,
                    'suggested_bank' => $br['suggested_bank'] ?? null,
                ],
            ]
        );

        // Notify case assignee (SM/JSM/SSM) when BM or Cluster rejects.
        if ($reviewAction === 'Rejected' && $case->owner_id && (int) $case->owner_id !== (int) $user->id) {
            $stageLabel = $stage === 'bm' ? 'BM' : 'Cluster';
            $reason = trim((string) ($br['rejection_reason'] ?? ''));
            $body = $case->case_no.' · '.$case->customer_name
                .' — rejected by '.$stageLabel
                .($reason !== '' ? ' · Reason: '.$reason : '')
                .' · Revise and resubmit.';
            $this->notifyUser(
                User::query()->find($case->owner_id),
                'Recommendation rejected by '.$stageLabel,
                $body,
                route('goal.cases.show', ['case' => $case, 'tab' => 'recommendation']),
                'bm-reco-rejected-'.$case->id.'-'.$stage.'-'.now()->timestamp,
                'task',
                $case->case_no
            );
        }

        return $this->ajaxOk($msg, $tab);
    }

    /**
     * Block recommendation submit / approve when Customer tab required fields are incomplete.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse|null
     */
    protected function recommendationBlockedByCustomer(GoalLoanCase $case)
    {
        $errors = GoalCaseRequiredFields::validateCustomerDetails(
            GoalCaseRequiredFields::detailsForValidation($case)
        );
        if ($errors === []) {
            return null;
        }

        $labels = array_values($errors);
        $summary = count($labels) === 1
            ? $labels[0]
            : ('Complete required Customer fields first: '.implode(' ', array_slice($labels, 0, 5))
                .(count($labels) > 5 ? ' …' : ''));

        $payload = $errors;
        $payload['bm_reco'] = $summary;

        return $this->ajaxFail($payload, 'customer');
    }

    /**
     * Stamp "Bank Recommended by" / date to the user who selects or changes the bank.
     * Also fills when bank is present but by was never saved (direct submit/approve).
     *
     * @param  array<string, mixed>  $incoming
     * @param  array<string, mixed>  $previous
     * @return array<string, mixed>
     */
    protected function stampBmRecoBankSelector(array $incoming, array $previous, string $prevStatus, $authUser): array
    {
        $prevBy = trim((string) ($previous['by'] ?? $previous['recommended_by'] ?? ''));
        $prevById = (int) ($previous['by_user_id'] ?? 0);
        $prevDate = trim((string) ($previous['date'] ?? ''));
        $prevBankKey = strtolower(trim(
            (string) ($previous['bank_id'] ?? '').'|'.(string) ($previous['suggested_bank'] ?? '').'|'.(string) ($previous['bank_code'] ?? '')
        ));
        $nextBankKey = strtolower(trim(
            (string) ($incoming['bank_id'] ?? '').'|'.(string) ($incoming['suggested_bank'] ?? '').'|'.(string) ($incoming['bank_code'] ?? '')
        ));
        $hasBank = $nextBankKey !== '' && $nextBankKey !== '||';
        $bankChanged = $hasBank && $nextBankKey !== $prevBankKey;
        $firstSelect = $hasBank && ($prevBankKey === '' || $prevBankKey === '||');
        $missingSelector = $hasBank && $prevBy === '';

        if ($firstSelect || $bankChanged || $missingSelector) {
            $incoming['by'] = (string) ($authUser->name ?? '');
            $incoming['by_user_id'] = (int) ($authUser->id ?? 0);
            if ($firstSelect || $bankChanged || $prevDate === '') {
                $incoming['date'] = now()->format('d-m-Y');
            } elseif ($prevDate !== '') {
                $incoming['date'] = $prevDate;
            }

            return $incoming;
        }

        if ($prevBy !== '') {
            $incoming['by'] = $prevBy;
            if ($prevById > 0) {
                $incoming['by_user_id'] = $prevById;
            }
        }
        if ($prevDate !== '') {
            $incoming['date'] = $prevDate;
        }

        return $incoming;
    }

    /** Legacy "Submitted" = Pending BM. */
    protected function normalizeRecoStatus(string $status): string
    {
        $status = trim($status);
        if ($status === '' || $status === 'Submitted') {
            return $status === 'Submitted' ? 'Pending BM' : 'Draft';
        }

        return $status;
    }

    /**
     * Fields BM/Cluster must complete before approving a recommendation.
     *
     * @return list<string>
     */
    protected function missingBmRecoApprovalFields(array $br): array
    {
        $missing = [];
        if (! filled($br['suggested_bank'] ?? null) && ! filled($br['bank_id'] ?? null)) {
            $missing[] = 'Suggested Bank';
        }
        if (! filled($br['suggested_bank'] ?? null)) {
            $missing[] = 'Bank Name';
        }
        if (! filled($br['bank_code'] ?? null)) {
            $missing[] = 'Bank Code';
        }
        if (! filled($br['bank_branch'] ?? null)) {
            $missing[] = 'Bank Branch';
        }
        if (! filled($br['banker_name'] ?? null)) {
            $missing[] = 'Banker Name';
        }
        $contact = preg_replace('/\D+/', '', (string) ($br['banker_contact'] ?? '')) ?? '';
        if (strlen($contact) !== 10) {
            $missing[] = 'Banker Contact';
        }
        if (! filled($br['banker_mail'] ?? null) || ! filter_var((string) $br['banker_mail'], FILTER_VALIDATE_EMAIL)) {
            $missing[] = 'Banker Mail';
        }
        $requiredAmt = \App\Helpers\MoneyFormatter::parseAmount($br['amount'] ?? $br['required_amount'] ?? null);
        if ($requiredAmt === null || (float) $requiredAmt <= 0) {
            $missing[] = 'Required Amount';
        }
        // Recommended Amount is optional; only validate ≤ Required when filled.
        $recommendedAmt = \App\Helpers\MoneyFormatter::parseAmount($br['recommended_amount'] ?? null);
        if (
            $recommendedAmt !== null
            && (float) $recommendedAmt > 0
            && $requiredAmt !== null
            && (float) $recommendedAmt > ((float) $requiredAmt + 0.009)
        ) {
            $missing[] = 'Recommended Amount (must be ≤ Required Amount)';
        }
        if (! filled($br['requirement'] ?? null)) {
            $missing[] = 'Product';
        }

        return $missing;
    }

    /**
     * Recommended amount must be ≤ required amount when both are present.
     */
    protected function recommendedAmountExceedsRequired(array $br): ?string
    {
        $requiredAmt = \App\Helpers\MoneyFormatter::parseAmount($br['amount'] ?? $br['required_amount'] ?? null);
        $recommendedAmt = \App\Helpers\MoneyFormatter::parseAmount($br['recommended_amount'] ?? null);
        if ($requiredAmt === null || $recommendedAmt === null) {
            return null;
        }
        if ((float) $recommendedAmt > ((float) $requiredAmt + 0.009)) {
            return 'Recommended amount must be less than or equal to required amount.';
        }

        return null;
    }

    /** Prefill Branch MIS / report pack from recommendation bank details. */
    protected function syncBmRecoIntoBranchMis(GoalLoanCase $case, array $br): void
    {
        $mis = is_array($case->branch_mis) ? $case->branch_mis : [];
        $map = [
            'bank_branch' => 'bank_branch',
            'banker_name' => 'banker_name',
            'banker_contact' => 'banker_contact',
            'banker_mail' => 'banker_email',
        ];
        foreach ($map as $from => $to) {
            if (filled($br[$from] ?? null)) {
                $mis[$to] = (string) $br[$from];
            }
        }
        if (filled($br['suggested_bank'] ?? null)) {
            $mis['bank_name'] = (string) $br['suggested_bank'];
        }
        if (filled($br['bank_code'] ?? null)) {
            $mis['bank_code'] = (string) $br['bank_code'];
        }
        $case->branch_mis = $mis;
    }

    /**
     * Push approved BM Reco bank details into Banking (case lender + application).
     */
    protected function syncApprovedRecoToBanking(GoalLoanCase $case, array $br, $user): bool
    {
        $lender = trim((string) ($br['suggested_bank'] ?? ''));
        if ($lender === '') {
            return false;
        }

        $case->lender_name = $lender;
        $amount = \App\Helpers\MoneyFormatter::parseAmount(
            $br['recommended_amount'] ?? $br['amount'] ?? $br['required_amount'] ?? $case->loan_amount
        );
        if ($amount === null) {
            $amount = \App\Helpers\MoneyFormatter::parseAmount($case->loan_amount);
        }
        $amount = $amount !== null ? round($amount, 2) : null;

        $notes = trim(implode("\n", array_filter([
            filled($br['bank_code'] ?? null) ? 'Bank code: '.$br['bank_code'] : null,
            filled($br['bank_branch'] ?? null) ? 'Bank branch: '.$br['bank_branch'] : null,
            filled($br['requirement'] ?? null) ? 'Requirement: '.$br['requirement'] : null,
            'Approved BM Recommendation by '.($br['approved_by'] ?? ($user->name ?? 'Authority')),
        ])));

        $existing = GoalBankApplication::query()
            ->where('goal_loan_case_id', $case->id)
            ->whereRaw('LOWER(lender_name) = ?', [mb_strtolower($lender)])
            ->first();

        if ($existing) {
            $existing->fill([
                'requested_amount' => $amount ?? $existing->requested_amount,
                'banker_name' => $br['banker_name'] ?? $existing->banker_name,
                'banker_contact' => $br['banker_contact'] ?? $existing->banker_contact,
                'banker_email' => $br['banker_mail'] ?? $existing->banker_email,
                'notes' => $notes !== '' ? $notes : $existing->notes,
            ])->save();

            return false;
        }

        GoalBankApplication::create([
            'goal_loan_case_id' => $case->id,
            'lender_name' => $lender,
            'login_date' => null,
            'status' => 'Ready for Login',
            'requested_amount' => $amount,
            'banker_name' => $br['banker_name'] ?? null,
            'banker_contact' => $br['banker_contact'] ?? null,
            'banker_email' => $br['banker_mail'] ?? null,
            'notes' => $notes !== '' ? $notes : null,
            'created_by' => $user->id ?? auth()->id(),
        ]);

        return true;
    }

    /**
     * Export BM Reco proposal brief as PDF (client BM Reco letter layout).
     */
    public function exportBmReco(GoalLoanCase $case)
    {
        $this->requireGoalPermission('view_loan_cases_guard');
        $this->assertCaseInScope($case);

        $case->loadMissing(['owner:id,name,mobile', 'orgUnit:id,name']);

        $stamp = now()->format('Ymd_His');
        $safeNo = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $case->case_no) ?: 'case';

        return MpdfDocument::fromView(
            'goal.cases.exports.bm-reco-pdf',
            [
                'case' => $case,
                'br' => is_array($case->bm_reco) ? $case->bm_reco : [],
                'col' => is_array($case->collateral) ? $case->collateral : [],
                'loans' => is_array($case->existing_loans) ? $case->existing_loans : [],
                'exportedAt' => now(),
            ],
            'BM-Reco_'.$safeNo.'_'.$stamp.'.pdf',
            true,
            'A4'
        );
    }

    /**
     * Keep Overview / Queries in sync with Legal|Technical|Credit stage query notes.
     */
    protected function syncStageNoteBankQuery(
        GoalLoanCase $case,
        GoalBankApplication $application,
        string $stage,
        string $note,
        bool $forceResolve = false
    ): void {
        $ref = 'BQ-S'.$application->id.'-'.Str::upper($stage);
        $query = GoalBankQuery::withTrashed()
            ->where('query_ref', $ref)
            ->first();

        if ($forceResolve || $note === '') {
            if ($query && ! $query->trashed() && $query->status !== 'Resolved') {
                $query->status = 'Resolved';
                $query->resolution_remarks = $forceResolve
                    ? ($application->stageLabel($stage).' marked completed')
                    : 'Stage query cleared';
                $query->resolved_by = auth()->id();
                $query->resolved_at = now();
                $query->save();
            }

            return;
        }

        $details = $application->stageLabel($stage).' ('.$application->lender_name.'): '.$note;
        $responsibleId = (int) ($case->owner_id ?: auth()->id());

        if (! $query) {
            GoalBankQuery::create([
                'query_ref' => $ref,
                'goal_loan_case_id' => $case->id,
                'goal_bank_application_id' => $application->id,
                'details' => $details,
                'responsible_user_id' => $responsibleId,
                'raised_at' => now(),
                'due_at' => now()->addDays(3)->toDateString(),
                'status' => 'Open',
                'blocks_processing' => true,
                'created_by' => auth()->id(),
            ]);

            return;
        }

        if ($query->trashed()) {
            $query->restore();
        }

        $query->details = $details;
        $query->responsible_user_id = $responsibleId ?: $query->responsible_user_id;
        $query->status = 'Open';
        $query->resolution_remarks = null;
        $query->resolved_by = null;
        $query->resolved_at = null;
        if (! $query->due_at) {
            $query->due_at = now()->addDays(3)->toDateString();
        }
        if (! $query->raised_at) {
            $query->raised_at = now();
        }
        $query->save();
    }

    protected function assertCaseInScope(GoalLoanCase $case): void
    {
        $scope = $this->scopedOrgIds();
        if ($scope !== [] && $case->goal_org_unit_id && !in_array((int) $case->goal_org_unit_id, array_map('intval', $scope), true)) {
            abort(403, 'Unauthorized action.');
        }
        $this->assertSalesOwnsCase($case);
    }

    protected function notifyUser(?User $user, string $title, string $message, string $url, string $eventKey, string $type = 'task', ?string $ref = null): void
    {
        GoalNotify::send($user, $title, $message, $url, $eventKey, $type, $ref, true);
    }

    /**
     * Notify Accounts, PMS assignee, and Cluster Head when disbursement is reported.
     *
     * @param  array<string, mixed>  $details
     */
    protected function notifyDisbursementReportRecipients(GoalLoanCase $case, GoalDisbursement $disbursement, array $details): void
    {
        $amountLabel = '₹ '.number_format((float) ($details['amount'] ?? $disbursement->amount), 0);
        $title = 'Disbursement reported';
        $body = ($case->case_no ?: 'Case').' — '.$amountLabel
            .' | Net ₹ '.number_format((float) ($details['net_revenue'] ?? 0), 0);
        $caseUrl = route('goal.cases.show', ['case' => $case, 'tab' => 'banking']);

        $orgIds = [];
        if ($case->goal_org_unit_id) {
            $org = \App\Models\GoalOrgUnit::find((int) $case->goal_org_unit_id);
            $orgIds = $org ? $org->descendantIds() : [(int) $case->goal_org_unit_id];
            // Include ancestors so Cluster Head above the branch is notified.
            $walk = $org;
            while ($walk && $walk->parent_id) {
                $orgIds[] = (int) $walk->parent_id;
                $walk = $walk->parent;
            }
            $orgIds = array_values(array_unique(array_map('intval', $orgIds)));
        }

        $recipients = collect();

        // Accounts (crm_role_type 14)
        $accountsQ = User::query()->where('crm_role_type', 14)->where('status', 1);
        if ($orgIds !== []) {
            $accountsQ->where(function ($q) use ($orgIds) {
                $q->whereIn('goal_org_unit_id', $orgIds)->orWhereNull('goal_org_unit_id');
            });
        }
        $recipients = $recipients->merge($accountsQ->limit(20)->get());

        // PMS assignee / role 13
        $disbursement->loadMissing('pmsItem');
        if ($disbursement->pmsItem?->assigned_to) {
            $pmsUser = User::find($disbursement->pmsItem->assigned_to);
            if ($pmsUser) {
                $recipients->push($pmsUser);
            }
        } else {
            $pmsQ = User::query()->where('crm_role_type', 13)->where('status', 1);
            if ($orgIds !== []) {
                $pmsQ->whereIn('goal_org_unit_id', $orgIds);
            }
            $recipients = $recipients->merge($pmsQ->limit(10)->get());
        }

        // Cluster Head (crm_role_type 7)
        $clusterQ = User::query()->where('crm_role_type', 7)->where('status', 1);
        if ($orgIds !== []) {
            $clusterQ->whereIn('goal_org_unit_id', $orgIds);
        }
        $recipients = $recipients->merge($clusterQ->limit(10)->get());

        $seen = [];
        foreach ($recipients as $user) {
            $id = (int) $user->id;
            if (isset($seen[$id]) || $id === (int) auth()->id()) {
                continue;
            }
            $seen[$id] = true;
            $url = $caseUrl;
            if ((int) $user->crm_role_type === 13 && $disbursement->pmsItem) {
                $url = route('goal.pms.show', $disbursement->pmsItem);
            } elseif ((int) $user->crm_role_type === 14) {
                $url = route('goal.accounts.index', ['q' => $case->case_no]);
            }
            $this->notifyUser(
                $user,
                $title,
                $body,
                $url,
                'disb-report-'.$disbursement->id.'-'.$id,
                'pd01',
                $case->case_no
            );
        }
    }
}
