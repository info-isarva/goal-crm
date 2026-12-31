<?php

namespace App\Services\Goal;

use App\Library\MpdfDocument;
use App\Mail\GoalAccountsCompanyInvoiceMail;
use App\Models\Company;
use App\Models\GoalAccountsItem;
use App\Models\GoalAccountsPayinReceipt;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GoalAccountsWorkspaceService
{
    public const TOLERANCE = 0.01;

    public const DEFAULT_GST_PCT = 18.0;

    /**
     * @return list<array{key:string,label:string,state:string,detail:?string}>
     */
    public function workflowSteps(GoalAccountsItem $item): array
    {
        $item->loadMissing(['payout', 'payinReceipts']);
        $bankDone = $item->bankInvoiceReceived();
        $coDone = $item->companyInvoiceSent();
        $payinDone = $item->payin_status === 'Completed';
        $payoutDone = $item->payout?->status === 'Paid';

        $active = 'bank';
        if ($bankDone && ! $coDone) {
            $active = 'company';
        } elseif ($coDone && ! $payinDone) {
            $active = 'payin';
        } elseif ($payinDone && ! $payoutDone) {
            $active = 'payout';
        } elseif ($payoutDone) {
            $active = 'done';
        }

        $state = function (string $key, bool $done) use ($active): string {
            if ($done) {
                return 'done';
            }

            return $active === $key ? 'active' : 'pending';
        };

        return [
            [
                'key' => 'bank',
                'label' => 'Enter Bank Invoice Details',
                'state' => $state('bank', $bankDone),
                'detail' => $bankDone ? ($item->bank_invoice_number ?: 'Completed') : 'In Progress',
            ],
            [
                'key' => 'company',
                'label' => 'Prepare Company Invoice',
                'state' => $state('company', $coDone),
                'detail' => $coDone
                    ? (($item->company_invoice_number ?: 'Sent').($item->company_invoice_sent_at ? ' · '.$item->company_invoice_sent_at->format('d M Y') : ''))
                    : 'Pending',
            ],
            [
                'key' => 'payin',
                'label' => 'Record Pay-in (Bank Payment)',
                'state' => $state('payin', $payinDone),
                'detail' => $payinDone ? 'Completed' : ($item->payin_status === 'Partial' ? 'Partial' : 'Pending'),
            ],
            [
                'key' => 'payout',
                'label' => 'Process Payout',
                'state' => $state('payout', $payoutDone),
                'detail' => $payoutDone
                    ? 'Completed'
                    : match ((string) $item->payout_request_status) {
                        'Awaiting BM' => 'Awaiting BM request',
                        'Requested' => 'Awaiting Accounts release',
                        'Released' => ($item->payout?->status ?: 'Pending'),
                        default => ($payinDone ? 'Awaiting BM request' : 'Pending'),
                    },
            ],
        ];
    }

    /**
     * @return array{key:string,label:string,action:?string}
     */
    public function nextAction(GoalAccountsItem $item): array
    {
        foreach ($this->workflowSteps($item) as $step) {
            if ($step['state'] === 'active') {
                return [
                    'key' => $step['key'],
                    'label' => match ($step['key']) {
                        'bank' => 'After saving the bank invoice details, prepare your company\'s invoice and send it to the bank.',
                        'company' => 'Prepare the company invoice and send it to the bank.',
                        'payin' => 'Record bank pay-in and confirm when fully received.',
                        'payout' => match ((string) $item->payout_request_status) {
                            'Awaiting BM', '' => 'Waiting for Branch Manager to raise payout request on the loan case.',
                            'Requested' => 'BM requested payout — review referral (if any) and release payout to branch.',
                            'Released' => 'Payout released — record branch payout when status is Eligible/Processing.',
                            default => ($item->payinCompleted()
                                ? 'Waiting for Branch Manager to raise payout request on the loan case.'
                                : 'Complete pay-in before BM can raise payout request.'),
                        },
                        default => $step['label'],
                    },
                    'action' => $step['key'],
                ];
            }
        }

        return [
            'key' => 'done',
            'label' => 'All workspace steps completed.',
            'action' => null,
        ];
    }

    public function invoiceLoanAmount(GoalAccountsItem $item): float
    {
        $item->loadMissing(['loanCase', 'disbursement']);
        $fromBank = (float) ($item->bank_loan_amount ?? 0);
        if ($fromBank > 0) {
            return round($fromBank, 2);
        }

        $fromDisb = (float) ($item->disbursement?->amount ?? 0);
        if ($fromDisb > 0) {
            return round($fromDisb, 2);
        }

        return round((float) ($item->loanCase?->loan_amount ?? 0), 2);
    }

    /**
     * @param  array{
     *   bank_invoice_number:string,
     *   bank_invoice_date:?string,
     *   loan_amount?:float|string,
     *   payin_pct:float|string,
     *   gst_pct:float|string,
     *   remarks?:?string,
     *   mode?:string
     * }  $data
     */
    public function saveBankInvoice(GoalAccountsItem $item, array $data, User $actor, ?UploadedFile $file = null): GoalAccountsItem
    {
        if ($item->payinCompleted() || $item->displayPayoutStatus() === 'Completed') {
            throw ValidationException::withMessages([
                'bank_invoice' => 'Bank invoice details are locked after Pay-in is completed.',
            ]);
        }

        $item->loadMissing(['loanCase', 'disbursement']);
        $mode = ($data['mode'] ?? 'continue') === 'draft' ? 'draft' : 'continue';

        $number = trim((string) ($data['bank_invoice_number'] ?? ''));
        if ($number === '') {
            throw ValidationException::withMessages([
                'bank_invoice_number' => 'Bank invoice number is required.',
            ]);
        }

        $payinPct = round((float) $data['payin_pct'], 4);
        $gstPct = round((float) $data['gst_pct'], 4);
        if ($payinPct < 0 || $payinPct > 100) {
            throw ValidationException::withMessages(['payin_pct' => 'Pay-in % must be between 0 and 100.']);
        }
        if ($gstPct < 0 || $gstPct > 100) {
            throw ValidationException::withMessages(['gst_pct' => 'GST % must be between 0 and 100.']);
        }

        $loanAmount = array_key_exists('loan_amount', $data) && $data['loan_amount'] !== null && $data['loan_amount'] !== ''
            ? round((float) $data['loan_amount'], 2)
            : $this->invoiceLoanAmount($item);
        if ($loanAmount <= 0) {
            throw ValidationException::withMessages([
                'loan_amount' => 'Enter the loan amount from the bank invoice.',
            ]);
        }
        $taxable = round($loanAmount * ($payinPct / 100), 2);
        $gstAmount = round($taxable * ($gstPct / 100), 2);
        $total = round($taxable + $gstAmount, 2);

        $path = $item->bank_invoice_path;
        if ($file) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            $path = $file->store('goal/accounts/bank-invoices', 'local');
        }

        $payload = [
            'bank_invoice_number' => $number,
            'bank_invoice_date' => $data['bank_invoice_date'] ?? null,
            'bank_invoice_path' => $path ?: $item->bank_invoice_path,
            'bank_loan_amount' => $loanAmount,
            'payin_pct_verified' => $payinPct,
            'gst_pct' => $gstPct,
            'gst_amount' => $gstAmount,
            'invoice_taxable_amount' => $taxable,
            'invoice_total_amount' => $total,
            'remarks' => $data['remarks'] ?? $item->remarks,
            'updated_by' => $actor->id,
        ];

        if ($mode === 'draft') {
            $payload['bank_invoice_status'] = $item->bankInvoiceReceived() ? 'Received' : 'Pending';
            $item->update($payload);

            if ($item->loanCase) {
                GoalAuditService::recordFinancial(
                    $item->loanCase,
                    GoalAuditService::TYPE_ACCOUNTS,
                    'Bank invoice draft saved',
                    $item->fresh(),
                    $actor,
                    ['to' => $payload['bank_invoice_status'], 'body' => $number]
                );
            }

            return $item->fresh(['payinReceipts', 'payout', 'disbursement', 'loanCase']);
        }

        $item->update($payload + [
            'bank_invoice_status' => 'Received',
            'bank_invoice_verified_at' => now(),
            'bank_invoice_verified_by' => $actor->id,
            // Dual-write for existing payout eligibility gate
            'report_number' => $number,
            'report_date' => $data['bank_invoice_date'] ?? $item->report_date,
            'report_document_path' => $path ?: ($item->bank_invoice_path ?: $item->report_document_path),
            'status' => $item->status === 'Approved' ? 'Approved' : 'Report Entered',
            'approved_by' => $item->status === 'Approved' ? $item->approved_by : null,
            'approved_at' => $item->status === 'Approved' ? $item->approved_at : null,
            'submitted_by' => $item->status === 'Approved' ? $item->submitted_by : null,
            'submitted_for_approval_at' => $item->status === 'Approved' ? $item->submitted_for_approval_at : null,
            'company_invoice_status' => in_array($item->company_invoice_status, ['Prepared', 'Sent'], true)
                ? $item->company_invoice_status
                : 'Draft',
        ]);

        if ($item->loanCase) {
            GoalAuditService::recordFinancial(
                $item->loanCase,
                GoalAuditService::TYPE_ACCOUNTS,
                'Bank invoice received',
                $item->fresh(),
                $actor,
                ['to' => 'Received', 'body' => $number.' · Total '.$total]
            );
            app(Pd01Service::class)->refreshPayoutEligibility($item->loanCase);
        }

        return $item->fresh(['payinReceipts', 'payout', 'disbursement', 'loanCase']);
    }

    public function suggestCompanyInvoiceNumber(GoalAccountsItem $item): string
    {
        return 'GLC/INV/'.now()->format('Y').'/'.str_pad((string) $item->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array{
     *   company_invoice_number?:?string,
     *   company_invoice_date?:?string,
     *   remarks?:?string,
     *   mode?:string
     * }  $data
     */
    public function saveCompanyInvoice(GoalAccountsItem $item, array $data, User $actor, ?UploadedFile $attachment = null): GoalAccountsItem
    {
        if ($item->payinCompleted() || $item->displayPayoutStatus() === 'Completed') {
            throw ValidationException::withMessages([
                'company_invoice' => 'Company invoice details are locked after Pay-in is completed.',
            ]);
        }

        if (! $item->bankInvoiceReceived()) {
            throw ValidationException::withMessages([
                'company_invoice' => 'Receive the bank invoice before preparing the company invoice.',
            ]);
        }

        $mode = ($data['mode'] ?? 'draft') === 'prepare' ? 'prepare' : 'draft';
        $number = trim((string) ($data['company_invoice_number'] ?? $item->company_invoice_number ?? ''));

        $date = ! empty($data['company_invoice_date'])
            ? $data['company_invoice_date']
            : null;

        $meta = is_array($item->workspace_meta) ? $item->workspace_meta : [];
        if ($attachment) {
            if (! empty($meta['company_attachment_path'])) {
                Storage::disk('local')->delete($meta['company_attachment_path']);
            }
            $meta['company_attachment_path'] = $attachment->store(
                'goal/accounts/company-attachments/'.$item->id,
                'local'
            );
            $meta['company_attachment_name'] = $attachment->getClientOriginalName();
        }
        if (array_key_exists('remarks', $data)) {
            $meta['company_invoice_remarks'] = $data['remarks'];
        }

        $payload = [
            'company_invoice_number' => $number,
            'company_invoice_date' => $date,
            'workspace_meta' => $meta,
            'updated_by' => $actor->id,
        ];

        if ($mode === 'prepare') {
            $payload['company_invoice_status'] = 'Sent';
            $payload['company_invoice_delivery_status'] = 'Manual';
            $payload['company_invoice_sent_at'] = $item->company_invoice_sent_at ?: now();
            $payload['company_invoice_sent_by'] = $item->company_invoice_sent_by ?: $actor->id;
        } elseif ($item->company_invoice_status !== 'Sent') {
            $payload['company_invoice_status'] = 'Draft';
            $payload['company_invoice_delivery_status'] = 'Pending';
        }

        $item->update($payload);
        $item = $item->fresh(['loanCase.orgUnit', 'disbursement', 'loanCase']);

        if ($item->loanCase) {
            GoalAuditService::recordFinancial(
                $item->loanCase,
                GoalAuditService::TYPE_ACCOUNTS,
                $mode === 'prepare' ? 'Company invoice saved' : 'Company invoice draft saved',
                $item->fresh(),
                $actor,
                ['to' => $item->fresh()->company_invoice_status, 'body' => $number]
            );
        }

        return $item->fresh();
    }

    /** @deprecated Use saveCompanyInvoice() */
    public function prepareCompanyInvoice(GoalAccountsItem $item, User $actor, ?string $invoiceDate = null): GoalAccountsItem
    {
        return $this->saveCompanyInvoice($item, [
            'company_invoice_date' => $invoiceDate,
            'company_invoice_number' => $item->company_invoice_number,
            'mode' => 'prepare',
        ], $actor);
    }

    public function companyInvoicePdfBinary(GoalAccountsItem $item): string
    {
        $item->loadMissing(['loanCase.orgUnit', 'disbursement']);
        if ($item->company_invoice_path && Storage::disk('local')->exists($item->company_invoice_path)) {
            return (string) Storage::disk('local')->get($item->company_invoice_path);
        }

        return $this->renderCompanyInvoicePdf($item);
    }

    public function renderCompanyInvoicePdf(GoalAccountsItem $item): string
    {
        $item->loadMissing(['loanCase.orgUnit', 'disbursement']);
        $company = Company::query()->first();
        $html = view('goal.accounts.pdf.company_invoice', [
            'item' => $item,
            'case' => $item->loanCase,
            'disb' => $item->disbursement,
            'company' => $company,
        ])->render();

        return MpdfDocument::binary($html);
    }

    /**
     * @param  array{to?:?string,subject?:?string,body?:?string,confirm?:mixed}  $data
     */
    public function sendCompanyInvoice(GoalAccountsItem $item, array $data, User $actor): GoalAccountsItem
    {
        if (! $item->bankInvoiceReceived()) {
            throw ValidationException::withMessages([
                'company_invoice' => 'Bank invoice must be received first.',
            ]);
        }
        if (! ($data['confirm'] ?? false)) {
            throw ValidationException::withMessages([
                'confirm' => 'Confirm sending the company invoice to the bank.',
            ]);
        }

        // Persist latest invoice fields and regenerate PDF before send.
        $item = $this->saveCompanyInvoice($item, [
            'company_invoice_number' => $data['company_invoice_number'] ?? $item->company_invoice_number,
            'company_invoice_date' => $data['company_invoice_date'] ?? optional($item->company_invoice_date)->toDateString(),
            'remarks' => $data['remarks'] ?? (is_array($item->workspace_meta) ? ($item->workspace_meta['company_invoice_remarks'] ?? null) : null),
            'mode' => 'prepare',
        ], $actor);

        $to = trim((string) ($data['to'] ?? $this->defaultBankerEmail($item) ?? ''));
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'to' => 'A valid banker email is required.',
            ]);
        }

        $subject = trim((string) ($data['subject'] ?? ''))
            ?: ('Company Invoice '.$item->company_invoice_number.' — '.($item->loanCase?->case_no ?: 'Case'));
        $body = trim((string) ($data['body'] ?? ''))
            ?: ("Dear Banker,\n\nPlease find attached our company invoice for the disbursed case.\n\nRegards,\nAccounts Team");

        $binary = $this->companyInvoicePdfBinary($item);
        $filename = ($item->company_invoice_number ?: 'company-invoice').'.pdf';

        try {
            Mail::to($to)->send(new GoalAccountsCompanyInvoiceMail(
                $item,
                $item->loanCase,
                $subject,
                $body,
                $binary,
                $filename,
            ));
            $delivery = 'Sent';
        } catch (\Throwable $e) {
            $item->update([
                'company_invoice_delivery_status' => 'Failed',
                'company_invoice_to' => $to,
                'updated_by' => $actor->id,
            ]);
            throw ValidationException::withMessages([
                'to' => 'Failed to send invoice email: '.$e->getMessage(),
            ]);
        }

        $item->update([
            'company_invoice_status' => 'Sent',
            'company_invoice_delivery_status' => $delivery,
            'company_invoice_sent_at' => now(),
            'company_invoice_sent_by' => $actor->id,
            'company_invoice_to' => $to,
            'updated_by' => $actor->id,
        ]);

        if ($item->loanCase) {
            GoalAuditService::recordFinancial(
                $item->loanCase,
                GoalAuditService::TYPE_ACCOUNTS,
                'Company invoice sent to bank',
                $item->fresh(),
                $actor,
                ['to' => 'Sent', 'body' => $to.' · PDF '.$item->company_invoice_path]
            );
        }

        return $item->fresh();
    }

    public function defaultBankerEmail(GoalAccountsItem $item): ?string
    {
        $item->loadMissing(['disbursement.application', 'loanCase.bankApplications']);
        $app = $item->disbursement?->application
            ?: $item->loanCase?->bankApplications?->sortByDesc('id')->first();
        $stages = is_array($app?->process_stages) ? $app->process_stages : [];
        $disb = is_array($stages['disbursement'] ?? null) ? $stages['disbursement'] : [];

        foreach ([
            $disb['banker_mail'] ?? null,
            $disb['banker_email'] ?? null,
            $app?->banker_email,
        ] as $email) {
            if (filled($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return (string) $email;
            }
        }

        return null;
    }

    /**
     * @param  array{
     *   amount:float|string,
     *   received_on:string,
     *   reference?:?string,
     *   payment_mode?:?string,
     *   remarks?:?string,
     *   mark_completed?:mixed
     * }  $data
     */
    public function recordPayin(GoalAccountsItem $item, array $data, User $actor, ?UploadedFile $file = null): GoalAccountsPayinReceipt
    {
        if (! $item->bankInvoiceReceived()) {
            throw ValidationException::withMessages([
                'amount' => 'Receive the bank invoice before recording pay-in.',
            ]);
        }
        if (! $item->companyInvoiceSent()) {
            throw ValidationException::withMessages([
                'amount' => 'Send the company invoice before recording pay-in.',
            ]);
        }

        $amount = round((float) $data['amount'], 2);
        if ($amount < self::TOLERANCE) {
            throw ValidationException::withMessages([
                'amount' => 'Received amount must be greater than zero.',
            ]);
        }

        $expected = (float) ($item->invoice_total_amount
            ?: (is_array($item->loanCase?->branch_mis) ? ($item->loanCase->branch_mis['payin_amt'] ?? 0) : 0));

        return DB::transaction(function () use ($item, $data, $actor, $file, $amount, $expected) {
            $item = GoalAccountsItem::query()->lockForUpdate()->findOrFail($item->id);

            $path = null;
            if ($file) {
                $path = $file->store('goal/accounts/payin-receipts/'.$item->id, 'local');
            }

            $receipt = GoalAccountsPayinReceipt::create([
                'goal_accounts_item_id' => $item->id,
                'amount' => $amount,
                'received_on' => $data['received_on'],
                'reference' => $data['reference'] ?? null,
                'payment_mode' => $data['payment_mode'] ?? null,
                'document_path' => $path,
                'remarks' => $data['remarks'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            $received = round((float) $item->payinReceipts()->sum('amount'), 2);
            $outstanding = round(max(0, $expected - $received), 2);
            $markCompleted = (bool) ($data['mark_completed'] ?? false);

            if ($outstanding <= self::TOLERANCE) {
                if (array_key_exists('mark_completed', $data) && ! $markCompleted) {
                    throw ValidationException::withMessages([
                        'mark_completed' => 'Confirm pay-in completion to mark status Completed.',
                    ]);
                }
                $status = 'Completed';
            } else {
                $status = 'Partial';
            }

            $payload = [
                'payin_status' => $status,
                'updated_by' => $actor->id,
            ];
            if ($status === 'Completed' && ! $item->payoutRequestRaised()) {
                $payload['payout_request_status'] = 'Awaiting BM';
            }

            $item->update($payload);

            if ($item->loanCase) {
                GoalAuditService::recordFinancial(
                    $item->loanCase,
                    GoalAuditService::TYPE_ACCOUNTS,
                    'Pay-in receipt recorded',
                    $item->fresh(),
                    $actor,
                    ['to' => $status, 'body' => 'Received '.$amount]
                );
            }

            $fresh = $item->fresh(['loanCase', 'payout']);
            if ($status === 'Completed') {
                $this->notifyBmPayinCompleted($fresh);
                if ($fresh->loanCase) {
                    app(Pd01Service::class)->refreshPayoutEligibility($fresh->loanCase);
                    app(GoalPayoutSplitService::class)->autoSplitOnPayinCompleted($fresh, $actor, $received);
                }
            }

            return $receipt;
        });
    }

    public function notifyBmPayinCompleted(GoalAccountsItem $item): void
    {
        $item->loadMissing('loanCase');
        $case = $item->loanCase;
        if (! $case) {
            return;
        }

        $label = ($case->case_no ?: 'Case').' · '.($case->customer_name ?: 'Customer');
        if ($case->isNoPayoutSource()) {
            $sourceLabel = $case->isDirectSource() ? 'Direct Source' : 'VRM Source';
            $url = route('goal.cases.show', $case).'?tab=overview';
            $title = 'Pay-in completed — no payout request needed';
            $message = $label.' · Bank pay-in is complete. No payout request is needed for this '.$sourceLabel.' case.';
        } else {
            $url = route('goal.cases.show', $case).'?tab=overview#bm-payout-request';
            $title = 'Pay-in completed — raise payout request';
            $message = $label.' · Bank pay-in is complete. Review and raise payout request for Accounts.';
        }

        foreach (GoalNotify::escalationRecipients($case, 'bm') as $bm) {
            GoalNotify::send(
                $bm,
                $title,
                $message,
                $url,
                'payin-complete-'.$item->id,
                'payout',
                $case->case_no,
                true
            );
        }

        // Also notify case owner when they are not already in BM recipients.
        if ($case->owner_id) {
            $owner = User::query()->find((int) $case->owner_id);
            if ($owner && (int) ($owner->crm_role_type ?? 0) === 8) {
                GoalNotify::send(
                    $owner,
                    $title,
                    $message,
                    $url,
                    'payin-complete-owner-'.$item->id,
                    'payout',
                    $case->case_no,
                    true
                );
            }
        }
    }

    /**
     * @param  array{
     *   referral_pct?:float|string|null,
     *   referral_name?:?string,
     *   referral_note?:?string,
     *   payout_request_note?:?string
     * }  $data
     */
    public function submitPayoutRequest(GoalAccountsItem $item, array $data, User $actor): GoalAccountsItem
    {
        if (! $item->payinCompleted()) {
            throw ValidationException::withMessages([
                'payout_request' => 'Pay-in must be completed before raising a payout request.',
            ]);
        }
        if ($item->payoutRequestReleased()) {
            throw ValidationException::withMessages([
                'payout_request' => 'Payout is already released by Accounts.',
            ]);
        }

        $referralPct = isset($data['referral_pct']) && $data['referral_pct'] !== '' && $data['referral_pct'] !== null
            ? round((float) $data['referral_pct'], 4)
            : null;
        if ($referralPct !== null && ($referralPct < 0 || $referralPct > 100)) {
            throw ValidationException::withMessages([
                'referral_pct' => 'Referral % must be between 0 and 100.',
            ]);
        }

        $item->update([
            'payout_request_status' => 'Requested',
            'referral_pct' => $referralPct,
            'referral_name' => filled($data['referral_name'] ?? null) ? trim((string) $data['referral_name']) : null,
            'referral_note' => filled($data['referral_note'] ?? null) ? trim((string) $data['referral_note']) : null,
            'payout_request_note' => filled($data['payout_request_note'] ?? null) ? trim((string) $data['payout_request_note']) : null,
            'payout_requested_at' => now(),
            'payout_requested_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        // Clear any prior rejection metadata on resubmission
        $metaClear = is_array($item->workspace_meta) ? $item->workspace_meta : [];
        if (isset($metaClear['payout_reject_reason'])) {
            unset($metaClear['payout_reject_reason'], $metaClear['payout_rejected_at'], $metaClear['payout_rejected_by']);
            $item->workspace_meta = $metaClear;
            $item->save();
        }

        // Sync Connector % -> Payout %, Expected Payout, and Net Revenue when BM raises request
        $item->loadMissing(['loanCase', 'disbursement', 'payout']);
        if ($referralPct !== null && $item->loanCase && ! $item->loanCase->isNoPayoutSource()) {
            $baseLoan = (float) ($item->disbursement?->amount ?? $item->loanCase->sanctioned_amount ?? $item->loanCase->loan_amount ?? 0);
            $expected = round($baseLoan * ($referralPct / 100), 2);
            $mis = is_array($item->loanCase->branch_mis) ? $item->loanCase->branch_mis : [];
            $mis['payout_pct'] = $referralPct;
            $mis['payout_amt'] = $expected;
            $mis['payout_amount'] = $expected;
            $item->loanCase->branch_mis = app(\App\Services\Goal\GoalBranchMisService::class)->apply($item->loanCase, $mis);
            $item->loanCase->save();

            if ($item->payout && $item->payout->status !== 'Paid') {
                $item->payout->expected_amount = $expected;
                $item->payout->save();
            }
        }

        $item = $item->fresh(['loanCase', 'payoutRequester']);
        if ($item->loanCase) {
            GoalAuditService::recordFinancial(
                $item->loanCase,
                GoalAuditService::TYPE_ACCOUNTS,
                'BM payout request raised',
                $item,
                $actor,
                [
                    'to' => 'Requested',
                    'body' => trim(($item->referral_name ? 'Referral '.$item->referral_name.' '.$item->referral_pct.'%' : 'No referral').' · '.($item->payout_request_note ?: '')),
                ]
            );

            // Notify Accounts users in scope (queue permission holders in same org tree is heavy — notify via case URL to accounts item).
            $accountsUsers = User::query()
                ->where('status', 1)
                ->where(function ($q) {
                    $q->where('crm_role_type', 14)
                        ->orWhere('crm_page_right', 'like', '%accounts_queue_guard%');
                })
                ->limit(25)
                ->get();

            $url = route('goal.accounts.show', $item);
            foreach ($accountsUsers as $accUser) {
                GoalNotify::send(
                    $accUser,
                    'Payout request from BM',
                    ($item->loanCase->case_no ?: 'Case').' · '.($item->loanCase->customer_name ?: 'Customer')
                        .' · BM raised payout request. Review and release when ready.',
                    $url,
                    'bm-payout-request-'.$item->id,
                    'payout',
                    $item->loanCase->case_no,
                    true
                );
            }

            app(Pd01Service::class)->refreshPayoutEligibility($item->loanCase);
        }

        return $item;
    }

    public function rejectPayoutRequest(GoalAccountsItem $item, string $reason, User $actor): GoalAccountsItem
    {
        if ($item->payoutRequestReleased()) {
            throw ValidationException::withMessages([
                'reject_reason' => 'Payout is already released and cannot be rejected.',
            ]);
        }

        $reason = trim($reason);
        $meta = is_array($item->workspace_meta) ? $item->workspace_meta : [];
        $meta['payout_reject_reason'] = $reason;
        $meta['payout_rejected_at'] = now()->toDateTimeString();
        $meta['payout_rejected_by'] = $actor->id;

        $item->update([
            'payout_request_status' => 'Rejected',
            'workspace_meta' => $meta,
            'updated_by' => $actor->id,
        ]);

        $item = $item->fresh(['loanCase', 'payoutRequester']);
        if ($item->loanCase) {
            GoalAuditService::recordFinancial(
                $item->loanCase,
                GoalAuditService::TYPE_ACCOUNTS,
                'BM payout request rejected',
                $item,
                $actor,
                [
                    'to' => 'Rejected',
                    'body' => $reason,
                ]
            );

            $notifyIds = array_values(array_unique(array_filter([
                (int) ($item->payout_requested_by ?? 0),
                (int) ($item->loanCase->branch_manager_id ?? 0),
            ])));
            if ($notifyIds !== []) {
                $caseNo = $item->loanCase->case_no ?: 'Case #'.$item->loanCase->id;
                $url = route('goal.cases.show', $item->loanCase).'#bm-payout-request';
                foreach ($notifyIds as $uid) {
                    \App\Models\GoalNotification::notify(
                        $uid,
                        'Payout Request Rejected — '.$caseNo,
                        'Accounts rejected the BM payout request. Reason: '.$reason,
                        'warning',
                        $url
                    );
                }
            }
        }

        return $item;
    }

    public function releasePayoutRequest(GoalAccountsItem $item, User $actor, ?string $note = null): GoalAccountsItem
    {
        if (! $item->payoutRequestRaised() || $item->payout_request_status !== 'Requested') {
            throw ValidationException::withMessages([
                'payout_request' => 'BM must raise a payout request before Accounts can release.',
            ]);
        }
        if (! $item->hasReportNumber()) {
            throw ValidationException::withMessages([
                'payout_request' => 'Bank invoice / report number is required before release.',
            ]);
        }

        $item->update([
            'payout_request_status' => 'Released',
            'payout_released_at' => now(),
            'payout_released_by' => $actor->id,
            'status' => 'Approved',
            'approved_at' => $item->approved_at ?: now(),
            'approved_by' => $item->approved_by ?: $actor->id,
            'updated_by' => $actor->id,
            'payout_request_note' => $note !== null && $note !== ''
                ? trim(($item->payout_request_note ? $item->payout_request_note."\n" : '').'Accounts: '.$note)
                : $item->payout_request_note,
        ]);

        $item = $item->fresh(['loanCase']);
        if ($item->loanCase) {
            GoalAuditService::recordFinancial(
                $item->loanCase,
                GoalAuditService::TYPE_ACCOUNTS,
                'Accounts released payout to branch',
                $item,
                $actor,
                ['to' => 'Released', 'body' => $note]
            );

            foreach (GoalNotify::escalationRecipients($item->loanCase, 'bm') as $bm) {
                GoalNotify::send(
                    $bm,
                    'Payout released by Accounts',
                    ($item->loanCase->case_no ?: 'Case').' · Accounts released payout. Branch payout can proceed.',
                    route('goal.cases.show', $item->loanCase).'?tab=overview#bm-payout-request',
                    'payout-released-'.$item->id,
                    'payout',
                    $item->loanCase->case_no,
                    true
                );
            }

            app(Pd01Service::class)->refreshPayoutEligibility($item->loanCase);
        }

        return $item;
    }

    /**
     * @return array{expected:float,received:float,outstanding:float,status:string}
     */
    public function payinSummary(GoalAccountsItem $item): array
    {
        $item->loadMissing('payinReceipts');
        $expected = (float) ($item->invoice_total_amount
            ?: (is_array($item->loanCase?->branch_mis) ? ($item->loanCase->branch_mis['payin_amt'] ?? 0) : 0));
        $received = round((float) $item->payinReceipts->sum('amount'), 2);

        return [
            'expected' => $expected,
            'received' => $received,
            'outstanding' => round(max(0, $expected - $received), 2),
            'status' => (string) ($item->payin_status ?: 'Pending'),
        ];
    }

    /**
     * @return list<array{label:string,url:?string,meta:?string}>
     */
    public function documents(GoalAccountsItem $item): array
    {
        $item->loadMissing(['payinReceipts', 'payout.receipts']);
        $docs = [];
        $disk = Storage::disk('local');
        $hasFile = static fn (?string $path): bool => ! empty($path) && $disk->exists($path) && $disk->size($path) > 0;

        if ($hasFile($item->bank_invoice_path)) {
            $docs[] = [
                'label' => 'Bank Invoice',
                'url' => route('goal.accounts.documents.bank-invoice', $item),
                'meta' => $item->bank_invoice_number,
            ];
        }
        $meta = is_array($item->workspace_meta) ? $item->workspace_meta : [];
        if ($hasFile($meta['company_attachment_path'] ?? null)) {
            $docs[] = [
                'label' => 'Company Invoice',
                'url' => route('goal.accounts.documents.company-attachment', $item),
                'meta' => $meta['company_attachment_name'] ?? $item->company_invoice_number,
            ];
        }
        foreach ($item->payinReceipts as $i => $r) {
            if ($hasFile($r->document_path)) {
                $docs[] = [
                    'label' => 'Pay-in Proof #'.($i + 1),
                    'url' => route('goal.accounts.documents.payin', [$item, $r]),
                    'meta' => $r->reference,
                ];
            }
        }
        foreach (($item->payout?->receipts ?? collect()) as $i => $r) {
            if ($hasFile($r->document_path)) {
                $docs[] = [
                    'label' => 'Payout Proof #'.($i + 1),
                    'url' => route('goal.accounts.documents.payout-receipt', [$item, $r]),
                    'meta' => $r->reference,
                ];
            }
        }

        return $docs;
    }
}
