<?php

namespace App\Http\Controllers\Goal;

use App\Exports\GoalPmsBankMailExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Goal\Concerns\AuthorizesGoal;
use App\Library\MpdfDocument;
use App\Models\GoalOrgUnit;
use App\Models\GoalPmsFollowup;
use App\Models\GoalPmsItem;
use App\Models\User;
use App\Services\Goal\GoalBranchMisService;
use App\Services\Goal\GoalPmsQueueService;
use App\Services\Goal\Pd01Service;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class GoalPmsController extends Controller
{
    use AuthorizesGoal;

    public function __construct(protected GoalPmsQueueService $pms) {}

    public function index(Request $request)
    {
        $this->requireGoalPermission('pms_verification_guard');

        $filters = $this->pms->validatedFilters($request);
        $base = $this->scopeByLoanCase(GoalPmsItem::query());
        $kpis = $this->pms->kpis(clone $base);
        $tabCounts = $this->pms->tabCounts(clone $base);

        $items = $this->pms->applyFilters(clone $base, $filters)
            ->with([
                'loanCase.orgUnit',
                'loanCase.bankApplications',
                'disbursement',
                'assignee',
                'followups' => fn ($q) => $q->whereNotIn('status', ['Completed', 'Cancelled'])->orderBy('scheduled_date'),
            ])
            ->paginate(20)
            ->withQueryString();

        $branches = $this->scopedBranches();
        $pmsUsers = $this->pmsUsers();
        $missingOrgScope = $this->scopedOrgIds() === [];

        $payload = compact(
            'items', 'kpis', 'tabCounts', 'filters', 'branches', 'pmsUsers', 'missingOrgScope'
        );

        if ($request->boolean('partial') || $request->ajax()) {
            return response()
                ->view('goal.pms.partials.queue_results', $payload)
                ->header('Cache-Control', 'no-store');
        }

        return view('goal.pms.index', $payload);
    }

    public function show(GoalPmsItem $item)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $this->assertItemInScope($item);

        $item->load([
            'loanCase.orgUnit',
            'loanCase.owner',
            'loanCase.disbursements',
            'loanCase.bankApplications',
            'disbursement.verifier',
            'assignee',
            'verifier',
            'bankMailSender',
            'bankReplyUploader',
            'verifications.verifier',
            'followups.assignee',
            'followups.completer',
            'assignmentHistory.newUser',
            'assignmentHistory.previousUser',
            'assignmentHistory.assigner',
            'activityLogs.user',
        ]);

        $workflow = $this->pms->workflowEvents($item);
        $pmsUsers = $this->pmsUsersForItem($item);
        $branches = $this->scopedBranches();
        $missingOrgScope = false;

        $bankMailHeadings = GoalBranchMisService::bankMailHeadings();
        $bankMailPairs = [];
        $bankerEmailDefault = '';
        $bankReplyCompare = [];
        if ($item->loanCase) {
            $case = $item->loanCase;
            $mis = is_array($case->branch_mis) ? $case->branch_mis : [];
            $br = is_array($case->bm_reco) ? $case->bm_reco : [];
            $candidates = [
                $mis['banker_mail'] ?? null,
                $mis['banker_email'] ?? null,
                $br['banker_mail'] ?? null,
                $br['banker_email'] ?? null,
            ];
            foreach (($case->bankApplications ?? collect())->sortByDesc('id') as $bankApp) {
                $candidates[] = $bankApp->banker_email ?? null;
            }
            foreach ($candidates as $cand) {
                $v = trim((string) $cand);
                if ($v !== '') {
                    $bankerEmailDefault = $v;
                    break;
                }
            }
            foreach ($bankMailHeadings as $label) {
                $bankMailPairs[] = ['label' => $label, 'value' => ''];
            }
            if ($item->hasBankReply()) {
                $bankReplyCompare = $this->pms->bankReplyComparison($item);
            }
        }

        $processingStep = $item->processingStep();
        $defaultMailBody = $this->pms->defaultBankMailBody($item);
        $mailCustomerSnapshot = $this->pms->bankMailCustomerSnapshot($item);

        return view('goal.pms.show', compact(
            'item',
            'workflow',
            'pmsUsers',
            'branches',
            'missingOrgScope',
            'bankMailHeadings',
            'bankMailPairs',
            'bankerEmailDefault',
            'bankReplyCompare',
            'processingStep',
            'defaultMailBody',
            'mailCustomerSnapshot'
        ));
    }

    /**
     * PMS Mail-to-Bank pack — sheet-parity CSV / Excel for one case.
     */
    public function exportBankMail(Request $request, GoalPmsItem $item): StreamedResponse|BinaryFileResponse|\Illuminate\Http\RedirectResponse
    {
        $this->requireGoalPermission('pms_verification_guard');
        $this->assertItemInScope($item);

        $item->loadMissing(['loanCase.orgUnit', 'loanCase.owner', 'loanCase.disbursements']);
        if (! $item->loanCase) {
            return back()->with('error', 'No loan case linked to this PMS item.');
        }

        $pairs = app(GoalBranchMisService::class)->bankMailVerticalPairs($item->loanCase);
        $stamp = now()->format('Ymd-His');
        $caseNo = preg_replace('/[^A-Za-z0-9\-]+/', '-', (string) ($item->loanCase->case_no ?: 'case'));
        $format = strtolower((string) $request->input('format', 'xlsx'));
        if (! in_array($format, ['csv', 'xlsx', 'excel'], true)) {
            $format = 'xlsx';
        }
        if ($format === 'excel') {
            $format = 'xlsx';
        }

        if ($format === 'xlsx') {
            return Excel::download(
                new GoalPmsBankMailExport($item->loanCase),
                'pms-mail-to-bank-'.$caseNo.'-'.$stamp.'.xlsx',
                ExcelWriter::XLSX
            );
        }

        return response()->streamDownload(function () use ($pairs) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($pairs as $pair) {
                fputcsv($out, $pair);
            }
            fclose($out);
        }, 'pms-mail-to-bank-'.$caseNo.'-'.$stamp.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function export(Request $request): StreamedResponse|\Illuminate\Http\Response
    {
        $this->requireGoalPermission('pms_verification_guard');

        $filters = $this->pms->validatedFilters($request);
        $format = $filters['format'] ?? 'csv';
        $rows = $this->pms->applyFilters($this->scopeByLoanCase(GoalPmsItem::query()), $filters)
            ->with(['loanCase.orgUnit', 'disbursement', 'assignee'])
            ->limit(5000)
            ->get();

        if ($format === 'pdf') {
            $html = view('goal.pms.export-pdf', [
                'rows' => $rows,
                'generatedAt' => now(),
            ])->render();

            return response(MpdfDocument::binary($html), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="pms-queue-'.now()->format('Ymd-His').'.pdf"',
            ]);
        }

        $filename = 'pms-queue-'.now()->format('Ymd-His').'.'.$format;
        $delimiter = $format === 'xlsx' ? ',' : ',';

        return response()->streamDownload(function () use ($rows, $delimiter) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Case Reference', 'Customer', 'Product', 'Branch', 'Disbursement Date',
                'Disbursed Amount', 'PMS Status', 'Assigned PMS User', 'Next Follow-up',
            ], $delimiter);
            foreach ($rows as $item) {
                fputcsv($out, [
                    $item->loanCase?->case_no,
                    $item->loanCase?->customer_name,
                    $item->loanCase?->product,
                    $item->loanCase?->orgUnit?->name,
                    optional($item->disbursement?->disbursed_on)->format('Y-m-d'),
                    $item->disbursement?->amount,
                    $item->statusLabel(),
                    $item->assignee?->name,
                    optional($item->follow_up_at)->format('Y-m-d H:i'),
                ], $delimiter);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function start(GoalPmsItem $item)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $this->assertItemInScope($item);

        try {
            $this->pms->startVerification($item, auth()->user());
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Verification started.');
    }

    public function mailBanker(Request $request, GoalPmsItem $item)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $this->assertItemInScope($item);

        $data = $request->validate([
            'to' => 'required|email|max:255',
            'cc' => 'nullable|string|max:500',
            'subject' => 'nullable|string|max:255',
            'body' => 'nullable|string|max:4000',
        ], [
            'to.required' => 'Banker email (To) is required.',
            'to.email' => 'Enter a valid banker email address.',
        ]);

        try {
            $this->pms->mailBanker($item, auth()->user(), $data);
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Excel mailed to banker. Status set to Awaiting Bank Reply.');
    }

    public function uploadBankReply(Request $request, GoalPmsItem $item)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $this->assertItemInScope($item);

        $data = $request->validate([
            'bank_reply_file' => 'required|file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xlsx,xls,csv|max:10240',
            'bank_reply_message' => 'nullable|string|max:4000',
            'received_at' => 'nullable|date',
        ], [
            'bank_reply_file.required' => 'Upload the bank reply proof (screenshot or file).',
            'bank_reply_file.mimes' => 'Upload an image (JPG, PNG, WEBP), PDF, Word or Excel file.',
            'bank_reply_file.max' => 'The proof file must be 10 MB or smaller.',
        ]);

        try {
            $this->pms->recordBankReply($item, auth()->user(), $data['bank_reply_file'], [
                'message' => $data['bank_reply_message'] ?? null,
                'received_at' => $data['received_at'] ?? null,
            ]);
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bank reply proof uploaded. Review & Verify is now available. Approval is still required.');
    }

    /** Streams the bank reply proof inline for preview; ?download=1 forces a download. */
    public function downloadBankReply(Request $request, GoalPmsItem $item)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $this->assertItemInScope($item);

        $path = (string) ($item->bank_reply_path ?? '');
        if ($path === '' || ! \Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            return back()->with('error', 'Bank reply file not found.');
        }

        $name = (string) ($item->bank_reply_file_name ?: basename($path));
        $mime = \Illuminate\Support\Facades\Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';

        return \Illuminate\Support\Facades\Storage::disk('local')->response($path, $name, [
            'Content-Type' => $mime,
        ], $request->boolean('download') ? 'attachment' : 'inline');
    }

    public function verify(Request $request, GoalPmsItem $item, Pd01Service $pd01)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $this->assertItemInScope($item);

        $data = $request->validate([
            'verification_result' => 'required|in:Verified,Rejected',
            'verification_remarks' => [
                Rule::requiredIf(fn () => $request->input('verification_result') === 'Rejected'),
                'nullable',
                'string',
                'max:2000',
            ],
            'notes' => 'nullable|string|max:2000',
            'follow_up_at' => 'nullable|date',
            'activity_type' => 'nullable|in:portfolio,follow_up,repeat_opportunity,branch_referral',
            'referral_org_unit_id' => [
                'nullable',
                'required_if:activity_type,branch_referral',
                Rule::in($this->scopedBranchIds()),
            ],
            'reject_attachment' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xlsx,xls',
        ], [
            'verification_remarks.required' => 'Reject reason is required when result is Rejected.',
            'referral_org_unit_id.required_if' => 'Select a referral branch for branch referral activity.',
            'referral_org_unit_id.in' => 'Selected referral branch is outside your organizational scope.',
        ]);

        if ($request->hasFile('reject_attachment')) {
            $file = $request->file('reject_attachment');
            $path = $file->storeAs(
                'goal/pms/'.$item->id.'/reject',
                'reject-'.now()->format('Ymd-His').'.'.$file->getClientOriginalExtension(),
                'local'
            );
            $data['bank_reject_attachment_path'] = $path;
            $data['bank_reject_attachment_name'] = $file->getClientOriginalName();
        }

        try {
            $this->pms->completeVerification($item, auth()->user(), $data, $pd01);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $result = $data['verification_result'];

        return back()->with(
            'success',
            $result === 'Rejected'
                ? 'Marked Rejected. Sales owner and BM have been notified.'
                : 'PMS approved — Accounts notified via payout eligibility.'
        );
    }

    public function reassign(Request $request, GoalPmsItem $item)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $this->assertItemInScope($item);

        $allowedIds = $this->pmsUserIdsForItem($item);
        $data = $request->validate([
            'assigned_to' => ['required', 'integer', Rule::in($allowedIds)],
            'reassignment_reason' => 'nullable|string|max:500',
        ], [
            'assigned_to.in' => 'Assignee must be a PMS user within your organizational scope.',
        ]);

        $this->pms->reassign($item, auth()->user(), (int) $data['assigned_to'], $data['reassignment_reason'] ?? null);

        return back()->with('success', 'Case reassigned.');
    }

    public function storeFollowup(Request $request, GoalPmsItem $item)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $this->assertItemInScope($item);

        $allowedIds = $this->pmsUserIdsForItem($item);
        $data = $request->validate([
            'followup_type' => 'required|in:'.implode(',', array_keys(GoalPmsFollowup::TYPES)),
            'subject' => 'required|string|max:180',
            'description' => 'nullable|string|max:2000',
            'scheduled_date' => 'required|date|after_or_equal:today',
            'scheduled_time' => 'nullable|date_format:H:i',
            'assigned_to' => ['nullable', 'integer', Rule::in($allowedIds)],
            'priority' => 'nullable|in:Low,Medium,High',
        ], [
            'subject.required' => 'Follow-up subject is required.',
            'scheduled_date.required' => 'Follow-up date is required.',
            'scheduled_date.after_or_equal' => 'Follow-up date cannot be in the past.',
            'assigned_to.in' => 'Follow-up owner must be a PMS user within your organizational scope.',
        ]);

        $this->pms->createFollowup($item, auth()->user(), $data);

        return back()->with('success', 'Follow-up scheduled.')->withFragment('followups');
    }

    public function updateFollowup(Request $request, GoalPmsFollowup $followup)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $followup->loadMissing('pmsItem.loanCase');
        $this->assertItemInScope($followup->pmsItem);

        $allowedIds = $this->pmsUserIdsForItem($followup->pmsItem);
        $data = $request->validate([
            'followup_type' => 'required|in:'.implode(',', array_keys(GoalPmsFollowup::TYPES)),
            'subject' => 'required|string|max:180',
            'description' => 'nullable|string|max:2000',
            'scheduled_date' => 'required|date',
            'scheduled_time' => 'nullable|date_format:H:i',
            'assigned_to' => ['nullable', 'integer', Rule::in($allowedIds)],
            'priority' => 'nullable|in:Low,Medium,High',
        ], [
            'subject.required' => 'Follow-up subject is required.',
            'scheduled_date.required' => 'Follow-up date is required.',
            'assigned_to.in' => 'Follow-up owner must be a PMS user within your organizational scope.',
        ]);

        try {
            $this->pms->updateFollowup($followup, auth()->user(), $data);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage())->withFragment('followups');
        }

        return back()->with('success', 'Follow-up updated.')->withFragment('followups');
    }

    public function destroyFollowup(GoalPmsFollowup $followup)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $followup->loadMissing('pmsItem.loanCase');
        $this->assertItemInScope($followup->pmsItem);

        $this->pms->deleteFollowup($followup, auth()->user());

        return back()->with('success', 'Follow-up deleted.')->withFragment('followups');
    }

    public function completeFollowup(Request $request, GoalPmsFollowup $followup)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $followup->loadMissing('pmsItem.loanCase');
        $this->assertItemInScope($followup->pmsItem);

        $data = $request->validate([
            'completion_remarks' => 'nullable|string|max:2000',
        ]);

        $this->pms->completeFollowup($followup, auth()->user(), $data['completion_remarks'] ?? null);

        return back()->with('success', 'Follow-up completed.')->withFragment('followups');
    }

    public function cancelFollowup(Request $request, GoalPmsFollowup $followup)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $followup->loadMissing('pmsItem.loanCase');
        $this->assertItemInScope($followup->pmsItem);

        $data = $request->validate([
            'completion_remarks' => 'nullable|string|max:2000',
        ]);

        $this->pms->cancelFollowup($followup, auth()->user(), $data['completion_remarks'] ?? null);

        return back()->with('success', 'Follow-up cancelled.')->withFragment('followups');
    }

    public function rescheduleFollowup(Request $request, GoalPmsFollowup $followup)
    {
        $this->requireGoalPermission('pms_verification_guard');
        $followup->loadMissing('pmsItem.loanCase');
        $this->assertItemInScope($followup->pmsItem);

        $data = $request->validate([
            'scheduled_date' => 'required|date|after_or_equal:today',
            'scheduled_time' => 'nullable|date_format:H:i',
        ], [
            'scheduled_date.after_or_equal' => 'Reschedule date cannot be in the past.',
        ]);

        $this->pms->rescheduleFollowup(
            $followup,
            auth()->user(),
            $data['scheduled_date'],
            $data['scheduled_time'] ?? null
        );

        return back()->with('success', 'Follow-up rescheduled.')->withFragment('followups');
    }

    /**
     * Active PMS-role users visible within the actor's org scope.
     * Super Admin / MD / CEO see all PMS users; others only overlapping org units.
     */
    protected function pmsUsers(): Collection
    {
        $query = User::query()
            ->where('crm_role_type', 13)
            ->where('status', 1)
            ->orderBy('name')
            ->limit(200);

        if (! $this->isGlobalOrgViewer()) {
            $scope = array_map('intval', $this->scopedOrgIds());
            if ($scope === []) {
                return collect();
            }
            $query->whereIn('goal_org_unit_id', $scope);
        }

        return $query->get(['id', 'name', 'goal_org_unit_id']);
    }

    /**
     * Assignees for a specific PMS item: scoped PMS users + current assignee (if any).
     */
    protected function pmsUsersForItem(GoalPmsItem $item): Collection
    {
        $users = $this->pmsUsers();
        $currentId = (int) ($item->assigned_to ?? 0);
        if ($currentId > 0 && ! $users->contains(fn ($u) => (int) $u->id === $currentId)) {
            $current = User::query()
                ->where('id', $currentId)
                ->where('crm_role_type', 13)
                ->first(['id', 'name', 'goal_org_unit_id']);
            if ($current) {
                $users = $users->prepend($current)->unique('id')->values();
            }
        }

        return $users;
    }

    protected function pmsUserIds(): array
    {
        return $this->pmsUsers()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    protected function pmsUserIdsForItem(GoalPmsItem $item): array
    {
        return $this->pmsUsersForItem($item)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    protected function scopedBranches(): Collection
    {
        $query = GoalOrgUnit::query()->ofType('branch')->active()->orderBy('name');

        if (! $this->isGlobalOrgViewer()) {
            $scope = array_map('intval', $this->scopedOrgIds());
            if ($scope === []) {
                return collect();
            }
            $query->whereIn('id', $scope);
        }

        return $query->get(['id', 'name']);
    }

    protected function scopedBranchIds(): array
    {
        return $this->scopedBranches()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    protected function isGlobalOrgViewer(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin() || in_array((int) ($user->crm_role_type ?? -1), [1, 4, 5], true);
    }

    private function assertItemInScope(?GoalPmsItem $item): void
    {
        if (! $item) {
            abort(404);
        }
        $item->loadMissing('loanCase');
        $scope = array_map('intval', $this->scopedOrgIds());
        $orgId = (int) ($item->loanCase?->goal_org_unit_id ?? 0);
        if ($scope === [] || ! $orgId || ! in_array($orgId, $scope, true)) {
            abort(403, 'Unauthorized action.');
        }
    }
}
