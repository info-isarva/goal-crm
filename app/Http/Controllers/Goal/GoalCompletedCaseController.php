<?php

namespace App\Http\Controllers\Goal;

use App\Exports\GoalMultiSheetExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Goal\Concerns\AuthorizesGoal;
use App\Library\MpdfDocument;
use App\Models\GoalAccountsItem;
use App\Models\GoalAccountsPayinReceipt;
use App\Models\GoalBankApplication;
use App\Models\GoalBankQuery;
use App\Models\GoalLoanCase;
use App\Models\GoalPmsItem;
use App\Models\GoalOrgUnit;
use App\Models\GoalPayoutReceipt;
use App\Models\GoalSanction;
use App\Models\Product;
use App\Models\User;
use App\Services\Goal\GoalAccountsWorkspaceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class GoalCompletedCaseController extends Controller
{
    use AuthorizesGoal;

    public function index(Request $request)
    {
        $this->requireCompletedAccess();

        $request->validate([
            'q' => 'nullable|string|max:150',
            'branch' => 'nullable|integer',
            'product' => 'nullable|string|max:100',
            'status' => 'nullable|string|max:80',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $scope = $this->scopedOrgIds();
        $baseQuery = GoalLoanCase::query()
            ->with([
                'owner:id,name,job_role,crm_role_type,reports_to_user_id,goal_org_unit_id',
                'orgUnit:id,name',
                'lead:id,ref_no,status,assigned_to',
                'pmsItems:id,goal_loan_case_id,status',
                'accountsItems.payout',
                'payouts',
            ])
            ->journeyCompleted();

        if ($scope !== []) {
            $baseQuery->whereIn('goal_org_unit_id', $scope);
        }
        $this->restrictCasesToAssigneeIfSales($baseQuery);

        $kpiBase = GoalLoanCase::query()->journeyCompleted();
        if ($scope !== []) {
            $kpiBase->whereIn('goal_org_unit_id', $scope);
        }
        $this->restrictCasesToAssigneeIfSales($kpiBase);

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $baseQuery->where(function ($inner) use ($q) {
                $inner->where('case_no', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }
        if ($request->filled('branch')) {
            $baseQuery->where('goal_org_unit_id', (int) $request->input('branch'));
        }
        if ($request->filled('product')) {
            $baseQuery->where('product', $request->input('product'));
        }
        if ($request->filled('status')) {
            $status = (string) $request->input('status');
            if ($status === 'Case Completed') {
                $baseQuery->whereHas('payouts', fn ($p) => $p->where('status', 'Paid'));
            } elseif ($status === 'Payout Released') {
                $baseQuery->whereHas('accountsItems', fn ($a) => $a->where('payout_request_status', 'Released'))
                    ->whereDoesntHave('payouts', fn ($p) => $p->where('status', 'Paid'));
            }
        }
        if ($request->filled('date_from')) {
            $baseQuery->whereDate('updated_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $baseQuery->whereDate('updated_at', '<=', $request->input('date_to'));
        }

        $cases = $baseQuery->latest('updated_at')->paginate(25)->withQueryString();

        $resolvedBmIds = [];
        foreach ($cases as $case) {
            $resolvedBmIds[] = $this->resolveCaseBranchManagerId($case);
        }
        $resolvedBmIds = array_values(array_unique(array_filter($resolvedBmIds)));
        $branchManagersById = $resolvedBmIds === []
            ? collect()
            : User::query()->whereIn('id', $resolvedBmIds)->get(['id', 'name', 'job_role', 'crm_role_type'])->keyBy('id');
        $caseBranchManagerIds = [];
        foreach ($cases as $case) {
            $caseBranchManagerIds[$case->id] = $this->resolveCaseBranchManagerId($case);
        }

        $paidCount = (clone $kpiBase)->whereHas('payouts', fn ($p) => $p->where('status', 'Paid'))->count();
        $releasedOnly = (clone $kpiBase)
            ->whereHas('accountsItems', fn ($a) => $a->where('payout_request_status', 'Released'))
            ->whereDoesntHave('payouts', fn ($p) => $p->where('status', 'Paid'))
            ->count();

        return view('goal.completed-cases.index', [
            'cases' => $cases,
            'kpis' => [
                'total' => (clone $kpiBase)->count(),
                'released' => $releasedOnly,
                'paid' => $paidCount,
            ],
            'branches' => GoalOrgUnit::query()
                ->ofType('branch')
                ->active()
                ->when($scope !== [], fn ($q) => $q->whereIn('id', $scope))
                ->orderBy('name')
                ->get(),
            'products' => Product::query()
                ->where('product_status', 1)
                ->orderBy('product_name')
                ->get(['id', 'product_name']),
            'branchManagersById' => $branchManagersById,
            'caseBranchManagerIds' => $caseBranchManagerIds,
        ]);
    }

    public function show(GoalLoanCase $case)
    {
        $payload = $this->completedPayload($case);

        return view('goal.completed-cases.show', $payload);
    }

    public function download(Request $request, GoalLoanCase $case)
    {
        $payload = $this->completedPayload($case);
        $format = strtolower((string) $request->query('format', 'pdf'));
        $base = 'completed-case-'.$this->safeFilePart((string) $case->case_no);

        if (in_array($format, ['xlsx', 'excel'], true)) {
            return Excel::download(
                new GoalMultiSheetExport($this->excelSheets($payload)),
                $base.'.xlsx',
                ExcelWriter::XLSX
            );
        }

        $html = view('goal.completed-cases.pdf', $payload)->render();
        $binary = MpdfDocument::binary($html);
        $name = $base.'.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function document(Request $request, GoalLoanCase $case, string $kind, ?int $id = null)
    {
        $this->requireCompletedAccess();
        $this->assertCompletedCaseInScope($case);
        $case->loadMissing(['accountsItems.payout', 'payouts.receipts', 'sanctions', 'bankApplications']);

        $item = $case->latestAccountsItem();
        $asDownload = $request->boolean('download', true);

        if ($kind === 'bank-invoice' && $item?->bank_invoice_path && Storage::disk('local')->exists($item->bank_invoice_path)) {
            return $this->streamLocal($item->bank_invoice_path, basename($item->bank_invoice_path), $asDownload);
        }

        if ($kind === 'company-invoice' && $item) {
            $binary = app(GoalAccountsWorkspaceService::class)->companyInvoicePdfBinary($item);
            $name = ($item->company_invoice_number ?: 'company-invoice-'.$item->id).'.pdf';

            return response($binary, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => ($asDownload ? 'attachment' : 'inline').'; filename="'.$name.'"',
            ]);
        }

        if ($kind === 'payin-receipt' && $item && $id) {
            $receipt = GoalAccountsPayinReceipt::query()->findOrFail($id);
            if ((int) $receipt->goal_accounts_item_id !== (int) $item->id) {
                abort(404);
            }
            if (! $receipt->document_path || ! Storage::disk('local')->exists($receipt->document_path)) {
                abort(404);
            }

            return $this->streamLocal($receipt->document_path, basename($receipt->document_path), $asDownload);
        }

        if ($kind === 'payout-receipt' && $item && $id) {
            $item->loadMissing('payout');
            $receipt = GoalPayoutReceipt::query()->findOrFail($id);
            if (! $item->payout || (int) $receipt->goal_payout_id !== (int) $item->payout->id) {
                abort(404);
            }
            if (! $receipt->document_path || ! Storage::disk('local')->exists($receipt->document_path)) {
                abort(404);
            }

            return $this->streamLocal($receipt->document_path, basename($receipt->document_path), $asDownload);
        }

        if ($kind === 'sanction' && $id) {
            $sanction = GoalSanction::query()->where('goal_loan_case_id', $case->id)->findOrFail($id);
            if ($sanction->evidence_path && Storage::disk('public')->exists($sanction->evidence_path)) {
                return $this->streamDisk('public', $sanction->evidence_path, $sanction->evidence_name ?: basename($sanction->evidence_path), $asDownload);
            }
        }

        if ($kind === 'sanction-stage' && $id) {
            $application = GoalBankApplication::query()->where('goal_loan_case_id', $case->id)->findOrFail($id);
            $stages = $application->normalizedProcessStages();
            $path = (string) ($stages['sanction']['file_path'] ?? '');
            $name = (string) ($stages['sanction']['file_name'] ?? 'sanction.pdf');
            if ($path !== '' && Storage::disk('public')->exists($path)) {
                return $this->streamDisk('public', $path, $name, $asDownload);
            }
        }

        if ($kind === 'app-stage' && $id) {
            $stage = (string) $request->query('stage', '');
            if (! in_array($stage, GoalBankApplication::PROCESS_STAGES, true)) {
                abort(404);
            }
            $application = GoalBankApplication::query()->where('goal_loan_case_id', $case->id)->findOrFail($id);
            $stages = $application->normalizedProcessStages();
            $path = (string) ($stages[$stage]['file_path'] ?? '');
            $name = (string) ($stages[$stage]['file_name'] ?? basename($path));
            $disk = $this->diskForPath($path);
            if ($disk) {
                return $this->streamDisk($disk, $path, $name !== '' ? $name : basename($path), $asDownload);
            }
        }

        if ($kind === 'app-evidence' && $id) {
            $application = GoalBankApplication::query()->where('goal_loan_case_id', $case->id)->findOrFail($id);
            $path = (string) ($application->evidence_path ?? '');
            $disk = $this->diskForPath($path);
            if ($disk) {
                return $this->streamDisk($disk, $path, $application->evidence_name ?: basename($path), $asDownload);
            }
        }

        if ($kind === 'case-file' && $id !== null) {
            $docs = array_values(data_get($case->customer_details, 'documents', []) ?: []);
            $doc = $docs[$id] ?? null;
            if (is_array($doc)) {
                $path = (string) ($doc['path'] ?? $doc['storage_path'] ?? '');
                $disk = $this->diskForPath($path);
                if ($disk) {
                    $name = (string) ($doc['file_name'] ?? $doc['label'] ?? basename($path));

                    return $this->streamDisk($disk, $path, $name, $asDownload);
                }
            }
        }

        if ($kind === 'query-evidence' && $id) {
            $query = GoalBankQuery::query()->where('goal_loan_case_id', $case->id)->findOrFail($id);
            $path = (string) ($query->resolution_evidence_path ?? '');
            $disk = $this->diskForPath($path);
            if ($disk) {
                return $this->streamDisk($disk, $path, basename($path), $asDownload);
            }
        }

        if ($kind === 'pms-reply' && $id) {
            $item = GoalPmsItem::query()->where('goal_loan_case_id', $case->id)->findOrFail($id);
            $path = (string) ($item->bank_reply_path ?? '');
            if ($path !== '' && Storage::disk('local')->exists($path)) {
                return $this->streamLocal($path, $item->bank_reply_file_name ?: basename($path), $asDownload);
            }
        }

        if ($kind === 'report-document' && $item?->report_document_path && Storage::disk('local')->exists($item->report_document_path)) {
            return $this->streamLocal($item->report_document_path, basename($item->report_document_path), $asDownload);
        }

        abort(404, 'Document not found.');
    }

    protected function completedPayload(GoalLoanCase $case): array
    {
        $this->requireCompletedAccess();
        $this->assertCompletedCaseInScope($case);

        $case->loadMissing(['accountsItems.payout', 'payouts']);
        if (! $case->isJourneyCompleted()) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                redirect()
                    ->route('goal.cases.show', $case)
                    ->with('success', 'This case is still in progress. Opening the live workspace.')
            );
        }

        $case->load([
            'owner:id,name,job_role,crm_role_type,reports_to_user_id,mobile,goal_org_unit_id',
            'owner.crmRole:id,name',
            'orgUnit:id,name',
            'lead:id,ref_no,status,source,assigned_to,consent_recorded,loan_amount,product,disposition,follow_up_at,lead_type',
            'tasks' => fn ($q) => $q->with([
                'assignee:id,name,job_role,crm_role_type',
                'assignee.crmRole:id,name',
                'creator:id,name,job_role,crm_role_type',
                'creator.crmRole:id,name',
                'completer:id,name,job_role,crm_role_type',
                'completer.crmRole:id,name',
            ])->orderBy('due_at'),
            'disbursements' => fn ($q) => $q->with(['verifier:id,name,job_role,crm_role_type', 'verifier.crmRole:id,name'])->latest(),
            'pmsItems' => fn ($q) => $q->with([
                'verifier:id,name,job_role,crm_role_type',
                'verifier.crmRole:id,name',
                'followups.assignee:id,name,job_role,crm_role_type',
                'followups.assignee.crmRole:id,name',
                'followups.completer:id,name,job_role,crm_role_type',
                'followups.completer.crmRole:id,name',
            ]),
            'accountsItems.payout',
            'accountsItems.payoutRequester.crmRole:id,name',
            'accountsItems.payoutReleaser.crmRole:id,name',
            'accountsItems.bankInvoiceVerifier.crmRole:id,name',
            'accountsItems.companyInvoiceSender.crmRole:id,name',
            'accountsItems.payinReceipts',
            'payouts.receipts',
            'bankApplications' => fn ($q) => $q->latest(),
            'bankQueries' => fn ($q) => $q->with(['resolver:id,name', 'creator:id,name', 'responsible:id,name'])->orderBy('raised_at'),
            'sanctions' => fn ($q) => $q->latest(),
            'events' => fn ($q) => $q->with(['user:id,name,job_role,crm_role_type', 'user.crmRole:id,name'])->latest()->limit(100),
        ]);

        $progress = collect(app(GoalLoanCaseController::class)->caseProgressSteps($case))
            ->reject(fn ($step) => ($step['label'] ?? '') === 'Bank Query' || ($step['key'] ?? '') === 'bank-query')
            ->values()
            ->all();
        $accountsItem = $case->latestAccountsItem();
        $payout = $accountsItem?->payout ?: $case->payouts->sortByDesc('id')->first();

        return [
            'case' => $case,
            'progress' => $progress,
            'accountsItem' => $accountsItem,
            'payout' => $payout,
            'journeyRows' => $this->attachDrawer(
                $case,
                $this->buildJourneyRows($case, $progress, $accountsItem, $payout),
                $accountsItem,
                $payout
            ),
            'keyDocuments' => $this->buildKeyDocuments($case, $accountsItem, $payout),
            'snapshot' => $this->buildSnapshot($case, $accountsItem, $payout),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array{title: string, headings: list<string>, rows: list<array<int, mixed>>}>
     */
    protected function excelSheets(array $payload): array
    {
        $case = $payload['case'];
        $snapshot = $payload['snapshot'];
        $journeyRows = $payload['journeyRows'];
        $keyDocuments = $payload['keyDocuments'] ?? [];

        $summary = [
            ['Case Reference', $case->case_no],
            ['Customer', $case->customer_name ?: '—'],
            ['Product', $case->product ?: '—'],
            ['Loan Amount', $this->inr($case->loan_amount)],
            ['Branch', $case->orgUnit?->name ?: '—'],
            ['Status', $case->payoutIsPaid() ? 'Completed' : 'Payout Released'],
            ['Lead Ref', $snapshot['lead_ref'] ?? '—'],
            ['BM Reco', $snapshot['bm_reco'] ?? '—'],
            ['Sanction', $snapshot['sanction'] ?? '—'],
            ['Disbursed', $snapshot['disbursed'] ?? '—'],
            ['Pay-in', $snapshot['payin'] ?? '—'],
            ['Payout', $snapshot['payout'] ?? '—'],
            ['Payout Paid', $snapshot['payout_paid'] ?? '—'],
            ['Completed On', $snapshot['completed_on'] ?? '—'],
        ];

        $journey = [];
        $details = [];
        $followups = [];
        $documents = [];
        $activity = [];

        foreach ($journeyRows as $row) {
            $drawer = $row['drawer'] ?? [];
            $journey[] = [
                $row['title'] ?? '',
                $row['desc'] ?? '',
                ($row['status'] ?? '') === 'na' ? 'Not Applicable' : 'Completed',
                $this->when($row['at'] ?? null),
                $row['by'] ?? '—',
                $row['role'] ?? '',
                $drawer['turnaround'] ?? '—',
            ];

            foreach (($drawer['related'] ?? []) as $item) {
                $details[] = [
                    $row['title'] ?? '',
                    $item['label'] ?? '',
                    $item['value'] ?? '—',
                ];
            }
            if (! empty($drawer['remarks'])) {
                $details[] = [$row['title'] ?? '', 'Remarks', $drawer['remarks']];
            }

            foreach (($drawer['followups'] ?? []) as $followup) {
                $followups[] = [
                    $row['title'] ?? '',
                    $followup['title'] ?? '',
                    $followup['type'] ?? '',
                    $followup['status'] ?? '',
                    $followup['scheduled'] ?? '—',
                    trim(($followup['assigned'] ?? '—').(! empty($followup['role']) ? ' ('.$followup['role'].')' : '')),
                    $followup['completed_on'] ?? '—',
                    trim(($followup['completed_by'] ?? '—').(! empty($followup['completed_role']) ? ' ('.$followup['completed_role'].')' : '')),
                    $followup['notes'] ?? '',
                    $followup['location'] ?? '',
                ];
            }

            foreach (($drawer['documents'] ?? []) as $doc) {
                $documents[] = [
                    $row['title'] ?? '',
                    $doc['name'] ?? '',
                    $doc['uploaded_on'] ?? '—',
                    $doc['size'] ?? '—',
                ];
            }

            foreach (($drawer['timeline'] ?? []) as $event) {
                $activity[] = [
                    $row['title'] ?? '',
                    $event['action'] ?? '',
                    $event['by'] ?? '—',
                    $event['role'] ?? '',
                    $event['at'] ?? '—',
                    $event['note'] ?? '',
                ];
            }
        }

        if ($documents === []) {
            foreach ($keyDocuments as $doc) {
                $documents[] = ['Case', $doc['label'] ?? '', '—', '—'];
            }
        }

        return [
            [
                'title' => 'Summary',
                'headings' => ['Field', 'Value'],
                'rows' => $summary,
            ],
            [
                'title' => 'Journey',
                'headings' => ['Stage', 'Detail', 'Status', 'Completed', 'By', 'Role', 'Turnaround'],
                'rows' => $journey,
            ],
            [
                'title' => 'Stage Details',
                'headings' => ['Stage', 'Field', 'Value'],
                'rows' => $details !== [] ? $details : [['—', '—', 'No stage details recorded']],
            ],
            [
                'title' => 'Follow-ups',
                'headings' => ['Stage', 'Follow-up', 'Type', 'Status', 'Scheduled', 'Assigned', 'Completed On', 'Completed By', 'Notes', 'Location'],
                'rows' => $followups !== [] ? $followups : [['—', 'No follow-ups recorded', '', '', '', '', '', '', '', '']],
            ],
            [
                'title' => 'Documents',
                'headings' => ['Stage', 'Document', 'Uploaded', 'Size'],
                'rows' => $documents !== [] ? $documents : [['—', 'No documents recorded', '—', '—']],
            ],
            [
                'title' => 'Activity',
                'headings' => ['Stage', 'Action', 'By', 'Role', 'When', 'Note'],
                'rows' => $activity !== [] ? $activity : [['—', 'No activity recorded', '', '', '', '']],
            ],
        ];
    }

    protected function safeFilePart(string $value): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($value)) ?: 'case';

        return trim($clean, '-.') ?: 'case';
    }

    protected function buildJourneyRows(GoalLoanCase $case, array $progress, ?GoalAccountsItem $accountsItem, $payout): array
    {
        $stepAt = collect($progress)->keyBy('label');
        $events = $case->events;
        $lender = $case->lender_name ?: ($case->bankApplications->first()?->lender_name ?? 'the lender');
        $pms = $case->pmsItems->sortByDesc('id')->first();
        $disb = $case->disbursements->first(fn ($d) => filled($d->verified_at)) ?: $case->disbursements->first();
        $sanction = $case->sanctions->first();
        $paid = $case->payoutIsPaid();
        $released = (bool) $accountsItem?->payoutRequestReleased();

        $ownerActor = $this->actorPack($case->owner, $case->owner?->name ?: 'System', 'System');
        $leadActor = $this->actorFor($events, ['case details', 'recommendation submitted', 'created']) ?: $ownerActor;
        $loginActor = $this->actorFor($events, ['bank login', 'login marked']) ?: $ownerActor;
        $processActor = $this->actorFor($events, ['processing', 'legal marked', 'credit marked', 'query']) ?: $ownerActor;
        $sanctionActor = $this->actorFor($events, ['sanction']) ?: $ownerActor;
        $disbActor = $disb?->verifier
            ? $this->actorPack($disb->verifier, $disb->verifier->name, 'System')
            : ($this->actorFor($events, ['disbursement']) ?: $ownerActor);
        $pmsActor = $pms?->verifier
            ? $this->actorPack($pms->verifier, $pms->verifier->name, 'PMS')
            : ($this->actorFor($events, ['pms verified', 'pms']) ?: $this->actorPack(null, 'System', 'System'));
        $accountsUser = $accountsItem?->companyInvoiceSender ?: $accountsItem?->bankInvoiceVerifier;
        $accountsActor = $accountsUser
            ? $this->actorPack($accountsUser, $accountsUser->name, 'Accounts')
            : ($this->actorFor($events, ['bank invoice', 'company invoice', 'pay-in', 'payin'])
                ?: $this->actorPack(null, 'Accounts', 'Accounts'));
        $payoutActor = $accountsItem?->payoutReleaser
            ? $this->actorPack($accountsItem->payoutReleaser, $accountsItem->payoutReleaser->name, 'Accounts')
            : ($this->actorFor($events, ['payout', 'released payout'])
                ?: $this->actorPack(null, 'Accounts', 'Accounts'));

        $rows = [
            [
                'key' => 'lead',
                'title' => 'Lead & Application',
                'desc' => 'Case created and application submitted.',
                'icon' => 'bi-file-earmark-text',
                'status' => 'completed',
                'at' => $case->created_at,
                'by' => $leadActor['name'],
                'role' => $leadActor['role'],
                'action' => 'file',
                'detail' => [
                    'Lead ref' => $case->lead?->ref_no ?: '—',
                    'Customer' => $case->customer_name,
                    'Product' => $case->product ?: '—',
                    'Requested amount' => $this->inr($case->loan_amount),
                    'Assigned to' => $case->owner?->name ?: '—',
                ],
            ],
            [
                'key' => 'login',
                'title' => 'Login & Bank Processing',
                'desc' => 'Login completed with '.$lender.'.',
                'icon' => 'bi-bank',
                'status' => 'completed',
                'at' => $stepAt->get('Bank Login')['at'] ?? $case->updated_at,
                'by' => $loginActor['name'],
                'role' => $loginActor['role'],
                'action' => 'file',
                'detail' => [
                    'Lender' => $lender,
                    'Application ref' => $case->application_ref ?: ($case->bankApplications->first()?->application_ref ?: '—'),
                    'Applications' => (string) $case->bankApplications->count(),
                ],
            ],
            [
                'key' => 'processing',
                'title' => 'Processing',
                'desc' => 'Under bank processing.',
                'icon' => 'bi-gear',
                'status' => 'completed',
                'at' => $stepAt->get('Processing')['at'] ?? $case->updated_at,
                'by' => $processActor['name'],
                'role' => $processActor['role'],
                'action' => 'file',
                'detail' => [
                    'Legal / Technical / Credit' => 'Completed before sanction',
                ],
            ],
            [
                'key' => 'sanctioned',
                'title' => 'Sanctioned',
                'desc' => 'Loan sanctioned by bank.',
                'icon' => 'bi-patch-check',
                'status' => 'completed',
                'at' => $stepAt->get('Sanctioned')['at'] ?? $sanction?->sanction_date,
                'by' => $sanctionActor['name'],
                'role' => $sanctionActor['role'],
                'action' => 'file',
                'detail' => [
                    'Sanction amount' => $this->inr($sanction?->sanction_amount ?? $case->sanction_amount),
                    'Sanction date' => optional($sanction?->sanction_date ?: $case->sanction_date)->format('d M Y') ?: '—',
                ],
            ],
            [
                'key' => 'disbursed',
                'title' => 'Disbursed',
                'desc' => 'Loan amount disbursed.',
                'icon' => 'bi-wallet2',
                'status' => 'completed',
                'at' => $stepAt->get('Disbursed')['at'] ?? $disb?->verified_at ?? $disb?->disbursed_on,
                'by' => $disbActor['name'],
                'role' => $disbActor['role'],
                'action' => 'file',
                'detail' => [
                    'Disbursed amount' => $this->inr($disb?->amount),
                    'Disbursed on' => optional($disb?->disbursed_on)->format('d M Y') ?: '—',
                    'Bank reference' => $disb?->bank_reference ?: '—',
                ],
            ],
            [
                'key' => 'pms',
                'title' => 'Verified (PMS)',
                'desc' => 'Disbursement verified by PMS.',
                'icon' => 'bi-shield-check',
                'status' => 'completed',
                'at' => $pms?->verified_at ?: ($stepAt->get('Verified')['at'] ?? $stepAt->get('PMS')['at'] ?? null),
                'by' => $pmsActor['name'],
                'role' => $pmsActor['role'],
                'action' => 'file',
                'detail' => [
                    'PMS status' => $pms?->status ?: 'Verified',
                    'Verified on' => optional($pms?->verified_at)->format('d M Y, h:i A') ?: '—',
                ],
            ],
            [
                'key' => 'accounts',
                'title' => 'Accounts – Invoice & Pay In',
                'desc' => 'Bank invoice captured, company invoice sent and pay-in received.',
                'icon' => 'bi-receipt',
                'status' => 'completed',
                'at' => $accountsItem?->company_invoice_sent_at
                    ?: $accountsItem?->bank_invoice_date
                    ?: ($stepAt->get('Accounts')['at'] ?? $accountsItem?->updated_at),
                'by' => $accountsActor['name'],
                'role' => $accountsActor['role'],
                'action' => 'eye',
                'detail' => [
                    'Bank invoice' => $accountsItem?->bank_invoice_number ?: ($accountsItem?->report_number ?: '—'),
                    'Company invoice' => $accountsItem?->company_invoice_number ?: '—',
                    'Pay-in status' => $accountsItem?->payin_status ?: ($paid ? 'Completed' : '—'),
                    'Pay-in total' => $this->inr($accountsItem?->invoice_total_amount),
                ],
            ],
            [
                'key' => 'payout',
                'title' => 'Payout',
                'desc' => $paid ? 'Payout processed and completed.' : 'Accounts released payout to the branch.',
                'icon' => 'bi-cash-stack',
                'status' => 'completed',
                'at' => $paid
                    ? ($payout?->updated_at ?: $accountsItem?->payout_released_at)
                    : ($accountsItem?->payout_released_at ?: $payout?->updated_at),
                'by' => $payoutActor['name'],
                'role' => $payoutActor['role'],
                'action' => 'eye',
                'detail' => [
                    'BM request' => $accountsItem?->payout_request_status ?: ($paid ? 'Paid' : '—'),
                    'Released by' => $accountsItem?->payoutReleaser?->name ?: '—',
                    'Payout status' => $payout?->status ?: '—',
                    'Expected' => $this->inr($payout?->expected_amount),
                    'Paid' => $this->inr($payout?->received_amount),
                    'Referral' => $accountsItem?->referral_pct !== null
                        ? (($accountsItem->referral_name ?: 'Referral').' · '.rtrim(rtrim(number_format((float) $accountsItem->referral_pct, 2), '0'), '.').'%')
                        : 'None',
                ],
            ],
            [
                'key' => 'completed',
                'title' => 'Case Completed',
                'desc' => 'End-to-end process completed successfully.',
                'icon' => 'bi-trophy',
                'status' => 'completed',
                'at' => $paid
                    ? ($payout?->updated_at ?: $accountsItem?->payout_released_at ?: $case->updated_at)
                    : ($accountsItem?->payout_released_at ?: $payout?->updated_at ?: $case->updated_at),
                'by' => 'System',
                'role' => 'System',
                'action' => null,
                'finale' => true,
                'detail' => [
                    'Closed status' => $paid ? 'Case Completed' : 'Payout Released',
                    'Released' => $released ? 'Yes' : 'No',
                    'Payout paid' => $paid ? 'Yes' : 'Pending branch settlement',
                ],
            ],
        ];

        return $rows;
    }

    protected function buildSnapshot(GoalLoanCase $case, ?GoalAccountsItem $accountsItem, $payout): array
    {
        $sanction = $case->sanctions->first();
        $disb = $case->disbursements->first(fn ($d) => filled($d->verified_at)) ?: $case->disbursements->first();
        $reco = data_get($case->bm_reco, 'amount');
        $payinTotal = $accountsItem?->invoice_total_amount;
        if ($payinTotal === null && $accountsItem) {
            $payinTotal = $accountsItem->payinReceipts->sum('amount');
        }
        $expected = $payout?->expected_amount;
        $paidAmt = $payout?->received_amount;
        $payinPct = ($payinTotal !== null && (float) $case->loan_amount > 0)
            ? round(((float) $payinTotal / (float) $case->loan_amount) * 100, 2)
            : ($accountsItem?->payin_pct_verified !== null ? (float) $accountsItem->payin_pct_verified : null);
        $payoutPct = ($expected !== null && (float) $expected > 0 && $paidAmt !== null)
            ? round(((float) $paidAmt / (float) $expected) * 100, 2)
            : null;

        $completedAt = $case->payoutIsPaid()
            ? ($payout?->updated_at ?: $case->updated_at)
            : ($accountsItem?->payout_released_at ?: $case->updated_at);

        return [
            'lead_ref' => $case->lead?->ref_no ?: '—',
            'bm_reco' => $this->inr($reco),
            'sanction' => $this->inr($sanction?->sanction_amount ?? $case->sanction_amount),
            'disbursed' => $this->inr($disb?->amount),
            'payin' => $this->inr($payinTotal).($payinPct !== null ? ' ('.$this->pct($payinPct).')' : ''),
            'payout' => $this->inr($expected).($payoutPct !== null ? ' ('.$this->pct($payoutPct).')' : ''),
            'payout_paid' => $this->inr($paidAmt),
            'completed_on' => $completedAt
                ? \Illuminate\Support\Carbon::parse($completedAt)->format('d M Y, h:i A')
                : '—',
        ];
    }

    protected function buildKeyDocuments(GoalLoanCase $case, ?GoalAccountsItem $accountsItem, $payout): array
    {
        $docs = [];

        if ($accountsItem && filled($accountsItem->bank_invoice_path)) {
            $docs[] = [
                'label' => 'Bank Invoice – '.($accountsItem->bank_invoice_number ?: basename($accountsItem->bank_invoice_path)),
                'url' => route('goal.completed-cases.document', [$case, 'bank-invoice']),
                'view' => route('goal.completed-cases.document', [$case, 'bank-invoice']).'?download=0',
            ];
        }
        if ($accountsItem && filled($accountsItem->company_invoice_number)) {
            $docs[] = [
                'label' => 'Company Invoice – '.$accountsItem->company_invoice_number.'.pdf',
                'url' => route('goal.completed-cases.document', [$case, 'company-invoice']),
                'view' => route('goal.completed-cases.document', [$case, 'company-invoice']).'?download=0',
            ];
        }
        if ($payout) {
            foreach ($payout->receipts as $receipt) {
                if (! filled($receipt->document_path)) {
                    continue;
                }
                $docs[] = [
                    'label' => 'Payment Receipt – '.($receipt->reference ?: basename($receipt->document_path)),
                    'url' => route('goal.completed-cases.document', [$case, 'payout-receipt', $receipt->id]),
                    'view' => route('goal.completed-cases.document', [$case, 'payout-receipt', $receipt->id]).'?download=0',
                ];
            }
        }
        foreach ($case->sanctions as $sanction) {
            if (! filled($sanction->evidence_path)) {
                continue;
            }
            $docs[] = [
                'label' => 'Sanction Letter – '.($sanction->evidence_name ?: basename($sanction->evidence_path)),
                'url' => route('goal.completed-cases.document', [$case, 'sanction', $sanction->id]),
                'view' => route('goal.completed-cases.document', [$case, 'sanction', $sanction->id]).'?download=0',
            ];
        }
        foreach ($case->bankApplications as $application) {
            $stages = method_exists($application, 'normalizedProcessStages') ? $application->normalizedProcessStages() : [];
            $path = (string) ($stages['sanction']['file_path'] ?? '');
            if ($path === '') {
                continue;
            }
            $docs[] = [
                'label' => 'Sanction Letter – '.($stages['sanction']['file_name'] ?? basename($path)),
                'url' => route('goal.completed-cases.document', [$case, 'sanction-stage', $application->id]),
                'view' => route('goal.completed-cases.document', [$case, 'sanction-stage', $application->id]).'?download=0',
            ];
        }
        if ($accountsItem) {
            foreach ($accountsItem->payinReceipts as $receipt) {
                if (! filled($receipt->document_path)) {
                    continue;
                }
                $docs[] = [
                    'label' => 'Pay-in Receipt – '.($receipt->reference ?: basename($receipt->document_path)),
                    'url' => route('goal.completed-cases.document', [$case, 'payin-receipt', $receipt->id]),
                    'view' => route('goal.completed-cases.document', [$case, 'payin-receipt', $receipt->id]).'?download=0',
                ];
            }
        }

        return $docs;
    }

    protected function attachDrawer(GoalLoanCase $case, array $rows, ?GoalAccountsItem $accountsItem, $payout): array
    {
        $followups = $this->followupsByStage($case, $rows);
        $previousAt = null;
        foreach ($rows as $index => $row) {
            $drawer = $this->drawerForStage($case, $row, $accountsItem, $payout, $previousAt);
            $drawer['followups'] = $followups[$row['key']] ?? [];
            $rows[$index]['drawer'] = $drawer;
            if (! empty($row['at'])) {
                $previousAt = $row['at'];
            }
        }

        return $rows;
    }

    protected function drawerForStage(GoalLoanCase $case, array $row, ?GoalAccountsItem $accountsItem, $payout, $previousAt): array
    {
        $app = $case->bankApplications->first();
        $stages = $app ? $app->normalizedProcessStages() : [];
        $disbDetails = $app ? $app->normalizedDisbursementDetails() : [];
        $disb = $case->disbursements->first(fn ($d) => filled($d->verified_at)) ?: $case->disbursements->first();
        $sanction = $case->sanctions->first();
        $pms = $case->pmsItems->sortByDesc('id')->first();
        $status = ($row['status'] ?? '') === 'na' ? 'na' : 'completed';
        $statusLabel = $status === 'na' ? 'Not Applicable' : 'Completed';

        $related = [];
        $documents = [];
        $remarks = '';
        $relatedTitle = 'Related Information';

        if ($row['key'] === 'lead') {
            $relatedTitle = 'Application Details';
            $related = [
                ['label' => 'Application No', 'value' => $case->case_no],
                ['label' => 'Lead Ref', 'value' => $case->lead?->ref_no ?: data_get($case->customer_details, 'lead_ref') ?: '—'],
                ['label' => 'Customer Name', 'value' => $case->customer_name ?: '—'],
                ['label' => 'Product', 'value' => $case->product ?: '—'],
                ['label' => 'Requested Amount', 'value' => $this->inr($case->loan_amount)],
                ['label' => 'Assigned To', 'value' => $case->owner?->name ?: '—'],
                ['label' => 'Branch', 'value' => $case->orgUnit?->name ?: '—'],
            ];
            $remarks = trim((string) data_get($case->bm_reco, 'remarks'));
            foreach (array_values(data_get($case->customer_details, 'documents', []) ?: []) as $docIndex => $doc) {
                if (! is_array($doc)) {
                    continue;
                }
                $path = (string) ($doc['path'] ?? $doc['storage_path'] ?? '');
                $disk = $this->diskForPath($path);
                if (! $disk) {
                    continue;
                }
                $documents[] = $this->docPack(
                    (string) ($doc['file_name'] ?? $doc['label'] ?? basename($path)),
                    $doc['uploaded_at'] ?? $doc['received_at'] ?? null,
                    $disk,
                    $path,
                    route('goal.completed-cases.document', [$case, 'case-file', $docIndex])
                );
            }
        } elseif ($row['key'] === 'login') {
            $relatedTitle = 'Bank Login Details';
            $related = [
                ['label' => 'Bank Name', 'value' => $app?->lender_name ?: ($case->lender_name ?: '—')],
                ['label' => 'Login ID', 'value' => $app?->application_ref ?: ($case->application_ref ?: '—')],
                ['label' => 'Banker Name', 'value' => $app?->banker_name ?: '—'],
                ['label' => 'Banker Contact', 'value' => $app?->banker_contact ?: '—'],
                ['label' => 'Banker Email', 'value' => $app?->banker_email ?: '—'],
                ['label' => 'Login Date', 'value' => $this->when($app?->login_date ?: ($stages['login']['completed_at'] ?? null), 'd M Y')],
            ];
            $remarks = trim((string) ($stages['login']['note'] ?? ''));
            if ($app && filled($app->notes) && $remarks === '') {
                $remarks = trim((string) $app->notes);
            }
            $documents = array_merge($documents, $this->stageDocuments($case, $app, $stages, ['login']));
            if ($app && filled($app->evidence_path) && $this->diskForPath($app->evidence_path)) {
                $documents[] = $this->docPack(
                    $app->evidence_name ?: basename($app->evidence_path),
                    $app->updated_at,
                    $this->diskForPath($app->evidence_path),
                    $app->evidence_path,
                    route('goal.completed-cases.document', [$case, 'app-evidence', $app->id])
                );
            }
        } elseif ($row['key'] === 'processing') {
            $relatedTitle = 'Processing Details';
            $queries = $this->processingQueries($case, $app, $stages);
            foreach (['legal' => 'Legal', 'technical' => 'Technical', 'credit' => 'Credit'] as $key => $label) {
                $stage = $stages[$key] ?? [];
                $related[] = [
                    'label' => $label,
                    'value' => ! empty($stage['completed']) ? 'Completed' : 'Not recorded',
                ];
                $related[] = [
                    'label' => $label.' query',
                    'value' => $this->querySummary($queries[$key] ?? []),
                ];
                if (! empty($queries[$key])) {
                    foreach ($queries[$key] as $query) {
                        if (filled($query['remarks'] ?? null)) {
                            $remarks = trim($remarks."\n".$label.': '.$query['remarks']);
                        }
                    }
                }
            }
            if (! empty($queries['other'])) {
                $related[] = [
                    'label' => 'Other bank query',
                    'value' => $this->querySummary($queries['other']),
                ];
            }
            $related[] = ['label' => 'Processing Status', 'value' => 'Completed'];
            $documents = $this->stageDocuments($case, $app, $stages, ['legal', 'technical', 'credit']);
            foreach ($case->bankQueries as $query) {
                if (! filled($query->resolution_evidence_path) || ! $this->diskForPath($query->resolution_evidence_path)) {
                    continue;
                }
                $documents[] = $this->docPack(
                    ($query->query_ref ? $query->query_ref.' – ' : '').basename($query->resolution_evidence_path),
                    $query->resolved_at,
                    $this->diskForPath($query->resolution_evidence_path),
                    $query->resolution_evidence_path,
                    route('goal.completed-cases.document', [$case, 'query-evidence', $query->id])
                );
            }
        } elseif ($row['key'] === 'sanctioned') {
            $relatedTitle = 'Sanction Details';
            $letter = (string) ($stages['sanction']['file_name'] ?? '');
            $related = [
                ['label' => 'Sanction Amount', 'value' => $this->inr($sanction?->sanction_amount ?? $case->sanction_amount ?? ($stages['sanction']['sanction_amount'] ?? null))],
                ['label' => 'Sanction Date', 'value' => $this->when($sanction?->sanction_date ?: $case->sanction_date ?: ($stages['sanction']['completed_at'] ?? null), 'd M Y')],
                ['label' => 'Sanction Letter', 'value' => $letter !== '' ? $letter : ($sanction?->evidence_name ?: '—')],
            ];
            $remarks = trim((string) ($sanction?->terms ?: ($stages['sanction']['note'] ?? '')));
            $documents = $this->stageDocuments($case, $app, $stages, ['sanction']);
            if ($sanction && filled($sanction->evidence_path)) {
                $disk = $this->diskForPath($sanction->evidence_path);
                if ($disk) {
                    $documents[] = $this->docPack(
                        $sanction->evidence_name ?: basename($sanction->evidence_path),
                        $sanction->created_at,
                        $disk,
                        $sanction->evidence_path,
                        route('goal.completed-cases.document', [$case, 'sanction', $sanction->id])
                    );
                }
            }
        } elseif ($row['key'] === 'disbursed') {
            $relatedTitle = 'Disbursement Details';
            $related = [
                ['label' => 'Disbursed Amount', 'value' => $this->inr($disb?->amount ?? ($disbDetails['amount'] ?? null))],
                ['label' => 'Disbursed Date', 'value' => $this->when($disb?->disbursed_on ?: ($disbDetails['disbursed_on'] ?? null), 'd M Y')],
                ['label' => 'Disbursement Proof', 'value' => $disb?->bank_reference ?: ($disbDetails['bank_reference'] ?? '') ?: ($disb?->evidence_note ?: '—')],
            ];
            $remarks = trim((string) ($disb?->evidence_note ?: ($disbDetails['note'] ?? '')));
        } elseif ($row['key'] === 'pms') {
            $relatedTitle = 'PMS Verification';
            $related = [
                ['label' => 'Verification Result', 'value' => $pms?->status ?: 'Verified'],
                ['label' => 'Verified By', 'value' => $pms?->verifier?->name ?: ($row['by'] ?: '—')],
                ['label' => 'Verification Date', 'value' => $this->when($pms?->verified_at)],
            ];
            $remarks = trim((string) ($pms?->verification_remarks ?: $pms?->notes ?: ''));
            if ($pms && filled($pms->bank_reply_path) && Storage::disk('local')->exists($pms->bank_reply_path)) {
                $documents[] = $this->docPack(
                    $pms->bank_reply_file_name ?: basename($pms->bank_reply_path),
                    $pms->bank_reply_received_at,
                    'local',
                    $pms->bank_reply_path,
                    route('goal.completed-cases.document', [$case, 'pms-reply', $pms->id])
                );
            }
        } elseif ($row['key'] === 'accounts') {
            $relatedTitle = 'Invoice & Pay-in';
            $payinAmount = $accountsItem?->invoice_total_amount;
            if ($payinAmount === null && $accountsItem) {
                $sum = $accountsItem->payinReceipts->sum('amount');
                $payinAmount = $sum > 0 ? $sum : null;
            }
            if ($payinAmount === null && ($disbDetails['payin_amt'] ?? null) !== null) {
                $payinAmount = $disbDetails['payin_amt'];
            }
            $receiptLabel = '—';
            if ($accountsItem) {
                $withFile = $accountsItem->payinReceipts->first(fn ($r) => filled($r->document_path));
                $anyReceipt = $accountsItem->payinReceipts->first();
                $receiptLabel = $withFile
                    ? ($withFile->reference ?: basename($withFile->document_path))
                    : ($anyReceipt ? 'Receipt recorded' : '—');
            }
            $related = [
                ['label' => 'Bank Invoice', 'value' => $accountsItem?->bank_invoice_number ?: ($accountsItem?->report_number ?: '—')],
                ['label' => 'Company Invoice', 'value' => $accountsItem?->company_invoice_number ?: '—'],
                ['label' => 'Invoice Number', 'value' => $accountsItem?->company_invoice_number ?: ($accountsItem?->bank_invoice_number ?: ($accountsItem?->report_number ?: '—'))],
                ['label' => 'Pay-in Amount', 'value' => $this->inr($payinAmount)],
                ['label' => 'Payment Receipt', 'value' => $receiptLabel],
            ];
            $remarks = trim((string) ($accountsItem?->remarks ?: ''));
            if ($accountsItem && filled($accountsItem->bank_invoice_path) && Storage::disk('local')->exists($accountsItem->bank_invoice_path)) {
                $documents[] = $this->docPack(
                    'Bank Invoice – '.($accountsItem->bank_invoice_number ?: basename($accountsItem->bank_invoice_path)),
                    $accountsItem->bank_invoice_date,
                    'local',
                    $accountsItem->bank_invoice_path,
                    route('goal.completed-cases.document', [$case, 'bank-invoice'])
                );
            }
            if ($accountsItem && filled($accountsItem->company_invoice_number)) {
                $documents[] = [
                    'name' => 'Company Invoice – '.$accountsItem->company_invoice_number.'.pdf',
                    'uploaded_on' => $this->when($accountsItem->company_invoice_sent_at ?: $accountsItem->company_invoice_date),
                    'size' => '—',
                    'view' => route('goal.completed-cases.document', [$case, 'company-invoice']).'?download=0',
                    'download' => route('goal.completed-cases.document', [$case, 'company-invoice']),
                ];
            }
            if ($accountsItem && filled($accountsItem->report_document_path) && Storage::disk('local')->exists($accountsItem->report_document_path)) {
                $documents[] = $this->docPack(
                    'Report – '.($accountsItem->report_number ?: basename($accountsItem->report_document_path)),
                    $accountsItem->report_date,
                    'local',
                    $accountsItem->report_document_path,
                    route('goal.completed-cases.document', [$case, 'report-document'])
                );
            }
            if ($accountsItem) {
                foreach ($accountsItem->payinReceipts as $receipt) {
                    if (! filled($receipt->document_path) || ! Storage::disk('local')->exists($receipt->document_path)) {
                        continue;
                    }
                    $documents[] = $this->docPack(
                        'Pay-in Receipt – '.($receipt->reference ?: basename($receipt->document_path)),
                        $receipt->created_at,
                        'local',
                        $receipt->document_path,
                        route('goal.completed-cases.document', [$case, 'payin-receipt', $receipt->id])
                    );
                }
            }
        } elseif ($row['key'] === 'payout') {
            $relatedTitle = 'Payout Details';
            $pct = $disbDetails['payout_pct'] ?? null;
            if ($pct === null && $payout && (float) $payout->expected_amount > 0 && $payout->received_amount !== null) {
                $pct = round(((float) $payout->received_amount / (float) $payout->expected_amount) * 100, 2);
            }
            $receipt = $payout?->receipts?->sortByDesc('id')->first();
            $related = [
                ['label' => 'Payout Percentage', 'value' => $pct !== null ? $this->pct($pct) : '—'],
                ['label' => 'Payout Amount', 'value' => $this->inr($payout?->received_amount ?? $payout?->expected_amount)],
                ['label' => 'Payment Date', 'value' => $this->when($receipt?->created_at ?: $row['at'])],
                ['label' => 'Receipt', 'value' => $receipt ? ($receipt->reference ?: ($receipt->document_path ? basename($receipt->document_path) : 'Receipt recorded')) : '—'],
            ];
            $remarks = trim((string) ($receipt?->remarks ?: $accountsItem?->payout_request_note ?: ''));
            if ($payout) {
                foreach ($payout->receipts as $item) {
                    if (! filled($item->document_path) || ! Storage::disk('local')->exists($item->document_path)) {
                        continue;
                    }
                    $documents[] = $this->docPack(
                        'Payment Receipt – '.($item->reference ?: basename($item->document_path)),
                        $item->created_at,
                        'local',
                        $item->document_path,
                        route('goal.completed-cases.document', [$case, 'payout-receipt', $item->id])
                    );
                }
            }
        } else {
            $relatedTitle = 'Closure Details';
            $related = [
                ['label' => 'Closed Status', 'value' => $case->payoutIsPaid() ? 'Case Completed' : 'Payout Released'],
                ['label' => 'Payout Paid', 'value' => $case->payoutIsPaid() ? 'Yes' : 'Pending branch settlement'],
                ['label' => 'Completed On', 'value' => $this->when($row['at'])],
            ];
        }

        return [
            'key' => $row['key'],
            'title' => $row['title'],
            'status' => $status,
            'status_label' => $statusLabel,
            'completed_at' => $this->when($row['at'] ?? null),
            'completed_by' => $row['by'] ?: '—',
            'completed_role' => $row['role'] ?: '',
            'turnaround' => $this->turnaround($previousAt, $row['at'] ?? null),
            'description' => $row['desc'],
            'related_title' => $relatedTitle,
            'related' => $related,
            'documents' => $documents,
            'remarks' => $remarks,
            'timeline' => $this->stageTimeline($case, $row['key']),
        ];
    }

    protected function stageDocuments(GoalLoanCase $case, ?GoalBankApplication $app, array $stages, array $keys): array
    {
        if (! $app) {
            return [];
        }
        $docs = [];
        foreach ($keys as $key) {
            $path = (string) ($stages[$key]['file_path'] ?? '');
            $disk = $this->diskForPath($path);
            if (! $disk) {
                continue;
            }
            $docs[] = $this->docPack(
                (string) (($stages[$key]['file_name'] ?? '') ?: basename($path)),
                $stages[$key]['file_uploaded_at'] ?? $stages[$key]['completed_at'] ?? null,
                $disk,
                $path,
                route('goal.completed-cases.document', [$case, 'app-stage', $app->id]).'?stage='.$key
            );
        }

        return $docs;
    }

    protected function docPack(string $name, $uploadedAt, string $disk, string $path, string $url): array
    {
        $separator = str_contains($url, '?') ? '&' : '?';

        return [
            'name' => $name,
            'uploaded_on' => $this->when($uploadedAt),
            'size' => $this->fileSizeLabel($disk, $path),
            'view' => $url.$separator.'download=0',
            'download' => $url.$separator.'download=1',
        ];
    }

    protected function stageTimeline(GoalLoanCase $case, string $key): array
    {
        $events = $case->events->sortBy('created_at')->values();
        $matched = $events->filter(function ($event) use ($key) {
            $title = strtolower((string) $event->title);
            $type = strtolower((string) $event->event_type);

            return match ($key) {
                'lead' => in_array($type, ['updated', 'bm_reco', 'created'], true)
                    || str_contains($title, 'case created')
                    || str_contains($title, 'recommendation')
                    || str_contains($title, 'case details'),
                'login' => str_contains($title, 'login') || str_contains($title, 'bank login'),
                'processing' => str_contains($title, 'legal')
                    || str_contains($title, 'technical')
                    || str_contains($title, 'credit')
                    || str_contains($title, 'processing')
                    || str_contains($title, 'query'),
                'sanctioned' => str_contains($title, 'sanction'),
                'disbursed' => $type === 'disbursement' && ! str_contains($title, 'pms'),
                'pms' => $type === 'pms' || str_contains($title, 'pms'),
                'accounts' => $type === 'accounts',
                'payout' => $type === 'payout',
                'completed' => $type === 'payout' || str_contains($title, 'completed'),
                default => false,
            };
        });

        return $matched->map(fn ($event) => [
            'action' => $event->title,
            'by' => $event->user?->name ?: 'System',
            'role' => $event->user ? $this->roleBadge($event->user) : 'System',
            'at' => $this->when($event->created_at),
            'note' => trim((string) ($event->body ?? '')),
        ])->values()->all();
    }

    protected function turnaround($from, $to): string
    {
        if (! $from || ! $to) {
            return '—';
        }
        $start = \Illuminate\Support\Carbon::parse($from);
        $end = \Illuminate\Support\Carbon::parse($to);
        if ($end->lt($start)) {
            return '—';
        }
        $minutes = $start->diffInMinutes($end);
        if ($minutes < 1) {
            return 'Under 1 min';
        }
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $mins = $minutes % 60;
        $parts = [];
        if ($days > 0) {
            $parts[] = $days.'d';
        }
        if ($hours > 0) {
            $parts[] = $hours.'h';
        }
        if ($mins > 0 || $parts === []) {
            $parts[] = $mins.'m';
        }

        return implode(' ', $parts);
    }

    protected function when($value, string $format = 'd M Y, h:i A'): string
    {
        if (! $value) {
            return '—';
        }

        return \Illuminate\Support\Carbon::parse($value)->format($format);
    }

    protected function fileSizeLabel(string $disk, string $path): string
    {
        if ($path === '' || ! Storage::disk($disk)->exists($path)) {
            return '—';
        }
        $bytes = (int) Storage::disk($disk)->size($path);
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024).' KB';
        }

        return rtrim(rtrim(number_format($bytes / 1048576, 1), '0'), '.').' MB';
    }

    protected function diskForPath(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }
        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    protected function followupsByStage(GoalLoanCase $case, array $rows): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['key']] = [];
        }

        $lead = $case->lead;
        if ($lead?->follow_up_at) {
            $grouped['lead'][] = [
                'title' => 'Lead follow-up',
                'type' => 'Follow-up',
                'status' => 'Scheduled',
                'scheduled' => $this->when($lead->follow_up_at),
                'assigned' => $case->owner?->name ?: '—',
                'role' => $case->owner ? $this->roleBadge($case->owner) : '',
                'completed_on' => '—',
                'completed_by' => '—',
                'completed_role' => '',
                'notes' => trim(implode(' · ', array_filter([
                    $lead->disposition ? 'Disposition: '.$lead->disposition : null,
                    $lead->lead_type ? 'Lead type: '.$lead->lead_type : null,
                ]))),
                'location' => '',
            ];
        }

        foreach ($case->tasks as $task) {
            $stage = $this->stageForMoment($rows, $task->created_at ?: $task->due_at);
            $grouped[$stage][] = [
                'title' => $task->title ?: $task->typeLabel(),
                'type' => $task->typeLabel(),
                'status' => $task->displayStatus(),
                'scheduled' => $this->when($task->due_at),
                'assigned' => $task->assignee?->name ?: '—',
                'role' => $task->assignee ? $this->roleBadge($task->assignee) : '',
                'completed_on' => $this->when($task->completed_at),
                'completed_by' => $task->completer?->name ?: '—',
                'completed_role' => $task->completer ? $this->roleBadge($task->completer) : '',
                'notes' => trim(implode("\n", array_filter([$task->outcome, $task->notes]))),
                'location' => (string) ($task->location ?: ''),
            ];
        }

        $app = $case->bankApplications->first();
        if ($app?->follow_up_at) {
            $grouped['login'][] = [
                'title' => 'Bank follow-up',
                'type' => 'Follow-up',
                'status' => $app->status ?: 'Scheduled',
                'scheduled' => $this->when($app->follow_up_at, 'd M Y'),
                'assigned' => $app->banker_name ?: '—',
                'role' => '',
                'completed_on' => '—',
                'completed_by' => '—',
                'completed_role' => '',
                'notes' => trim((string) ($app->notes ?: '')),
                'location' => (string) ($app->lender_name ?: ''),
            ];
        }

        foreach ($case->bankQueries as $query) {
            if (! $query->due_at) {
                continue;
            }
            $grouped['processing'][] = [
                'title' => $query->query_ref ? 'Query follow-up '.$query->query_ref : 'Query follow-up',
                'type' => 'Follow-up',
                'status' => $query->displayStatus(),
                'scheduled' => $this->when($query->due_at, 'd M Y'),
                'assigned' => $query->responsible?->name ?: '—',
                'role' => '',
                'completed_on' => $this->when($query->resolved_at),
                'completed_by' => $query->resolver?->name ?: '—',
                'completed_role' => '',
                'notes' => trim((string) ($query->resolution_remarks ?: $query->details ?: '')),
                'location' => '',
            ];
        }

        foreach ($case->pmsItems as $item) {
            foreach ($item->followups as $followup) {
                $grouped['pms'][] = [
                    'title' => $followup->subject ?: $followup->typeLabel(),
                    'type' => $followup->typeLabel(),
                    'status' => $followup->displayStatus(),
                    'scheduled' => $this->when($followup->dueAt()),
                    'assigned' => $followup->assignee?->name ?: '—',
                    'role' => $followup->assignee ? $this->roleBadge($followup->assignee) : '',
                    'completed_on' => $this->when($followup->completed_at),
                    'completed_by' => $followup->completer?->name ?: '—',
                    'completed_role' => $followup->completer ? $this->roleBadge($followup->completer) : '',
                    'notes' => trim(implode("\n", array_filter([$followup->description, $followup->completion_remarks]))),
                    'location' => $followup->priority ? 'Priority: '.$followup->priority : '',
                ];
            }
        }

        return $grouped;
    }

    /**
     * @param  array<string, array<string, mixed>>  $stages
     * @return array{legal: list<array<string, string>>, technical: list<array<string, string>>, credit: list<array<string, string>>, other: list<array<string, string>>}
     */
    protected function processingQueries(GoalLoanCase $case, ?GoalBankApplication $app, array $stages): array
    {
        $packs = ['legal' => [], 'technical' => [], 'credit' => [], 'other' => []];
        $seen = [];

        foreach ($case->bankQueries as $query) {
            $stage = $this->queryStageKey($query, $app);
            $bucket = $stage ?: 'other';
            $packs[$bucket][] = [
                'text' => trim((string) ($query->details ?: 'Query recorded')),
                'status' => $query->displayStatus(),
                'raised' => $this->when($query->raised_at),
                'resolved' => $this->when($query->resolved_at),
                'remarks' => trim((string) ($query->resolution_remarks ?: '')),
                'ref' => (string) ($query->query_ref ?: ''),
            ];
            $seen[$bucket] = true;
        }

        foreach (['legal', 'technical', 'credit'] as $stage) {
            $note = trim((string) ($stages[$stage]['note'] ?? ''));
            if ($note === '' || ! empty($seen[$stage])) {
                continue;
            }
            $packs[$stage][] = [
                'text' => $note,
                'status' => ! empty($stages[$stage]['completed']) ? 'Recorded' : 'Open',
                'raised' => $this->when($stages[$stage]['noted_at'] ?? null),
                'resolved' => $this->when($stages[$stage]['completed_at'] ?? null),
                'remarks' => '',
                'ref' => '',
            ];
        }

        if ($packs['legal'] === [] && $packs['technical'] === [] && $packs['credit'] === [] && $packs['other'] === [] && filled($case->bank_query)) {
            $packs['other'][] = [
                'text' => (string) $case->bank_query,
                'status' => 'Recorded',
                'raised' => '—',
                'resolved' => '—',
                'remarks' => '',
                'ref' => '',
            ];
        }

        return $packs;
    }

    protected function queryStageKey(GoalBankQuery $query, ?GoalBankApplication $app): ?string
    {
        $ref = strtoupper((string) $query->query_ref);
        if (preg_match('/BQ-S\d+-(LEGAL|TECHNICAL|CREDIT)$/', $ref, $match)) {
            return strtolower($match[1]);
        }

        $details = strtolower(trim((string) $query->details));
        foreach (['legal' => 'legal', 'technical' => 'technical', 'credit' => 'credit'] as $stage => $label) {
            if (str_starts_with($details, $label.' ') || str_starts_with($details, $label.'(') || str_starts_with($details, $label.':')) {
                return $stage;
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, string>>  $queries
     */
    protected function querySummary(array $queries): string
    {
        if ($queries === []) {
            return 'No query';
        }

        return collect($queries)->map(function (array $query) {
            $parts = array_filter([
                $query['ref'] !== '' ? $query['ref'] : null,
                $query['text'] !== '' ? $query['text'] : null,
                $query['status'] !== '' ? $query['status'] : null,
                ($query['resolved'] ?? '—') !== '—' ? $query['resolved'] : null,
                ($query['remarks'] ?? '') !== '' ? $query['remarks'] : null,
            ]);

            return implode(' · ', $parts);
        })->implode(' | ');
    }

    protected function stageForMoment(array $rows, $moment): string
    {
        if (! $moment) {
            return $rows[0]['key'] ?? 'lead';
        }
        $at = \Illuminate\Support\Carbon::parse($moment);
        $chosen = $rows[0]['key'] ?? 'lead';
        foreach ($rows as $row) {
            if (empty($row['at'])) {
                continue;
            }
            if ($at->lte(\Illuminate\Support\Carbon::parse($row['at']))) {
                return $row['key'];
            }
            $chosen = $row['key'];
        }

        return $chosen;
    }

    protected function actorFor($events, array $needles): ?array
    {
        foreach ($events as $event) {
            $title = strtolower((string) $event->title);
            foreach ($needles as $needle) {
                if (str_contains($title, strtolower($needle))) {
                    return $this->actorPack($event->user, $event->user?->name ?: 'System', 'System');
                }
            }
        }

        return null;
    }

    /**
     * @return array{name: string, role: string}
     */
    protected function actorPack(?User $user, string $name, string $fallbackRole): array
    {
        $name = trim($name) !== '' ? trim($name) : $fallbackRole;

        return [
            'name' => $name,
            'role' => $user ? $this->roleBadge($user) : $fallbackRole,
        ];
    }

    protected function roleBadge(User $user): string
    {
        if ($user->isSuperAdmin()) {
            return 'Super Admin';
        }

        $short = match ((int) ($user->crm_role_type ?? -1)) {
            7 => 'Cluster',
            8 => 'BM',
            9 => 'VRM',
            10 => 'JSM',
            11 => 'SM',
            12 => 'SSM',
            default => null,
        };
        if ($short) {
            return $short;
        }

        $job = strtolower(trim((string) ($user->job_role ?? '')));
        $fromJob = match ($job) {
            'bm', 'branch_manager' => 'BM',
            'jsm' => 'JSM',
            'sm' => 'SM',
            'ssm' => 'SSM',
            'vrm' => 'VRM',
            'pms' => 'PMS',
            'accounts', 'account' => 'Accounts',
            'cluster' => 'Cluster',
            'rd' => 'RD',
            default => $job !== '' ? strtoupper($job) : null,
        };
        if ($fromJob) {
            return $fromJob;
        }

        return $user->goalCrmRoleLabel();
    }

    protected function inr($amount): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        return '₹ '.number_format((float) $amount, 2);
    }

    protected function pct($value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2), '0'), '.').'%';
    }

    protected function streamLocal(string $path, string $name, bool $download)
    {
        return $this->streamDisk('local', $path, $name, $download);
    }

    protected function streamDisk(string $disk, string $path, string $name, bool $download)
    {
        $safeName = str_replace(['"', "\r", "\n"], '', $name);
        $mime = Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream';

        return Storage::disk($disk)->response($path, $safeName, [
            'Content-Type' => $mime,
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    protected function requireCompletedAccess(): void
    {
        $user = auth()->user();
        if (
            $user?->hasCrmPermission('view_loan_cases_guard')
            || $user?->hasCrmPermission('accounts_queue_guard')
            || $user?->hasCrmPermission('pms_verification_guard')
        ) {
            return;
        }

        abort(403, 'Unauthorized action.');
    }

    protected function assertCompletedCaseInScope(GoalLoanCase $case): void
    {
        $scope = $this->scopedOrgIds();
        if ($scope !== [] && ! in_array((int) $case->goal_org_unit_id, $scope, true)) {
            abort(403, 'Case is outside your scope.');
        }
        $this->assertSalesOwnsCase($case);
    }

    protected function resolveCaseBranchManagerId(GoalLoanCase $case): ?int
    {
        $stored = (int) data_get($case->customer_details, 'branch_manager_id');
        if ($stored > 0) {
            return $stored;
        }

        $ownerReportsTo = (int) ($case->owner?->reports_to_user_id ?? 0);

        return $ownerReportsTo > 0 ? $ownerReportsTo : null;
    }
}
