<?php

namespace App\Services\Goal;

use App\Exports\GoalPmsBankMailExport;
use App\Helpers\MoneyFormatter;
use App\Mail\GoalPmsBankMail;
use App\Models\GoalPmsActivityLog;
use App\Models\GoalPmsAssignmentHistory;
use App\Models\GoalPmsFollowup;
use App\Models\GoalPmsItem;
use App\Models\GoalPmsVerification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class GoalPmsQueueService
{
    public function validatedFilters(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:120',
            'tab' => 'nullable|in:all,pending,awaiting_bank,verified,rejected,followups_due,overdue',
            'status' => 'nullable|string|max:40',
            'branch_id' => 'nullable|integer',
            'assigned_to' => 'nullable|integer',
            'product' => 'nullable|string|max:120',
            'verification_status' => 'nullable|string|max:40',
            'followup_status' => 'nullable|in:Scheduled,Due,In Progress,Completed,Overdue,Cancelled',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'sort' => 'nullable|in:newest,oldest,amount_desc,amount_asc,followup_asc',
            'selected' => 'nullable|integer',
            'format' => 'nullable|in:csv,xlsx,pdf',
        ]);
    }

    public function applyFilters(Builder $query, array $filters): Builder
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $tab = $filters['tab'] ?? 'all';
        $status = $filters['verification_status'] ?? ($filters['status'] ?? null);
        $branchId = $filters['branch_id'] ?? null;
        $assignedTo = $filters['assigned_to'] ?? null;
        $product = trim((string) ($filters['product'] ?? ''));
        $followupStatus = $filters['followup_status'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $sort = $filters['sort'] ?? 'newest';

        $query
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->whereHas('loanCase', function (Builder $c) use ($q) {
                    $c->where('case_no', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('product', 'like', "%{$q}%");
                });
            })
            ->when($branchId, fn (Builder $query) => $query->whereHas(
                'loanCase',
                fn (Builder $c) => $c->where('goal_org_unit_id', (int) $branchId)
            ))
            ->when($assignedTo, fn (Builder $query) => $query->where('assigned_to', (int) $assignedTo))
            ->when($product !== '', fn (Builder $query) => $query->whereHas(
                'loanCase',
                fn (Builder $c) => $c->where('product', 'like', "%{$product}%")
            ))
            ->when($dateFrom || $dateTo, function (Builder $query) use ($dateFrom, $dateTo) {
                $query->whereHas('disbursement', function (Builder $d) use ($dateFrom, $dateTo) {
                    if ($dateFrom) {
                        $d->whereDate('disbursed_on', '>=', $dateFrom);
                    }
                    if ($dateTo) {
                        $d->whereDate('disbursed_on', '<=', $dateTo);
                    }
                });
            })
            ->when($status, function (Builder $query) use ($status) {
                if ($status === 'pending' || $status === 'Pending Verification') {
                    $query->whereIn('status', ['Pending', 'Pending Verification']);
                } else {
                    $query->where('status', $status);
                }
            });

        $this->applyTab($query, $tab);
        $this->applyFollowupStatusFilter($query, $followupStatus);
        $this->applySort($query, $sort);

        return $query;
    }

    public function applyTab(Builder $query, ?string $tab): void
    {
        $tab = $tab ?: 'all';
        if ($tab === 'pending') {
            $query->whereIn('status', ['Pending', 'Pending Verification', 'In Progress']);
        } elseif ($tab === 'awaiting_bank') {
            $query->where('status', 'Awaiting Bank Reply');
        } elseif ($tab === 'verified') {
            $query->where('status', 'Verified');
        } elseif ($tab === 'rejected') {
            $query->where('status', 'Rejected');
        } elseif ($tab === 'followups_due') {
            $query->where(function (Builder $q) {
                $q->where('status', 'Follow-up Due')
                    ->orWhereHas('followups', function (Builder $f) {
                        $f->whereNotIn('status', ['Completed', 'Cancelled'])
                            ->whereDate('scheduled_date', '<=', now()->toDateString())
                            ->whereDate('scheduled_date', '>=', now()->toDateString());
                    });
            });
        } elseif ($tab === 'overdue') {
            $query->whereHas('followups', function (Builder $f) {
                $f->whereNotIn('status', ['Completed', 'Cancelled'])
                    ->where(function (Builder $inner) {
                        $inner->whereDate('scheduled_date', '<', now()->toDateString())
                            ->orWhere(function (Builder $sameDay) {
                                $sameDay->whereDate('scheduled_date', now()->toDateString())
                                    ->whereNotNull('scheduled_time')
                                    ->where('scheduled_time', '<', now()->format('H:i:s'));
                            });
                    });
            });
        }
    }

    protected function applyFollowupStatusFilter(Builder $query, ?string $status): void
    {
        if (! $status) {
            return;
        }
        if ($status === 'Overdue') {
            $query->whereHas('followups', function (Builder $f) {
                $f->whereNotIn('status', ['Completed', 'Cancelled'])
                    ->whereDate('scheduled_date', '<', now()->toDateString());
            });

            return;
        }
        if ($status === 'Due') {
            $query->whereHas('followups', function (Builder $f) {
                $f->whereNotIn('status', ['Completed', 'Cancelled'])
                    ->whereDate('scheduled_date', now()->toDateString());
            });

            return;
        }
        $query->whereHas('followups', fn (Builder $f) => $f->where('status', $status));
    }

    protected function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'oldest' => $query->orderBy('id'),
            'amount_desc' => $query->orderByDesc(
                \App\Models\GoalDisbursement::select('amount')
                    ->whereColumn('goal_disbursements.id', 'goal_pms_items.goal_disbursement_id')
                    ->limit(1)
            ),
            'amount_asc' => $query->orderBy(
                \App\Models\GoalDisbursement::select('amount')
                    ->whereColumn('goal_disbursements.id', 'goal_pms_items.goal_disbursement_id')
                    ->limit(1)
            ),
            'followup_asc' => $query->orderBy('follow_up_at'),
            default => $query->latest('id'),
        };
    }

    /**
     * @return array{pending:int,awaiting_bank:int,rejected:int,verified_month:int,followups_due:int,overdue:int,all:int,verified:int}
     */
    public function kpis(Builder $scopedBase): array
    {
        $pending = (clone $scopedBase)->whereIn('status', ['Pending', 'Pending Verification', 'In Progress'])->count();
        $awaitingBank = (clone $scopedBase)->where('status', 'Awaiting Bank Reply')->count();
        $rejected = (clone $scopedBase)->where('status', 'Rejected')->count();
        $verified = (clone $scopedBase)->where('status', 'Verified')->count();
        $verifiedMonth = (clone $scopedBase)
            ->where('status', 'Verified')
            ->whereNotNull('verified_at')
            ->whereBetween('verified_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();
        $all = (clone $scopedBase)->count();

        $followupsDue = GoalPmsFollowup::query()
            ->whereIn('goal_pms_item_id', (clone $scopedBase)->select('goal_pms_items.id'))
            ->whereNotIn('status', ['Completed', 'Cancelled'])
            ->whereDate('scheduled_date', now()->toDateString())
            ->count();

        $overdue = GoalPmsFollowup::query()
            ->whereIn('goal_pms_item_id', (clone $scopedBase)->select('goal_pms_items.id'))
            ->whereNotIn('status', ['Completed', 'Cancelled'])
            ->whereDate('scheduled_date', '<', now()->toDateString())
            ->count();

        // Also count items with status Follow-up Due and due today (legacy).
        $legacyDue = (clone $scopedBase)
            ->where('status', 'Follow-up Due')
            ->whereDate('follow_up_at', '<=', now()->toDateString())
            ->count();

        return [
            'all' => $all,
            'pending' => $pending,
            'awaiting_bank' => $awaitingBank,
            'rejected' => $rejected,
            'verified' => $verified,
            'verified_month' => $verifiedMonth,
            'followups_due' => max($followupsDue, $legacyDue),
            'overdue' => $overdue,
        ];
    }

    public function tabCounts(Builder $scopedBase): array
    {
        $kpis = $this->kpis($scopedBase);
        $followupsDueItems = (clone $scopedBase)->where(function (Builder $q) {
            $q->where('status', 'Follow-up Due')
                ->orWhereHas('followups', function (Builder $f) {
                    $f->whereNotIn('status', ['Completed', 'Cancelled'])
                        ->whereDate('scheduled_date', now()->toDateString());
                });
        })->count();
        $overdueItems = (clone $scopedBase)->whereHas('followups', function (Builder $f) {
            $f->whereNotIn('status', ['Completed', 'Cancelled'])
                ->whereDate('scheduled_date', '<', now()->toDateString());
        })->count();

        return [
            'all' => $kpis['all'],
            'pending' => $kpis['pending'],
            'awaiting_bank' => $kpis['awaiting_bank'],
            'rejected' => $kpis['rejected'],
            'verified' => $kpis['verified'],
            'followups_due' => $followupsDueItems,
            'overdue' => $overdueItems,
        ];
    }

    public function log(
        GoalPmsItem $item,
        string $activityType,
        string $description,
        ?User $actor = null,
        ?string $old = null,
        ?string $new = null
    ): void {
        GoalPmsActivityLog::create([
            'goal_pms_item_id' => $item->id,
            'goal_loan_case_id' => $item->goal_loan_case_id,
            'user_id' => $actor?->id,
            'activity_type' => $activityType,
            'description' => $description,
            'old_value' => $old,
            'new_value' => $new,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }

    public function startVerification(GoalPmsItem $item, User $actor): GoalPmsItem
    {
        if (! $item->canStartVerification() && $item->status !== 'In Progress') {
            throw new RuntimeException('Verification cannot be started for this status.');
        }
        if ($item->status === 'Verified' || $item->status === 'Closed') {
            throw new RuntimeException('Completed PMS records cannot be reopened.');
        }

        $old = $item->status;
        $item->update([
            'status' => 'In Progress',
            'verification_started_at' => $item->verification_started_at ?: now(),
            'assigned_to' => $item->assigned_to ?: $actor->id,
        ]);

        GoalPmsVerification::create([
            'goal_pms_item_id' => $item->id,
            'verification_result' => 'In Progress',
            'verification_remarks' => 'Verification started',
            'verified_by' => $actor->id,
            'verified_at' => now(),
        ]);

        $this->log($item, 'verification_started', 'Verification started', $actor, $old, 'In Progress');
        $this->auditCase($item, 'PMS verification started', $actor, ['to' => 'In Progress']);

        return $item->fresh();
    }

    public function completeVerification(GoalPmsItem $item, User $actor, array $data, Pd01Service $pd01): GoalPmsItem
    {
        if (! $item->canCompleteVerification()) {
            throw new RuntimeException(
                ! $item->hasBankMailBeenSent()
                    ? 'Send the empty Excel template to the banker first.'
                    : (! $item->hasBankReply()
                        ? 'Upload the bank reply Excel before approving or rejecting.'
                        : 'This PMS item cannot be verified in its current status.')
            );
        }

        $result = $data['verification_result'] ?? 'Verified';
        $remarks = trim((string) ($data['verification_remarks'] ?? $data['notes'] ?? ''));

        if ($result === 'Rejected' && $remarks === '') {
            throw new RuntimeException('Reject reason is required when result is Rejected.');
        }
        if ($result === 'On Hold' && $remarks === '') {
            throw new RuntimeException('Remarks are required for On Hold.');
        }

        return DB::transaction(function () use ($item, $actor, $result, $remarks, $data, $pd01) {
            $old = $item->status;
            $updates = [
                'status' => $result === 'Verified' ? 'Verified' : $result,
                'verification_remarks' => $remarks ?: null,
                'notes' => $remarks ?: ($data['notes'] ?? $item->notes),
                'activity_type' => $data['activity_type'] ?? $item->activity_type,
                'referral_org_unit_id' => $data['referral_org_unit_id'] ?? $item->referral_org_unit_id,
                'follow_up_at' => $data['follow_up_at'] ?? $item->follow_up_at,
                'assigned_to' => $item->assigned_to ?: $actor->id,
            ];

            if ($result === 'Verified') {
                $updates['verified_by'] = $actor->id;
                $updates['verified_at'] = now();
                $updates['verification_started_at'] = $item->verification_started_at ?: now();
                $updates['bank_reject_reason'] = null;
            }

            if ($result === 'Rejected') {
                $updates['bank_reject_reason'] = $remarks;
                $updates['verified_by'] = null;
                $updates['verified_at'] = null;
                if (! empty($data['bank_reject_attachment_path'])) {
                    $updates['bank_reject_attachment_path'] = $data['bank_reject_attachment_path'];
                    $updates['bank_reject_attachment_name'] = $data['bank_reject_attachment_name'] ?? null;
                }
            }

            if ($result === 'Verified' && is_array($item->bank_reply_data) && $item->bank_reply_data !== []) {
                $this->applyBankReplyToCaseMis($item, $item->bank_reply_data);
            }

            if ($result === 'Verified' && ! empty($data['follow_up_at'])) {
                $updates['follow_up_at'] = $data['follow_up_at'];
                // Still mark verified fields so payout eligibility can unlock.
                $updates['verified_by'] = $actor->id;
                $updates['verified_at'] = now();
                // Keep payout gate on Verified — prefer status Verified and schedule follow-up separately.
                $updates['status'] = 'Verified';
            }

            $item->update($updates);

            GoalPmsVerification::create([
                'goal_pms_item_id' => $item->id,
                'verification_result' => $result,
                'verification_remarks' => $remarks ?: null,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $case = $item->loanCase;
            if ($case && $result === 'Verified') {
                $pd01->refreshPayoutEligibility($case);
                // Post provisional REV-01 to ledger after PMS approval (still excluded from revenue Achieved;
                // revenue Achieved comes from Accounts pay-in / revenue split).
                $pd01->recognizeRevenueAfterPmsVerified($item->fresh(), $actor);
            }

            $activity = match ($result) {
                'Rejected' => 'verification_rejected',
                'On Hold' => 'verification_on_hold',
                default => 'verification_completed',
            };
            $this->log($item, $activity, 'Verification '.$result, $actor, $old, $item->status);
            $this->auditCase($item, 'PMS '.$result, $actor, ['to' => $item->status, 'body' => $remarks ?: null]);

            if ($case && $item->assigned_to) {
                $assignee = User::find($item->assigned_to);
                GoalNotify::send(
                    $assignee,
                    'PMS verification '.$result,
                    ($case->case_no ?: 'Case').' — '.$result,
                    route('goal.pms.show', $item),
                    'pms-verify-'.$item->id.'-'.$result,
                    'pd01',
                    $case->case_no
                );
            }

            if ($case && $result === 'Rejected') {
                $this->notifyHandlersOfRejection($item->fresh(), $actor, $remarks);
            }

            return $item->fresh();
        });
    }

    /**
     * Email Mail-to-Bank Excel to banker via Laravel Mail / SMTP.
     *
     * @param  array{to:string,cc?:string|null,subject?:string|null,body?:string|null}  $data
     */
    /**
     * Customer snapshot included in banker mail (body + HTML template).
     *
     * @return array{
     *     case_no:string,
     *     customer_name:string,
     *     loan_account_number:string,
     *     disbursement_amount:string,
     *     disbursement_date:string,
     *     product:string,
     *     lender:string
     * }
     */
    public function bankMailCustomerSnapshot(GoalPmsItem $item): array
    {
        $item->loadMissing(['loanCase.bankApplications', 'disbursement']);
        $case = $item->loanCase;
        $disb = $item->disbursement;
        $mis = is_array($case?->branch_mis) ? $case->branch_mis : [];

        // Prefer Branch MIS LAN; fall back to Bank Login ID (application_ref).
        $lan = trim((string) ($mis['lan_number'] ?? ''));
        $bankLoginId = '';
        if ($case) {
            $bankLoginApp = $case->bankApplications
                ?->sortByDesc('id')
                ->first(fn ($ba) => filled($ba->application_ref));
            $bankLoginId = trim((string) (
                $bankLoginApp?->application_ref
                ?: ($case->application_ref ?? '')
            ));
        }
        if ($lan === '' && $bankLoginId !== '') {
            $lan = $bankLoginId;
        }

        $amount = $disb?->amount ?? ($mis['disb_amount'] ?? $mis['disb_amt'] ?? null);
        $dateRaw = $disb?->disbursed_on ?? ($mis['disb_date'] ?? null);
        $dateLabel = '—';
        if ($dateRaw) {
            try {
                $dateLabel = Carbon::parse($dateRaw)->format('d M Y');
            } catch (\Throwable) {
                $dateLabel = (string) $dateRaw;
            }
        }

        return [
            'case_no' => (string) ($case?->case_no ?: '—'),
            'customer_name' => (string) ($case?->customer_name ?: '—'),
            'loan_account_number' => $lan !== '' ? $lan : '—',
            'bank_login_id' => $bankLoginId !== '' ? $bankLoginId : '—',
            'disbursement_amount' => $amount !== null && $amount !== ''
                ? '₹ '.number_format((float) $amount, 0)
                : '—',
            'disbursement_date' => $dateLabel,
            'product' => (string) ($case?->product ?: '—'),
            'lender' => (string) ($case?->lender_name ?: '—'),
        ];
    }

    public function defaultBankMailBody(GoalPmsItem $item): string
    {
        $s = $this->bankMailCustomerSnapshot($item);

        return "Dear Banker,\n\n"
            ."Please find attached an empty Mail-to-Bank Excel template. Kindly fill all fields in the sheet and reply with the completed Excel.\n\n"
            ."Customer details:\n"
            .'- Customer name: '.$s['customer_name']."\n"
            .'- Bank Login ID: '.$s['bank_login_id']."\n"
            .'- Loan disbursement amount: '.$s['disbursement_amount']."\n"
            .'- Disbursement date: '.$s['disbursement_date']."\n"
            .'- Case reference: '.$s['case_no']."\n"
            .'- Product: '.$s['product']."\n"
            .'- Lender: '.$s['lender']."\n";
    }

    public function mailBanker(GoalPmsItem $item, User $actor, array $data): GoalPmsItem
    {
        if (! $item->canMailBanker()) {
            throw new RuntimeException('Banker mail is not available for this PMS status.');
        }

        $item->loadMissing(['loanCase.orgUnit', 'loanCase.owner', 'loanCase.disbursements', 'disbursement']);
        $case = $item->loanCase;
        if (! $case) {
            throw new RuntimeException('No loan case linked to this PMS item.');
        }

        $to = strtolower(trim((string) ($data['to'] ?? '')));
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('A valid banker email is required.');
        }

        $ccRaw = trim((string) ($data['cc'] ?? ''));
        $ccList = [];
        if ($ccRaw !== '') {
            foreach (preg_split('/[,;]+/', $ccRaw) ?: [] as $part) {
                $email = strtolower(trim($part));
                if ($email === '') {
                    continue;
                }
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new RuntimeException('CC contains an invalid email: '.$email);
                }
                $ccList[] = $email;
            }
        }

        $excelBinary = Excel::raw(
            new GoalPmsBankMailExport($case),
            ExcelWriter::XLSX
        );

        $caseNo = (string) ($case->case_no ?: 'Case');
        $subject = trim((string) ($data['subject'] ?? ''));
        if ($subject === '') {
            $subject = 'Mail to Bank — '.$caseNo.' — '.($case->customer_name ?: 'Customer');
        }
        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '') {
            $body = $this->defaultBankMailBody($item);
        }

        $filename = 'pms-mail-to-bank-'.preg_replace('/[^A-Za-z0-9\-]+/', '-', $caseNo).'-'.now()->format('Ymd-His').'.xlsx';

        $mailable = new GoalPmsBankMail($item, $case, $subject, $body, $excelBinary, $filename);
        $pending = Mail::to($to);
        if ($ccList !== []) {
            $pending->cc($ccList);
        }
        $pending->send($mailable);

        $old = $item->status;
        $item->update([
            'status' => 'Awaiting Bank Reply',
            'bank_mail_sent_at' => now(),
            'bank_mail_sent_by' => $actor->id,
            'bank_mail_to' => $to,
            'bank_mail_cc' => $ccList !== [] ? implode(', ', $ccList) : null,
            'bank_mail_subject' => $subject,
            'bank_mail_body' => $body,
            'assigned_to' => $item->assigned_to ?: $actor->id,
            'verification_started_at' => $item->verification_started_at ?: now(),
        ]);

        $this->log($item, 'bank_mail_sent', 'Excel mailed to banker '.$to, $actor, $old, 'Awaiting Bank Reply');
        $this->auditCase($item, 'PMS mailed banker', $actor, [
            'to' => 'Awaiting Bank Reply',
            'body' => $to,
            'meta' => ['cc' => $ccList, 'subject' => $subject],
        ]);

        return $item->fresh();
    }

    /**
     * Upload filled bank Excel reply, validate template columns, store file + parsed pairs.
     * Does NOT mark Verified — only explicit Approve completes verification.
     *
     * @param  array{message?:string|null,received_at?:string|null}  $meta
     */
    public function recordBankReply(GoalPmsItem $item, User $actor, UploadedFile $file, array $meta = []): GoalPmsItem
    {
        if (! $item->canUploadBankReply()) {
            throw new RuntimeException('Bank reply upload is not available for this PMS status. Send the empty template first.');
        }

        $parsed = $this->parseBankReplyExcel($file);
        $receivedAt = ! empty($meta['received_at'])
            ? Carbon::parse($meta['received_at'])
            : now();
        $message = trim((string) ($meta['message'] ?? ''));

        $dir = 'goal/pms/'.$item->id.'/bank-replies';
        $storedName = 'bank-reply-'.now()->format('Ymd-His').'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs($dir, $storedName, 'local');

        if ($item->bank_reply_path && $item->bank_reply_path !== $path && Storage::disk('local')->exists($item->bank_reply_path)) {
            Storage::disk('local')->delete($item->bank_reply_path);
        }

        $old = $item->status;
        $item->update([
            'status' => 'In Progress',
            'bank_reply_path' => $path,
            'bank_reply_file_name' => $file->getClientOriginalName(),
            'bank_reply_message' => $message !== '' ? $message : null,
            'bank_reply_received_at' => $receivedAt,
            'bank_reply_uploaded_by' => $actor->id,
            'bank_reply_data' => $parsed,
            'assigned_to' => $item->assigned_to ?: $actor->id,
            'verification_started_at' => $item->verification_started_at ?: now(),
            // Clear prior reject stamp when a corrected reply arrives.
            'bank_reject_reason' => $old === 'Rejected' ? $item->bank_reject_reason : $item->bank_reject_reason,
        ]);

        GoalPmsVerification::create([
            'goal_pms_item_id' => $item->id,
            'verification_result' => 'Bank Reply Received',
            'verification_remarks' => 'Bank reply Excel uploaded: '.$file->getClientOriginalName(),
            'verified_by' => $actor->id,
            'verified_at' => now(),
        ]);

        $this->log($item, 'bank_reply_received', 'Bank reply Excel uploaded', $actor, $old, 'In Progress');
        $this->auditCase($item, 'PMS bank reply received', $actor, [
            'to' => 'In Progress',
            'body' => $file->getClientOriginalName(),
            'meta' => ['received_at' => $receivedAt->toDateTimeString()],
        ]);

        return $item->fresh();
    }

    /**
     * Parse vertical Mail-to-Bank Excel (label | value). Validates required column labels.
     *
     * @return array<string, string>
     */
    public function parseBankReplyExcel(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            throw new RuntimeException('Upload an Excel file (.xlsx / .xls) matching the Mail-to-Bank template.');
        }

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
        } catch (\Throwable $e) {
            throw new RuntimeException('Could not read the Excel file. Use the empty template format.');
        }

        $sheet = $spreadsheet->getActiveSheet();
        $labelsFound = [];
        $pairs = [];
        $highestRow = (int) $sheet->getHighestRow();
        $highestColIdx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());

        // Detect horizontal (row-wise: Row 1 = headings, Row 2 = values) vs legacy vertical (Col A = labels, Col B = values).
        $row1Headers = [];
        for ($c = 1; $c <= max($highestColIdx, 1); $c++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $h = trim((string) $sheet->getCell($colLetter.'1')->getFormattedValue());
            if ($h !== '') {
                $row1Headers[$c] = $h;
            }
        }

        $isHorizontal = count($row1Headers) >= 3;

        if ($isHorizontal) {
            foreach ($row1Headers as $c => $label) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                $value = $highestRow >= 2
                    ? trim((string) $sheet->getCell($colLetter.'2')->getFormattedValue())
                    : '';
                $labelsFound[] = $label;
                $pairs[$label] = $value;
            }
        } else {
            for ($r = 1; $r <= max($highestRow, 1); $r++) {
                $label = trim((string) $sheet->getCell('A'.$r)->getFormattedValue());
                $value = trim((string) $sheet->getCell('B'.$r)->getFormattedValue());
                if ($label === '') {
                    continue;
                }
                $labelsFound[] = $label;
                $pairs[$label] = $value;
            }
        }

        $required = GoalBranchMisService::bankMailHeadings();
        $missing = [];
        foreach ($required as $heading) {
            if ($heading === 'Code') {
                continue;
            }
            $hit = false;
            foreach ($labelsFound as $found) {
                if (mb_strtolower($found) === mb_strtolower($heading)) {
                    $hit = true;
                    break;
                }
            }
            if (! $hit) {
                $missing[] = $heading;
            }
        }
        if ($missing !== []) {
            throw new RuntimeException(
                'Excel is missing required columns/labels: '.implode(', ', array_slice($missing, 0, 6))
                .(count($missing) > 6 ? '…' : '').'. Use the empty Mail-to-Bank template.'
            );
        }

        // Soft-check a few numeric fields when present.
        foreach (['Sanction Amount', 'Disbursed Amount', 'Insurance Amt if any', 'DSA Payout Amount'] as $amtLabel) {
            $raw = $this->replyValue($pairs, $amtLabel);
            if ($raw !== '' && MoneyFormatter::parseAmount($raw) === null) {
                throw new RuntimeException($amtLabel.' must be a valid number when filled.');
            }
        }
        foreach (['PF Collected %', 'DSA Payout%'] as $pctLabel) {
            $raw = $this->replyValue($pairs, $pctLabel);
            if ($raw === '') {
                continue;
            }
            $n = MoneyFormatter::parseAmount(str_replace('%', '', $raw));
            if ($n === null || $n < 0 || $n > 100) {
                throw new RuntimeException($pctLabel.' must be a percentage between 0 and 100 when filled.');
            }
        }

        return $pairs;
    }

    /**
     * @param  array<string, string>  $pairs
     */
    protected function replyValue(array $pairs, string $label): string
    {
        $want = mb_strtolower(trim($label));
        foreach ($pairs as $k => $v) {
            if (mb_strtolower(trim((string) $k)) === $want) {
                return trim((string) $v);
            }
        }

        // Soft match: bank sheet label contains / starts with the CRM compare label.
        foreach ($pairs as $k => $v) {
            $have = mb_strtolower(trim((string) $k));
            if ($have === '' || $want === '') {
                continue;
            }
            if (str_starts_with($have, $want) || str_contains($have, $want) || str_contains($want, $have)) {
                $val = trim((string) $v);
                if ($val !== '') {
                    return $val;
                }
            }
        }

        return '';
    }

    /**
     * Persist approved bank Excel values into Branch MIS for reports.
     *
     * @param  array<string, string>  $pairs
     */
    protected function applyBankReplyToCaseMis(GoalPmsItem $item, array $pairs): void
    {
        $case = $item->loanCase;
        if (! $case) {
            return;
        }

        $map = [
            'Application Number' => 'application_number',
            'Loan A/c /LOS ID/CBS NO' => 'lan_number',
            'OTC/PDD' => 'otc_pdd',
            'Insurance Amt if any' => 'insurance_amt',
            'PF Collected %' => 'pf_collected_pct',
            'DSA Payout%' => 'dsa_payout_pct',
            'DSA Payout Amount' => 'dsa_payout_amount',
            'Branch' => 'bank_branch',
            'Any Subvention' => 'subvention',
            'Bank Name' => 'bank_name',
        ];
        $incoming = [];
        foreach ($map as $label => $key) {
            $val = $this->replyValue($pairs, $label);
            if ($val === '') {
                continue;
            }
            if (in_array($key, ['insurance_amt', 'pf_collected_pct', 'dsa_payout_pct', 'dsa_payout_amount'], true)) {
                $incoming[$key] = MoneyFormatter::parseAmount(str_replace('%', '', $val));
            } else {
                $incoming[$key] = $val;
            }
        }
        if ($incoming === []) {
            return;
        }
        $case->branch_mis = app(GoalBranchMisService::class)->apply($case, $incoming);
        $case->save();
    }

    /**
     * Build CRM vs bank Excel comparison rows for Review & Verify UI.
     *
     * @return list<array{label:string,crm:string,bank:string,match:bool|null}>
     */
    public function bankReplyComparison(GoalPmsItem $item): array
    {
        $item->loadMissing(['loanCase.orgUnit', 'loanCase.owner', 'disbursement']);
        $case = $item->loanCase;
        $disb = $item->disbursement;
        $pairs = is_array($item->bank_reply_data) ? $item->bank_reply_data : [];
        if ($pairs === [] || ! $case) {
            return [];
        }

        $fmtAmt = static function ($v): string {
            $n = MoneyFormatter::parseAmount($v);
            if ($n === null) {
                return $v === null || $v === '' ? '—' : (string) $v;
            }

            return '₹ '.number_format((float) $n, 2);
        };
        $fmtDate = static function ($v): string {
            if ($v === null || $v === '') {
                return '—';
            }
            try {
                return Carbon::parse($v)->format('d M Y');
            } catch (\Throwable $e) {
                return (string) $v;
            }
        };
        $normAmt = static function ($v): ?float {
            return MoneyFormatter::parseAmount(is_string($v) ? str_replace(['₹', ','], '', $v) : $v);
        };

        $rows = [
            [
                'label' => 'Client Name',
                'crm' => (string) ($case->customer_name ?: '—'),
                'bank' => $this->replyValue($pairs, 'Client Name') ?: '—',
            ],
            [
                'label' => 'Product',
                'crm' => (string) ($case->product ?: '—'),
                'bank' => $this->replyValue($pairs, 'Product (HL/BL/PL/LAP)') ?: '—',
            ],
            [
                'label' => 'Sanction Amount',
                'crm' => $fmtAmt($case->sanction_amount),
                'bank' => $fmtAmt($this->replyValue($pairs, 'Sanction Amount')),
                'crm_raw' => $case->sanction_amount,
                'bank_raw' => $this->replyValue($pairs, 'Sanction Amount'),
                'numeric' => true,
            ],
            [
                'label' => 'Disbursed Amount',
                'crm' => $fmtAmt($disb?->amount),
                'bank' => $fmtAmt($this->replyValue($pairs, 'Disbursed Amount')),
                'crm_raw' => $disb?->amount,
                'bank_raw' => $this->replyValue($pairs, 'Disbursed Amount'),
                'numeric' => true,
            ],
            [
                'label' => 'Date of Disb',
                'crm' => $fmtDate($disb?->disbursed_on),
                'bank' => $this->replyValue($pairs, 'Date of Disb') !== ''
                    ? $fmtDate($this->replyValue($pairs, 'Date of Disb'))
                    : '—',
            ],
            [
                'label' => 'Bank Name',
                'crm' => (string) ($case->lender_name ?: '—'),
                'bank' => $this->replyValue($pairs, 'Bank Name') ?: '—',
            ],
            [
                'label' => 'UTR Details',
                'crm' => (string) ($disb?->bank_reference ?: '—'),
                'bank' => $this->replyValue($pairs, 'UTR Details') ?: '—',
            ],
        ];

        foreach ($rows as &$row) {
            if (! empty($row['numeric'])) {
                $a = $normAmt($row['crm_raw'] ?? null);
                $b = $normAmt($row['bank_raw'] ?? null);
                $row['match'] = ($a !== null && $b !== null) ? abs($a - $b) < 0.01 : null;
            } else {
                $crm = mb_strtolower(trim((string) ($row['crm'] === '—' ? '' : $row['crm'])));
                $bank = mb_strtolower(trim((string) ($row['bank'] === '—' ? '' : $row['bank'])));
                $row['match'] = ($crm !== '' && $bank !== '') ? $crm === $bank : null;
            }
            unset($row['crm_raw'], $row['bank_raw'], $row['numeric']);
        }
        unset($row);

        return $rows;
    }

    /**
     * Sales owner / BM resubmit after bank reject — returns item to PMS queue for another mail cycle.
     */
    public function resubmitToPms(GoalPmsItem $item, User $actor): GoalPmsItem
    {
        if (! $item->canResubmitToPms()) {
            throw new RuntimeException('Only Rejected PMS items can be resubmitted.');
        }

        $old = $item->status;
        $nextStatus = $item->assigned_to ? 'In Progress' : 'Pending Verification';

        $item->update([
            'status' => $nextStatus,
            'verified_by' => null,
            'verified_at' => null,
            'verification_remarks' => null,
            'resubmitted_at' => now(),
            // Fresh mail cycle — clear previous bank reply so corrected Excel can be uploaded after re-mail.
            'bank_reply_path' => null,
            'bank_reply_file_name' => null,
            'bank_reply_message' => null,
            'bank_reply_received_at' => null,
            'bank_reply_uploaded_by' => null,
            'bank_reply_data' => null,
            // Keep bank_reject_reason visible until next reject/verify clears it.
        ]);

        GoalPmsVerification::create([
            'goal_pms_item_id' => $item->id,
            'verification_result' => 'Resubmitted',
            'verification_remarks' => 'Resubmitted to PMS by '.$actor->name,
            'verified_by' => $actor->id,
            'verified_at' => now(),
        ]);

        $this->log($item, 'resubmitted', 'Resubmitted to PMS after bank reject', $actor, $old, $nextStatus);
        $this->auditCase($item, 'PMS resubmitted', $actor, [
            'from' => $old,
            'to' => $nextStatus,
            'body' => $item->bank_reject_reason,
        ]);

        $case = $item->loanCase;
        if ($item->assigned_to) {
            GoalNotify::send(
                User::find($item->assigned_to),
                'PMS case resubmitted',
                ($case?->case_no ?: 'Case').' resubmitted — review and mail banker again',
                route('goal.pms.show', $item),
                'pms-resubmit-'.$item->id.'-'.now()->timestamp,
                'pd01',
                $case?->case_no
            );
        }

        return $item->fresh();
    }

    /**
     * Notify case Sales owner + case BM when bank/PMS rejects.
     */
    public function notifyHandlersOfRejection(GoalPmsItem $item, User $actor, string $reason): void
    {
        $case = $item->relationLoaded('loanCase') ? $item->loanCase : $item->loanCase()->with('owner')->first();
        if (! $case) {
            return;
        }

        $url = route('goal.cases.show', ['case' => $case, 'tab' => 'banking']);
        $title = 'PMS: bank did not proceed';
        $message = ($case->case_no ?: 'Case').' — bank reply Rejected'
            .($reason !== '' ? ': '.mb_substr($reason, 0, 180) : '')
            .' — review the note and resubmit to PMS when ready.';

        foreach ($this->handlerRecipients($case) as $user) {
            if ((int) $user->id === (int) $actor->id) {
                continue;
            }
            GoalNotify::send(
                $user,
                $title,
                $message,
                $url,
                'pms-reject-'.$item->id.'-'.$user->id,
                'pd01',
                $case->case_no
            );
        }
    }

    /**
     * Case Sales owner + branch BM recipients for reject/resubmit handling.
     *
     * @return Collection<int, User>
     */
    public function handlerRecipients(\App\Models\GoalLoanCase $case): Collection
    {
        $ids = [];

        if ($case->owner_id) {
            $ids[] = (int) $case->owner_id;
        }

        $storedBm = (int) data_get($case->customer_details, 'branch_manager_id');
        if ($storedBm > 0) {
            $ids[] = $storedBm;
        }

        $ownerReportsTo = (int) ($case->owner?->reports_to_user_id ?? 0);
        if ($ownerReportsTo > 0) {
            $ids[] = $ownerReportsTo;
        }

        $branchId = (int) ($case->goal_org_unit_id ?? 0);
        if ($branchId > 0) {
            $bmIds = User::query()
                ->where('goal_org_unit_id', $branchId)
                ->where(function ($q) {
                    $q->where('crm_role_type', 8)
                        ->orWhereIn('job_role', ['bm', 'branch_manager']);
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $ids = array_merge($ids, $bmIds);
        }

        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return collect();
        }

        return User::query()->whereIn('id', $ids)->get();
    }

    public function reassign(GoalPmsItem $item, User $actor, int $newUserId, ?string $reason = null): GoalPmsItem
    {
        $previous = $item->assigned_to;
        if ((int) $previous === $newUserId) {
            return $item;
        }

        $item->update(['assigned_to' => $newUserId]);

        GoalPmsAssignmentHistory::create([
            'goal_pms_item_id' => $item->id,
            'previous_user_id' => $previous,
            'new_user_id' => $newUserId,
            'assigned_by' => $actor->id,
            'reassignment_reason' => $reason,
            'assigned_at' => now(),
        ]);

        $this->log($item, 'reassigned', 'Case reassigned', $actor, (string) $previous, (string) $newUserId);
        $this->auditCase($item, 'PMS reassigned', $actor, ['from' => (string) $previous, 'to' => (string) $newUserId, 'body' => $reason]);

        $newUser = User::find($newUserId);
        $case = $item->loanCase;
        GoalNotify::send(
            $newUser,
            'PMS case assigned',
            ($case?->case_no ?: 'Case').' assigned to you',
            route('goal.pms.show', $item),
            'pms-assign-'.$item->id.'-'.$newUserId,
            'pd01',
            $case?->case_no
        );

        return $item->fresh();
    }

    public function createFollowup(GoalPmsItem $item, User $actor, array $data): GoalPmsFollowup
    {
        $followup = GoalPmsFollowup::create([
            'goal_pms_item_id' => $item->id,
            'goal_loan_case_id' => $item->goal_loan_case_id,
            'followup_type' => $data['followup_type'],
            'subject' => $data['subject'],
            'description' => $data['description'] ?? null,
            'scheduled_date' => $data['scheduled_date'],
            'scheduled_time' => $data['scheduled_time'] ?? null,
            'assigned_to' => $data['assigned_to'] ?? $item->assigned_to ?? $actor->id,
            'status' => 'Scheduled',
            'priority' => $data['priority'] ?? 'Medium',
            'created_by' => $actor->id,
        ]);

        $item->update([
            'follow_up_at' => Carbon::parse($data['scheduled_date'].' '.($data['scheduled_time'] ?? '09:00')),
            'activity_type' => 'follow_up',
        ]);

        $this->log($item, 'followup_scheduled', 'Follow-up scheduled: '.$followup->subject, $actor, null, $followup->scheduled_date->format('Y-m-d'));
        $this->auditCase($item, 'PMS follow-up scheduled', $actor, ['body' => $followup->subject]);

        $assignee = User::find($followup->assigned_to);
        GoalNotify::send(
            $assignee,
            'PMS follow-up scheduled',
            $followup->subject.' on '.$followup->scheduled_date->format('d M Y'),
            route('goal.pms.show', $item),
            'pms-fu-'.$followup->id.'-sched',
            'pd01',
            $item->loanCase?->case_no
        );

        return $followup;
    }

    public function updateFollowup(GoalPmsFollowup $followup, User $actor, array $data): GoalPmsFollowup
    {
        if (in_array($followup->status, ['Completed', 'Cancelled'], true)) {
            throw new RuntimeException('Completed or cancelled follow-ups cannot be edited.');
        }

        $followup->update([
            'followup_type' => $data['followup_type'] ?? $followup->followup_type,
            'subject' => $data['subject'] ?? $followup->subject,
            'description' => array_key_exists('description', $data) ? ($data['description'] ?: null) : $followup->description,
            'scheduled_date' => $data['scheduled_date'] ?? $followup->scheduled_date,
            'scheduled_time' => array_key_exists('scheduled_time', $data) ? ($data['scheduled_time'] ?: null) : $followup->scheduled_time,
            'assigned_to' => $data['assigned_to'] ?? $followup->assigned_to,
            'priority' => $data['priority'] ?? $followup->priority,
            'status' => 'Scheduled',
        ]);

        $item = $followup->pmsItem;
        if ($item) {
            $item->update([
                'follow_up_at' => Carbon::parse(
                    ($data['scheduled_date'] ?? $followup->scheduled_date->format('Y-m-d'))
                    .' '.($data['scheduled_time'] ?? $followup->scheduled_time ?? '09:00')
                ),
            ]);
            $this->log($item, 'followup_updated', 'Follow-up updated: '.$followup->subject, $actor);
            $this->auditCase($item, 'PMS follow-up updated', $actor, ['body' => $followup->subject]);
        }

        return $followup->fresh();
    }

    public function deleteFollowup(GoalPmsFollowup $followup, User $actor): void
    {
        $item = $followup->pmsItem;
        $subject = $followup->subject;
        $followup->delete();

        if ($item) {
            $this->log($item, 'followup_deleted', 'Follow-up deleted: '.$subject, $actor);
            $this->auditCase($item, 'PMS follow-up deleted', $actor, ['body' => $subject]);
        }
    }

    public function completeFollowup(GoalPmsFollowup $followup, User $actor, ?string $remarks = null): GoalPmsFollowup
    {
        if ($followup->status === 'Completed') {
            return $followup;
        }
        $followup->update([
            'status' => 'Completed',
            'completed_at' => now(),
            'completed_by' => $actor->id,
            'completion_remarks' => $remarks,
        ]);

        $item = $followup->pmsItem;
        if ($item) {
            $this->log($item, 'followup_completed', 'Follow-up completed: '.$followup->subject, $actor);
            $this->auditCase($item, 'PMS follow-up completed', $actor, ['body' => $followup->subject]);
        }

        return $followup->fresh();
    }

    public function cancelFollowup(GoalPmsFollowup $followup, User $actor, ?string $remarks = null): GoalPmsFollowup
    {
        $followup->update([
            'status' => 'Cancelled',
            'completion_remarks' => $remarks,
        ]);
        $item = $followup->pmsItem;
        if ($item) {
            $this->log($item, 'followup_cancelled', 'Follow-up cancelled: '.$followup->subject, $actor);
        }

        return $followup->fresh();
    }

    public function rescheduleFollowup(GoalPmsFollowup $followup, User $actor, string $date, ?string $time = null): GoalPmsFollowup
    {
        $old = $followup->scheduled_date?->format('Y-m-d');
        $followup->update([
            'scheduled_date' => $date,
            'scheduled_time' => $time,
            'status' => 'Scheduled',
        ]);
        $item = $followup->pmsItem;
        if ($item) {
            $item->update([
                'follow_up_at' => Carbon::parse($date.' '.($time ?: '09:00')),
            ]);
            $this->log($item, 'followup_rescheduled', 'Follow-up rescheduled', $actor, $old, $date);
        }

        return $followup->fresh();
    }

    /**
     * PD-01 / PMS workflow for the case sidebar.
     * PMS steps are sequential for the current mail cycle; Accounts Queue opens after PMS Verified.
     *
     * @return array{pms: list<array<string,mixed>>, parallel: list<array<string,mixed>>}
     */
    public function workflowEvents(GoalPmsItem $item): array
    {
        $item->loadMissing(['disbursement', 'loanCase.accountsItems', 'loanCase.payouts']);
        $disb = $item->disbursement;
        $accounts = $disb?->accountsItem;
        $payout = $disb?->payout;
        $payoutStatus = $payout?->status;

        $mailSent = $item->hasBankMailBeenSent();
        $hasReply = $item->hasBankReply();
        $isVerified = $item->status === 'Verified';
        $isRejected = $item->status === 'Rejected';

        if ($isVerified) {
            $decisionState = 'done';
            $decisionDetail = 'PMS verification completed';
            $decisionBadge = 'Verified';
            $decisionAt = $item->verified_at;
        } elseif ($isRejected) {
            $decisionState = 'bad';
            $decisionDetail = $item->bank_reject_reason ?: 'Rejected — awaiting resubmit';
            $decisionBadge = 'Rejected';
            $decisionAt = $item->verified_at;
        } elseif ($hasReply && $mailSent) {
            $decisionState = 'pending';
            $decisionDetail = 'Approve or reject after review';
            $decisionBadge = 'Pending decision';
            $decisionAt = null;
        } else {
            $decisionState = 'pending';
            $decisionDetail = 'Locked until mail + bank reply';
            $decisionBadge = null;
            $decisionAt = null;
        }

        if ($hasReply && $mailSent) {
            $replyState = 'done';
            $replyDetail = 'Bank Excel uploaded';
            $replyBadge = null;
            $replyAt = $item->bank_reply_received_at;
        } elseif ($mailSent) {
            $replyState = 'hold';
            $replyDetail = 'Awaiting bank Excel';
            $replyBadge = 'Awaiting reply';
            $replyAt = null;
        } else {
            $replyState = 'pending';
            $replyDetail = $item->wasResubmitted() ? 'Locked until re-mail' : 'Locked until mail sent';
            $replyBadge = null;
            $replyAt = null;
        }

        if ($mailSent) {
            $mailState = $item->status === 'Awaiting Bank Reply' ? 'hold' : 'done';
            $mailDetail = $item->bank_mail_to ?: 'Sent to banker';
            $mailBadge = $item->status === 'Awaiting Bank Reply' ? 'Awaiting reply' : null;
            $mailAt = $item->bank_mail_sent_at;
        } elseif ($item->wasResubmitted()) {
            $mailState = 'pending';
            $mailDetail = 'Re-mail required for this cycle';
            $mailBadge = 'Awaiting re-mail';
            $mailAt = null;
        } else {
            $mailState = 'pending';
            $mailDetail = 'Awaiting send';
            $mailBadge = null;
            $mailAt = null;
        }

        $pms = [
            [
                'label' => 'Verified Disbursement',
                'detail' => 'PD-01 completed',
                'at' => $disb?->verified_at,
                'done' => (bool) $disb?->verified_at,
                'state' => $disb?->verified_at ? 'done' : 'pending',
                'badge' => null,
            ],
            [
                'label' => 'PMS Queue Created',
                'detail' => $item->wasResubmitted()
                    ? 'Resubmitted · '.$item->statusLabel()
                    : $item->statusLabel(),
                'at' => $item->wasResubmitted() ? $item->resubmitted_at : $item->created_at,
                'done' => true,
                'state' => 'done',
                'badge' => $item->wasResubmitted() ? 'Resubmitted' : null,
            ],
            [
                'label' => 'Mail to banker',
                'detail' => $mailDetail,
                'at' => $mailAt,
                'done' => $mailSent,
                'state' => $mailState,
                'badge' => $mailBadge,
            ],
            [
                'label' => 'Bank reply received',
                'detail' => $replyDetail,
                'at' => $replyAt,
                'done' => $hasReply && $mailSent,
                'state' => $replyState,
                'badge' => $replyBadge,
            ],
            [
                'label' => 'PMS decision',
                'detail' => $decisionDetail,
                'at' => $decisionAt,
                'done' => $isVerified,
                'state' => $decisionState,
                'badge' => $decisionBadge,
            ],
        ];

        $parallel = [
            [
                'label' => 'Accounts Queue',
                'detail' => $isVerified
                    ? 'Visible after PMS Verified'
                    : 'Hidden until PMS Verified',
                'at' => $isVerified ? $accounts?->created_at : null,
                'done' => $isVerified && (bool) $accounts,
                'state' => ($isVerified && $accounts) ? 'done' : 'pending',
                'badge' => $isVerified ? ($accounts?->status) : null,
            ],
            [
                'label' => 'Payout',
                'detail' => 'Clears after Accounts (PMS already verified)',
                'at' => $payout?->created_at,
                'done' => (bool) $payout,
                'state' => ($payoutStatus === 'On Hold') ? 'hold' : (($payoutStatus === 'Eligible' || $payoutStatus === 'Paid') ? 'done' : 'pending'),
                'badge' => $payoutStatus,
            ],
        ];

        return [
            'pms' => $pms,
            'parallel' => $parallel,
        ];
    }

    protected function auditCase(GoalPmsItem $item, string $title, User $actor, array $meta = []): void
    {
        $case = $item->loanCase;
        if (! $case) {
            return;
        }
        GoalAuditService::recordFinancial(
            $case,
            GoalAuditService::TYPE_PMS,
            $title,
            $item->fresh(),
            $actor,
            $meta
        );
    }
}
