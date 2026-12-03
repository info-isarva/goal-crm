@php
    $disbApp = $linkedBankApp
        ?? $case->bankApplications->first(fn ($ba) => $ba->isStageCompleted('sanction'))
        ?? $case->bankApplications->first();
    $sanctionDone = $disbApp ? $disbApp->isStageCompleted('sanction') : false;
    $disb = $disbApp ? $disbApp->normalizedDisbursementDetails() : [];
    $disbReady = $disbApp ? $disbApp->disbursementDetailsReady() : false;
    $disbReported = $disbApp ? $disbApp->disbursementReported() : false;
    $canCorrectPmsMail = ! empty($canCorrectPmsMail);
    $pmsItems = $case->relationLoaded('pmsItems') ? $case->pmsItems : collect();
    $pmsRejectedItem = $pmsItems->first(fn ($p) => $p->status === 'Rejected');
    $pmsReplyAt = $pmsRejectedItem
        ? ($pmsRejectedItem->updated_at ?? $pmsRejectedItem->verified_at)
        : null;
    $pmsRejectReason = trim((string) (
        $pmsRejectedItem?->bank_reject_reason
        ?: $pmsRejectedItem?->verification_remarks
        ?: ''
    ));
    $defaultPayin = \App\Services\Goal\GoalCommercialRates::payinPct();
    $defaultPayout = \App\Services\Goal\GoalCommercialRates::payoutPct();
    $fmtTs = function ($value) {
        if (! $value) {
            return '—';
        }
        try {
            return \Illuminate\Support\Carbon::parse($value)->timezone(config('app.timezone'))->format('d M Y, h:i a');
        } catch (\Throwable $e) {
            return '—';
        }
    };
    $indianAmt = function ($v, int $decimals = 2) {
        if ($v === null || $v === '' || ! is_numeric($v)) {
            return '';
        }
        $neg = ((float) $v) < 0;
        $num = number_format(abs((float) $v), $decimals, '.', '');
        [$int, $dec] = array_pad(explode('.', $num, 2), 2, null);
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        if ($rest !== '') {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        } else {
            $int = $last3;
        }

        return ($neg ? '-' : '').$int.($dec !== null ? '.'.$dec : '');
    };
    $money = function ($v) use ($indianAmt) {
        if ($v === null || $v === '') {
            return '—';
        }

        return '₹ '.$indianAmt($v, 0);
    };
    $pct = function ($v) {
        if ($v === null || $v === '') {
            return '—';
        }

        return rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.').'%';
    };
    $updated = $fmtTs($disb['updated_at'] ?? null);
    $reportedAt = $fmtTs($disb['reported_at'] ?? null);
@endphp

<div class="sec-card cw-table-card cw-disb-card mt-3">
    <div class="sec-head has-line">
        <div class="cw-lender-apps-head w-100">
            <div class="sec-head-left">
                <span class="sec-ico ico-solid-green"><i class="bi bi-cash-coin"></i></span>
                <div>
                    <h6>Disbursement Details</h6>
                    <div class="sec-sub">
                        @if($sanctionDone)
                            Enter disbursed amount, payin % and payout %. Net revenue calculates automatically. Report to Accounts, PMS & Cluster when ready.
                        @else
                            Unlocks after Sanction is completed.
                        @endif
                    </div>
                </div>
            </div>
            @if($disbApp && $sanctionDone)
                <div class="cw-lender-apps-tools">
                    <span class="cw-lender-bank-chip"><i class="bi bi-bank2"></i> {{ $disbApp->lender_name }}</span>
                    @if(($disb['amount'] ?? null) !== null)
                        <span class="cw-lender-amt-chip">{{ $money($disb['amount']) }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="cw-table-wrap">
        @if(! $disbApp)
            <div class="cw-empty-inline"><span>No lender application available.</span></div>
        @elseif(! $sanctionDone)
            <div class="cw-disb-locked">
                <i class="bi bi-lock-fill"></i>
                <div>
                    <strong>Locked</strong>
                    <div>Complete the Sanction stage in Lender Applications to enable disbursement details.</div>
                </div>
            </div>
        @else
            <div class="table-responsive">
                <table class="table mb-0 align-middle cw-lender-table cw-stage-table">
                    <colgroup>
                        <col style="width:16%">
                        <col style="width:14%">
                        <col style="width:30%">
                        <col style="width:18%">
                        <col style="width:22%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Stage</th>
                            <th>Status</th>
                            <th>Details</th>
                            <th>Updated On</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Disbursed Amount --}}
                        @php $amountDone = ($disb['amount'] ?? null) !== null && (float) $disb['amount'] > 0; @endphp
                        <tr class="cw-stage-row {{ $amountDone ? 'is-done' : 'is-active' }}">
                            <td data-label="Stage">
                                <div class="cw-stage-name">
                                    <span class="cw-stage-dot {{ $amountDone ? 'is-done' : 'is-active' }}" aria-hidden="true">
                                        @if($amountDone)<i class="bi bi-check-lg"></i>@endif
                                    </span>
                                    <span>Disbursed Amount</span>
                                </div>
                            </td>
                            <td data-label="Status">
                                @if($amountDone)
                                    <span class="cw-stage-status is-completed"><i class="bi bi-check2"></i> Completed</span>
                                @else
                                    <span class="cw-stage-status is-progress"><i class="bi bi-clock"></i> In Progress</span>
                                @endif
                            </td>
                            <td data-label="Details">
                                @if($amountDone)
                                    <span class="cw-stage-amt">{{ $money($disb['amount']) }}</span>
                                @else
                                    <span class="cw-stage-muted">Not entered</span>
                                @endif
                            </td>
                            <td data-label="Updated On"><span class="cw-stage-updated">{{ $amountDone ? $updated : '—' }}</span></td>
                            <td data-label="Action">
                                @if($canEdit && ! $disbReported)
                                    <button type="button" class="btn cw-stage-btn"
                                            data-bs-toggle="modal" data-bs-target="#cwDisbursementDetailsModal"
                                            data-focus="amount">
                                        <i class="bi bi-pencil"></i> {{ $amountDone ? 'Edit Amount' : 'Add Amount' }}
                                    </button>
                                @else
                                    <span class="cw-stage-dash">—</span>
                                @endif
                            </td>
                        </tr>

                        {{-- Payin --}}
                        @php $payinDone = ($disb['payin_pct'] ?? null) !== null; @endphp
                        <tr class="cw-stage-row {{ $payinDone ? 'is-done' : ($amountDone ? 'is-active' : 'is-locked') }}">
                            <td data-label="Stage">
                                <div class="cw-stage-name">
                                    <span class="cw-stage-dot {{ $payinDone ? 'is-done' : ($amountDone ? 'is-active' : 'is-locked') }}" aria-hidden="true">
                                        @if($payinDone)<i class="bi bi-check-lg"></i>@endif
                                    </span>
                                    <span>Payin %</span>
                                </div>
                            </td>
                            <td data-label="Status">
                                @if($payinDone)
                                    <span class="cw-stage-status is-completed"><i class="bi bi-check2"></i> Completed</span>
                                @elseif($amountDone)
                                    <span class="cw-stage-status is-progress"><i class="bi bi-clock"></i> In Progress</span>
                                @else
                                    <span class="cw-stage-status is-locked"><i class="bi bi-lock"></i> Locked</span>
                                @endif
                            </td>
                            <td data-label="Details">
                                @if($payinDone)
                                    <span class="cw-stage-note">
                                        <span class="cw-stage-note-label">{{ $pct($disb['payin_pct']) }}</span>
                                        → {{ $money($disb['payin_amt']) }}
                                    </span>
                                @else
                                    <span class="cw-stage-muted">% × disbursed amount</span>
                                @endif
                            </td>
                            <td data-label="Updated On"><span class="cw-stage-updated">{{ $payinDone ? $updated : '—' }}</span></td>
                            <td data-label="Action">
                                @if($canEdit && ! $disbReported && $amountDone)
                                    <button type="button" class="btn cw-stage-btn"
                                            data-bs-toggle="modal" data-bs-target="#cwDisbursementDetailsModal"
                                            data-focus="payin">
                                        <i class="bi bi-percent"></i> {{ $payinDone ? 'Edit Payin' : 'Set Payin' }}
                                    </button>
                                @else
                                    <span class="cw-stage-dash">—</span>
                                @endif
                            </td>
                        </tr>

                        {{-- Payout --}}
                        @php $payoutDone = ($disb['payout_pct'] ?? null) !== null; @endphp
                        <tr class="cw-stage-row {{ $payoutDone ? 'is-done' : ($amountDone ? 'is-active' : 'is-locked') }}">
                            <td data-label="Stage">
                                <div class="cw-stage-name">
                                    <span class="cw-stage-dot {{ $payoutDone ? 'is-done' : ($amountDone ? 'is-active' : 'is-locked') }}" aria-hidden="true">
                                        @if($payoutDone)<i class="bi bi-check-lg"></i>@endif
                                    </span>
                                    <span>Payout %</span>
                                </div>
                            </td>
                            <td data-label="Status">
                                @if($payoutDone)
                                    <span class="cw-stage-status is-completed"><i class="bi bi-check2"></i> Completed</span>
                                @elseif($amountDone)
                                    <span class="cw-stage-status is-progress"><i class="bi bi-clock"></i> In Progress</span>
                                @else
                                    <span class="cw-stage-status is-locked"><i class="bi bi-lock"></i> Locked</span>
                                @endif
                            </td>
                            <td data-label="Details">
                                @if($payoutDone)
                                    <span class="cw-stage-note">
                                        <span class="cw-stage-note-label">{{ $pct($disb['payout_pct']) }}</span>
                                        → {{ $money($disb['payout_amt']) }}
                                    </span>
                                @else
                                    <span class="cw-stage-muted">% × disbursed amount</span>
                                @endif
                            </td>
                            <td data-label="Updated On"><span class="cw-stage-updated">{{ $payoutDone ? $updated : '—' }}</span></td>
                            <td data-label="Action">
                                @if($canEdit && ! $disbReported && $amountDone)
                                    <button type="button" class="btn cw-stage-btn"
                                            data-bs-toggle="modal" data-bs-target="#cwDisbursementDetailsModal"
                                            data-focus="payout">
                                        <i class="bi bi-percent"></i> {{ $payoutDone ? 'Edit Payout' : 'Set Payout' }}
                                    </button>
                                @else
                                    <span class="cw-stage-dash">—</span>
                                @endif
                            </td>
                        </tr>

                        {{-- Net Revenue --}}
                        @php $netDone = ($disb['net_revenue'] ?? null) !== null; @endphp
                        <tr class="cw-stage-row {{ $netDone ? 'is-done' : 'is-locked' }}">
                            <td data-label="Stage">
                                <div class="cw-stage-name">
                                    <span class="cw-stage-dot {{ $netDone ? 'is-done' : 'is-locked' }}" aria-hidden="true">
                                        @if($netDone)<i class="bi bi-check-lg"></i>@endif
                                    </span>
                                    <span>Net Revenue</span>
                                </div>
                            </td>
                            <td data-label="Status">
                                @if($netDone)
                                    <span class="cw-stage-status is-completed"><i class="bi bi-check2"></i> Calculated</span>
                                @else
                                    <span class="cw-stage-status is-locked"><i class="bi bi-lock"></i> Pending</span>
                                @endif
                            </td>
                            <td data-label="Details">
                                @if($netDone)
                                    <span class="cw-stage-amt">{{ $money($disb['net_revenue']) }}</span>
                                    <span class="cw-stage-muted">Payin − Payout</span>
                                @else
                                    <span class="cw-stage-muted">Auto after payin & payout</span>
                                @endif
                            </td>
                            <td data-label="Updated On"><span class="cw-stage-updated">{{ $netDone ? $updated : '—' }}</span></td>
                            <td data-label="Action"><span class="cw-stage-dash">—</span></td>
                        </tr>

                        {{-- Report (+ PMS reject reason under same row) --}}
                        <tr class="cw-stage-row {{ $pmsRejectedItem ? 'is-pms-rejected' : ($disbReported ? 'is-done' : ($disbReady ? 'is-active' : 'is-locked')) }}">
                            <td data-label="Stage">
                                <div class="cw-stage-name">
                                    <span class="cw-stage-dot {{ $pmsRejectedItem ? 'is-rejected' : ($disbReported ? 'is-done' : ($disbReady ? 'is-active' : 'is-locked')) }}" aria-hidden="true">
                                        @if($pmsRejectedItem)
                                            <i class="bi bi-x-lg"></i>
                                        @elseif($disbReported)
                                            <i class="bi bi-check-lg"></i>
                                        @endif
                                    </span>
                                    <span>Report</span>
                                </div>
                            </td>
                            <td data-label="Status">
                                @if($pmsRejectedItem)
                                    <span class="cw-stage-status is-rejected"><i class="bi bi-x-lg"></i> Rejected</span>
                                @elseif($disbReported)
                                    <span class="cw-stage-status is-completed"><i class="bi bi-check2"></i> Reported</span>
                                @elseif($disbReady)
                                    <span class="cw-stage-status is-progress"><i class="bi bi-send"></i> Ready</span>
                                @else
                                    <span class="cw-stage-status is-locked"><i class="bi bi-lock"></i> Locked</span>
                                @endif
                            </td>
                            <td data-label="Details">
                                @if($pmsRejectedItem)
                                    <span class="cw-stage-note">Reported · PMS rejected</span>
                                    @if($pmsRejectReason !== '')
                                        <span class="cw-stage-reason">{{ $pmsRejectReason }}</span>
                                    @endif
                                @elseif($disbReported)
                                    <span class="cw-stage-note">Reported to Accounts, PMS & Cluster</span>
                                @else
                                    <span class="cw-stage-muted">Accounts · PMS · Cluster</span>
                                @endif
                            </td>
                            <td data-label="Updated On">
                                <span class="cw-stage-updated">
                                    {{ $pmsRejectedItem && $pmsReplyAt ? $fmtTs($pmsReplyAt) : ($disbReported ? $reportedAt : '—') }}
                                </span>
                            </td>
                            <td data-label="Action">
                                @if($pmsRejectedItem && $canCorrectPmsMail)
                                    <button type="button" class="btn cw-stage-btn is-complete js-cw-disb-report-open">
                                        <i class="bi bi-arrow-repeat"></i> Resubmit to PMS
                                    </button>
                                @elseif($disbReported)
                                    <button type="button" class="btn cw-stage-btn js-cw-disb-report-open">
                                        <i class="bi bi-eye"></i> View Details
                                    </button>
                                @elseif($canEdit && $disbReady)
                                    <button type="button" class="btn cw-stage-btn is-complete js-cw-disb-report-open">
                                        <i class="bi bi-send-check"></i> Report
                                    </button>
                                @else
                                    <span class="cw-stage-dash">—</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if($disbApp && $sanctionDone && ($disbReady || $disbReported))
@php
    $reportDateDisp = '—';
    if (! empty($disb['disbursed_on'])) {
        try {
            $reportDateDisp = \Illuminate\Support\Carbon::parse($disb['disbursed_on'])->format('d M Y');
        } catch (\Throwable $e) {
            $reportDateDisp = (string) $disb['disbursed_on'];
        }
    }
    $cd = is_array($case->customer_details ?? null) ? $case->customer_details : [];
    $applicant = is_array($cd['applicant'] ?? null) ? $cd['applicant'] : [];
    $custName = trim((string) ($case->customer_name ?: ($applicant['name'] ?? ''))) ?: '—';
    $custMobile = trim((string) ($case->mobile ?: ($applicant['mobile'] ?? ''))) ?: '—';
    $custRef = data_get($cd, 'customer_ref') ?: ('CUS-'.str_pad((string) $case->id, 6, '0', STR_PAD_LEFT));
    $brReco = is_array($case->bm_reco ?? null) ? $case->bm_reco : [];
    $custProduct = trim((string) ($case->product ?? $brReco['requirement'] ?? '')) ?: '—';
    $custBranch = $case->orgUnit?->name ?: '—';
    $custLoanAmt = $case->loan_amount;
    $bankLoginId = filled($disbApp->application_ref) ? (string) $disbApp->application_ref : '—';
    $bankerName = trim((string) ($disbApp->banker_name ?? $brReco['banker_name'] ?? '')) ?: '—';
    $bankerContact = trim((string) ($disbApp->banker_contact ?? $brReco['banker_contact'] ?? '')) ?: '—';
    $sanctionAmt = $disbApp->normalizedProcessStages()['sanction']['sanction_amount'] ?? null;
    $requestedAmt = $disbApp->requested_amount;
    $misPrefill = is_array($case->branch_mis ?? null) ? $case->branch_mis : [];
    $mailVal = function (string $key, $fallback = '') use ($disb, $misPrefill) {
        $fromDisb = $disb[$key] ?? null;
        if ($fromDisb !== null && $fromDisb !== '') {
            return $fromDisb;
        }
        $fromMis = $misPrefill[$key] ?? null;
        if ($key === 'otc_pdd' && ($fromMis === null || $fromMis === '')) {
            $fromMis = $misPrefill['otc_pdd_status'] ?? null;
        }
        return ($fromMis !== null && $fromMis !== '') ? $fromMis : $fallback;
    };
    $mailAppNo = (string) $mailVal('application_number');
    $mailLan = (string) $mailVal('lan_number');
    $mailOtc = (string) $mailVal('otc_pdd');
    $masterBank = \App\Models\GoalBank::resolveForLender(
        (string) ($brReco['bank_code'] ?? ''),
        (string) ($disbApp->lender_name ?? $case->lender_name ?? '')
    );
    $masterBranch = trim((string) ($masterBank?->branch ?? ''));
    $recoBranch = trim((string) ($brReco['bank_branch'] ?? ''));
    $mailBankBranch = (string) $mailVal('bank_branch', $recoBranch !== '' ? $recoBranch : $masterBranch);
    $mailInsurance = $mailVal('insurance_amt');
    $mailPf = $mailVal('pf_collected_pct');
    $mailDsaPct = $mailVal('dsa_payout_pct');
    $mailDsaAmt = $mailVal('dsa_payout_amount');
    $mailSubvention = (string) $mailVal('subvention');
    $mailUtr = filled($disb['bank_reference'] ?? null) ? (string) $disb['bank_reference'] : '—';
    $mailBankerName = (string) $mailVal('banker_name', trim((string) ($disbApp->banker_name ?? $brReco['banker_name'] ?? $misPrefill['banker_name'] ?? '')));
    $mailBankerContact = (string) $mailVal('banker_contact', trim((string) ($disbApp->banker_contact ?? $brReco['banker_contact'] ?? $misPrefill['banker_contact'] ?? '')));
    $mailBankerMail = (string) $mailVal('banker_mail', (string) ($brReco['banker_mail'] ?? $brReco['banker_email'] ?? $misPrefill['banker_email'] ?? ''));
    $showMailEditForm = (! $disbReported && $canEdit) || ($disbReported && $canCorrectPmsMail);
@endphp
<style>
.cw-disb-report-backdrop{
    position:fixed;inset:0;z-index:12040;background:rgba(15,23,42,.48);
    opacity:0;visibility:hidden;transition:opacity .2s ease,visibility .2s ease;
}
.cw-disb-report-backdrop.is-open{opacity:1;visibility:visible}
.cw-disb-report-drawer{
    --cw-dr-pad-x:18px;
    position:fixed;top:0;right:0;bottom:0;z-index:12050;
    width:min(520px,100vw);max-width:100%;
    background:#f8fafc;box-shadow:-12px 0 40px rgba(15,23,42,.18);
    display:flex;flex-direction:column;
    transform:translateX(104%);transition:transform .22s ease;
    padding-top:env(safe-area-inset-top,0px);
    padding-bottom:env(safe-area-inset-bottom,0px);
}
.cw-disb-report-drawer.is-open{transform:translateX(0)}
.cw-disb-report-drawer .cw-dr-head{
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
    padding:16px var(--cw-dr-pad-x) 12px;border-bottom:1px solid #e2e8f0;background:#fff;flex-shrink:0;
}
.cw-disb-report-drawer .cw-dr-title-wrap{display:flex;align-items:flex-start;gap:12px;min-width:0;flex:1}
.cw-disb-report-drawer .cw-dr-icon{
    width:40px;height:40px;border-radius:12px;background:#ccfbf1;color:#0f766e;
    display:inline-flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;
}
.cw-disb-report-drawer .cw-dr-title{margin:0;font-size:1.05rem;font-weight:800;color:#0f172a;line-height:1.25}
.cw-disb-report-drawer .cw-dr-sub{margin-top:2px;font-size:.8rem;color:#64748b;line-height:1.35}
.cw-disb-report-drawer .cw-dr-close{
    width:36px;height:36px;border:0;border-radius:10px;background:#f1f5f9;color:#475569;
    display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;
}
.cw-disb-report-drawer .cw-dr-close:hover{background:#e2e8f0;color:#0f172a}
.cw-disb-report-drawer .cw-dr-body{
    flex:1 1 auto;overflow:auto;padding:14px var(--cw-dr-pad-x) 12px;-webkit-overflow-scrolling:touch;
    overscroll-behavior:contain;
}
.cw-disb-report-drawer .cw-dr-foot{
    display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;
    padding:12px var(--cw-dr-pad-x) calc(12px + env(safe-area-inset-bottom,0px));
    border-top:1px solid #e2e8f0;background:#fff;
}
.cw-disb-report-drawer .cw-report-secs{display:grid;grid-template-columns:1fr;gap:10px}
.cw-disb-report-drawer .cw-report-sec{
    background:#fff;border:1px solid #e8eef5;border-radius:12px;padding:10px 12px 10px;
}
.cw-disb-report-drawer .cw-report-sec.is-cust{border-left:3px solid #3b82f6}
.cw-disb-report-drawer .cw-report-sec.is-bank{border-left:3px solid #06b6d4}
.cw-disb-report-drawer .cw-report-sec.is-disb{border-left:3px solid #10b981}
.cw-disb-report-drawer .cw-report-sec.is-mail{border-left:3px solid #f59e0b}
.cw-disb-report-drawer .cw-report-sec-head{
    display:flex;align-items:center;gap:7px;margin-bottom:8px;
}
.cw-disb-report-drawer .cw-report-sec-ico{
    width:22px;height:22px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:.72rem;flex-shrink:0;
}
.cw-disb-report-drawer .cw-report-sec-ico.is-cust{background:#dbeafe;color:#1d4ed8}
.cw-disb-report-drawer .cw-report-sec-ico.is-bank{background:#cffafe;color:#0e7490}
.cw-disb-report-drawer .cw-report-sec-ico.is-disb{background:#d1fae5;color:#047857}
.cw-disb-report-drawer .cw-report-sec-ico.is-mail{background:#ffedd5;color:#c2410c}
.cw-disb-report-drawer .cw-report-mail-form .form-label{font-size:.68rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.02em}
.cw-disb-report-drawer .cw-report-mail-form .form-control,
.cw-disb-report-drawer .cw-report-mail-form .form-select{border-radius:8px;border-color:#dbe3f0;font-size:.8rem}
.cw-disb-report-drawer .cw-otc-dd{position:relative}
.cw-disb-report-drawer .cw-otc-trigger{
    width:100%;min-height:31px;display:flex;align-items:center;justify-content:space-between;gap:8px;
    padding:.25rem .6rem;border:1px solid #dbe3f0;border-radius:8px;background:#fff;color:#0f172a;
    font-size:.8rem;font-weight:600;line-height:1.25;cursor:pointer;text-align:left;
}
.cw-disb-report-drawer .cw-otc-trigger:hover{border-color:#94a3b8}
.cw-disb-report-drawer .cw-otc-trigger:focus{
    outline:0;border-color:#14b8a6;box-shadow:0 0 0 3px rgba(20,184,166,.18);
}
.cw-disb-report-drawer .cw-otc-trigger .lbl{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cw-disb-report-drawer .cw-otc-trigger .lbl.is-ph{color:#94a3b8;font-weight:500}
.cw-disb-report-drawer .cw-otc-trigger .chev{
    color:#64748b;font-size:.7rem;transition:transform .15s ease;flex-shrink:0;
}
.cw-disb-report-drawer .cw-otc-dd.is-open .cw-otc-trigger .chev{transform:rotate(180deg)}
.cw-disb-report-drawer .cw-report-sec.is-mail,
.cw-disb-report-drawer .cw-report-mail-form,
.cw-disb-report-drawer .cw-otc-dd{overflow:visible}
.cw-disb-report-drawer .cw-otc-menu{
    display:none;position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:30;
    margin:0;padding:4px;list-style:none;background:#fff;border:1px solid #e2e8f0;border-radius:10px;
    box-shadow:0 10px 28px rgba(15,23,42,.12);
}
.cw-disb-report-drawer .cw-otc-dd.is-open .cw-otc-menu{display:block}
.cw-disb-report-drawer .cw-otc-menu button{
    width:100%;display:block;border:0;background:transparent;text-align:left;
    padding:.45rem .55rem;border-radius:7px;font-size:.8rem;font-weight:600;color:#0f172a;cursor:pointer;
}
.cw-disb-report-drawer .cw-otc-menu button:hover,
.cw-disb-report-drawer .cw-otc-menu button.is-active{background:#0f766e;color:#fff}
.cw-disb-report-drawer .cw-report-sec-title{font-size:.7rem;font-weight:800;color:#64748b;letter-spacing:.04em;text-transform:uppercase}
.cw-disb-report-drawer .cw-report-rows{
    display:grid;grid-template-columns:1fr 1fr;gap:8px 12px;margin:0;
}
.cw-disb-report-drawer .cw-report-row{
    display:flex;align-items:flex-start;gap:8px;min-width:0;
    padding:0;border:0;
}
.cw-disb-report-drawer .cw-report-row.is-wide{grid-column:1 / -1}
.cw-disb-report-drawer .cw-report-row .ico{
    width:24px;height:24px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;
    font-size:.72rem;flex-shrink:0;background:#f1f5f9;color:#64748b;
}
.cw-disb-report-drawer .cw-report-row .meta{min-width:0;flex:1}
.cw-disb-report-drawer .cw-report-row .k{
    display:block;font-size:.62rem;font-weight:700;color:#94a3b8;line-height:1.2;text-transform:uppercase;letter-spacing:.02em;margin-bottom:1px;
}
.cw-disb-report-drawer .cw-report-row .v{
    display:block;font-size:.84rem;font-weight:700;color:#0f172a;font-variant-numeric:tabular-nums;line-height:1.25;
    word-break:break-word;
}
.cw-disb-report-drawer .cw-report-row .v.is-muted{font-weight:600;color:#64748b;font-size:.78rem}
.cw-disb-report-drawer .cw-report-row.is-net .k{color:#059669}
.cw-disb-report-drawer .cw-report-row.is-net .v{color:#047857;font-weight:800}
.cw-disb-report-drawer .cw-report-row.is-net .ico{background:#d1fae5;color:#047857}
.cw-disb-report-drawer .cw-report-row.is-payin .v{color:#047857}
.cw-disb-report-drawer .cw-report-row.is-payin .ico{background:#dcfce7;color:#15803d}
.cw-disb-report-drawer .cw-report-row.is-payout .v{color:#be123c}
.cw-disb-report-drawer .cw-report-row.is-payout .ico{background:#ffe4e6;color:#e11d48}
.cw-disb-report-drawer .cw-report-row.is-amt .ico{background:#fef3c7;color:#b45309}
.cw-disb-report-drawer .cw-report-row.is-amt .v{color:#92400e}
.cw-disb-report-drawer .cw-report-row.is-blue .ico{background:#dbeafe;color:#1d4ed8}
.cw-disb-report-drawer .cw-report-row.is-cyan .ico{background:#cffafe;color:#0e7490}
.cw-disb-report-drawer .cw-report-row.is-teal .ico{background:#ccfbf1;color:#0f766e}
.cw-disb-report-drawer .cw-report-row.is-green .ico{background:#dcfce7;color:#15803d}
.cw-disb-report-drawer .cw-report-note{
    margin-top:8px;padding:7px 9px;border-radius:8px;background:#fff7ed;border:1px solid #fed7aa;
    font-size:.7rem;color:#9a3412;line-height:1.35;display:flex;align-items:flex-start;gap:6px;
}
.cw-disb-report-drawer .cw-report-note i{margin-top:1px;flex-shrink:0;color:#ea580c;font-size:.75rem}
.cw-disb-report-drawer .btn-login-cancel,
.cw-disb-report-drawer .btn-login-save{
    height:40px;padding:0 16px;border-radius:10px;font-size:.86rem;font-weight:700;
    display:inline-flex;align-items:center;justify-content:center;gap:6px;cursor:pointer;border:0;
}
.cw-disb-report-drawer .btn-login-cancel{border:1px solid #cbd5e1;background:#fff;color:#475569}
.cw-disb-report-drawer .btn-login-save{background:#0d9488;color:#fff;box-shadow:0 6px 14px rgba(13,148,136,.28)}
.cw-disb-report-drawer .btn-login-save:disabled{opacity:.7;cursor:wait}
body.cw-disb-report-open{overflow:hidden !important;touch-action:none}
body.cw-disb-report-open .mobile-topbar,
body.cw-disb-report-open .top-slim-header,
body.cw-disb-report-open .top-slim-footer,
body.cw-disb-report-open .sidebar,
body.cw-disb-report-open .sidebar-shell{z-index:1 !important}
@media (max-width:767.98px){
    .cw-disb-report-drawer{
        --cw-dr-pad-x:14px;
        width:100vw;max-width:100vw;left:0;right:0;
    }
    .cw-disb-report-drawer .cw-dr-foot{
        display:grid;grid-template-columns:1fr 1.2fr;gap:8px;justify-content:stretch;
    }
    .cw-disb-report-drawer .btn-login-cancel,
    .cw-disb-report-drawer .btn-login-save{width:100%}
}
@media (max-width:420px){
    .cw-disb-report-drawer .cw-report-rows{grid-template-columns:1fr}
}
</style>

<div class="cw-disb-report-backdrop" id="cwDisbursementReportBackdrop" hidden></div>
<aside class="cw-disb-report-drawer" id="cwDisbursementReportDrawer" aria-hidden="true" aria-labelledby="cwDisbursementReportTitle">
    <div class="cw-dr-head">
        <div class="cw-dr-title-wrap">
            <span class="cw-dr-icon"><i class="bi {{ $disbReported ? 'bi-clipboard-check' : 'bi-send-check' }}"></i></span>
            <div>
                <h5 class="cw-dr-title" id="cwDisbursementReportTitle">
                    @if($disbReported)
                        Reported Disbursement
                    @else
                        Review &amp; Report
                    @endif
                </h5>
                <div class="cw-dr-sub">{{ $disbApp->lender_name ?: 'Lender' }} · {{ $custName }}</div>
            </div>
        </div>
        <button type="button" class="cw-dr-close js-cw-disb-report-close" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="cw-dr-body">
        <div class="cw-report-secs">
            <div class="cw-report-sec is-cust">
                <div class="cw-report-sec-head">
                    <span class="cw-report-sec-ico is-cust"><i class="bi bi-person-fill"></i></span>
                    <span class="cw-report-sec-title">Customer</span>
                </div>
                <div class="cw-report-rows">
                    <div class="cw-report-row is-blue is-wide">
                        <span class="ico"><i class="bi bi-person"></i></span>
                        <span class="meta"><span class="k">Name</span><span class="v">{{ $custName }}</span></span>
                    </div>
                    <div class="cw-report-row is-blue">
                        <span class="ico"><i class="bi bi-telephone"></i></span>
                        <span class="meta"><span class="k">Mobile</span><span class="v">{{ $custMobile }}</span></span>
                    </div>
                    <div class="cw-report-row is-blue">
                        <span class="ico"><i class="bi bi-hash"></i></span>
                        <span class="meta"><span class="k">Case / Ref</span><span class="v">{{ $case->case_no ?: $custRef }}</span></span>
                    </div>
                    <div class="cw-report-row is-blue">
                        <span class="ico"><i class="bi bi-box-seam"></i></span>
                        <span class="meta"><span class="k">Product</span><span class="v">{{ $custProduct }}</span></span>
                    </div>
                    <div class="cw-report-row is-amt">
                        <span class="ico"><i class="bi bi-currency-rupee"></i></span>
                        <span class="meta"><span class="k">Loan Amount</span><span class="v">{{ $money($custLoanAmt) }}</span></span>
                    </div>
                    <div class="cw-report-row is-blue is-wide">
                        <span class="ico"><i class="bi bi-geo-alt"></i></span>
                        <span class="meta"><span class="k">Branch</span><span class="v">{{ $custBranch }}</span></span>
                    </div>
                </div>
            </div>

            <div class="cw-report-sec is-bank">
                <div class="cw-report-sec-head">
                    <span class="cw-report-sec-ico is-bank"><i class="bi bi-bank2"></i></span>
                    <span class="cw-report-sec-title">Bank</span>
                </div>
                <div class="cw-report-rows">
                    <div class="cw-report-row is-cyan is-wide">
                        <span class="ico"><i class="bi bi-building"></i></span>
                        <span class="meta"><span class="k">Lender</span><span class="v">{{ $disbApp->lender_name ?: '—' }}</span></span>
                    </div>
                    <div class="cw-report-row is-teal">
                        <span class="ico"><i class="bi bi-key"></i></span>
                        <span class="meta"><span class="k">Login ID</span><span class="v">{{ $bankLoginId }}</span></span>
                    </div>
                    <div class="cw-report-row is-amt">
                        <span class="ico"><i class="bi bi-cash-stack"></i></span>
                        <span class="meta"><span class="k">Sanctioned</span><span class="v">{{ $money($sanctionAmt) }}</span></span>
                    </div>
                    <div class="cw-report-row is-cyan">
                        <span class="ico"><i class="bi bi-person-badge"></i></span>
                        <span class="meta"><span class="k">Banker</span><span class="v">{{ $bankerName }}</span></span>
                    </div>
                    <div class="cw-report-row is-cyan">
                        <span class="ico"><i class="bi bi-phone"></i></span>
                        <span class="meta"><span class="k">Contact</span><span class="v">{{ $bankerContact }}</span></span>
                    </div>
                    @if($requestedAmt !== null && $requestedAmt !== '')
                        <div class="cw-report-row is-amt is-wide">
                            <span class="ico"><i class="bi bi-wallet2"></i></span>
                            <span class="meta"><span class="k">Requested</span><span class="v">{{ $money($requestedAmt) }}</span></span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="cw-report-sec is-disb">
                <div class="cw-report-sec-head">
                    <span class="cw-report-sec-ico is-disb"><i class="bi bi-cash-coin"></i></span>
                    <span class="cw-report-sec-title">Disbursement</span>
                </div>
                <div class="cw-report-rows">
                    <div class="cw-report-row is-green">
                        <span class="ico"><i class="bi bi-cash"></i></span>
                        <span class="meta"><span class="k">Disbursed</span><span class="v">{{ $money($disb['amount'] ?? null) }}</span></span>
                    </div>
                    <div class="cw-report-row">
                        <span class="ico"><i class="bi bi-calendar3"></i></span>
                        <span class="meta"><span class="k">Date</span><span class="v">{{ $reportDateDisp }}</span></span>
                    </div>
                    <div class="cw-report-row is-payin">
                        <span class="ico"><i class="bi bi-graph-up-arrow"></i></span>
                        <span class="meta"><span class="k">Payin</span><span class="v">{{ $pct($disb['payin_pct'] ?? null) }} · {{ $money($disb['payin_amt'] ?? null) }}</span></span>
                    </div>
                    <div class="cw-report-row is-payout">
                        <span class="ico"><i class="bi bi-graph-down-arrow"></i></span>
                        <span class="meta"><span class="k">Payout</span><span class="v">{{ $pct($disb['payout_pct'] ?? null) }} · {{ $money($disb['payout_amt'] ?? null) }}</span></span>
                    </div>
                    <div class="cw-report-row is-net is-wide">
                        <span class="ico"><i class="bi bi-piggy-bank"></i></span>
                        <span class="meta"><span class="k">Net Revenue</span><span class="v">{{ $money($disb['net_revenue'] ?? null) }}</span></span>
                    </div>
                    <div class="cw-report-row is-wide">
                        <span class="ico"><i class="bi bi-upc"></i></span>
                        <span class="meta"><span class="k">UTR</span><span class="v">{{ $mailUtr }}</span></span>
                    </div>
                    @if(filled($disb['note'] ?? null))
                        <div class="cw-report-row is-wide">
                            <span class="ico"><i class="bi bi-sticky"></i></span>
                            <span class="meta"><span class="k">Note</span><span class="v is-muted">{{ $disb['note'] }}</span></span>
                        </div>
                    @endif
                    @if($disbReported)
                        <div class="cw-report-row is-green is-wide">
                            <span class="ico"><i class="bi bi-check2-circle"></i></span>
                            <span class="meta"><span class="k">Reported On</span><span class="v">{{ $reportedAt }}</span></span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="cw-report-sec is-mail">
                <div class="cw-report-sec-head">
                    <span class="cw-report-sec-ico is-mail"><i class="bi bi-envelope-paper"></i></span>
                    <span class="cw-report-sec-title">Mail to Bank (goes to PMS)</span>
                </div>
                @if($showMailEditForm)
                    @php
                        $mailFormId = $canCorrectPmsMail && $disbReported
                            ? 'cwMailToBankCorrectForm'
                            : 'cwDisbursementReportForm';
                        $otcChoices = ['Pending PDD', 'PDD Cleared', 'OTC Cleared'];
                    @endphp
                    <div class="cw-report-mail-form" id="cwDisbursementReportMailFields">
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label mb-1" for="cwReportAppNo">Application Number</label>
                                <input form="{{ $mailFormId }}" type="text" name="application_number" id="cwReportAppNo" class="form-control form-control-sm" maxlength="100" value="{{ $mailAppNo }}" placeholder="Enter application number">
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="cwReportLan">LAN / LOS / CBS</label>
                                <input form="{{ $mailFormId }}" type="text" name="lan_number" id="cwReportLan" class="form-control form-control-sm" maxlength="100" value="{{ $mailLan }}" placeholder="Loan A/c / LOS / CBS">
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="cwReportOtc">OTC / PDD</label>
                                <div class="cw-otc-dd" id="cwReportOtcDd" data-otc-dd>
                                    <input form="{{ $mailFormId }}" type="hidden" name="otc_pdd" id="cwReportOtc" value="{{ $mailOtc }}">
                                    <button type="button" class="cw-otc-trigger" id="cwReportOtcTrigger" aria-haspopup="listbox" aria-expanded="false">
                                        <span class="lbl {{ $mailOtc === '' ? 'is-ph' : '' }}">{{ $mailOtc !== '' ? $mailOtc : 'Select status' }}</span>
                                        <i class="bi bi-chevron-down chev" aria-hidden="true"></i>
                                    </button>
                                    <ul class="cw-otc-menu" role="listbox" aria-label="OTC / PDD status">
                                        @foreach($otcChoices as $choice)
                                            <li role="none">
                                                <button type="button"
                                                        role="option"
                                                        data-value="{{ $choice }}"
                                                        class="{{ $mailOtc === $choice ? 'is-active' : '' }}"
                                                        aria-selected="{{ $mailOtc === $choice ? 'true' : 'false' }}">
                                                    {{ $choice }}
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="cwReportBankBranch">Bank Branch (lender)</label>
                                <input form="{{ $mailFormId }}" type="text" name="bank_branch" id="cwReportBankBranch" class="form-control form-control-sm" maxlength="150" value="{{ $mailBankBranch }}" placeholder="{{ $masterBranch !== '' ? $masterBranch : 'From Bank Master' }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="cwReportBankerName">Banker Name</label>
                                <input form="{{ $mailFormId }}" type="text" name="banker_name" id="cwReportBankerName" class="form-control form-control-sm" maxlength="120" value="{{ $mailBankerName }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="cwReportBankerContact">Banker Contact</label>
                                <input form="{{ $mailFormId }}" type="text" name="banker_contact" id="cwReportBankerContact" class="form-control form-control-sm" maxlength="40" value="{{ $mailBankerContact }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label mb-1" for="cwReportBankerMail">Banker Mail ID</label>
                                <input form="{{ $mailFormId }}" type="email" name="banker_mail" id="cwReportBankerMail" class="form-control form-control-sm" maxlength="255" value="{{ $mailBankerMail }}" placeholder="banker@bank.com">
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="cwReportInsurance">Insurance Amt</label>
                                <input form="{{ $mailFormId }}" type="text" name="insurance_amt" id="cwReportInsurance" class="form-control form-control-sm js-cw-report-inr" inputmode="decimal" value="{{ $mailInsurance !== null && $mailInsurance !== '' ? $indianAmt($mailInsurance, 2) : '' }}" placeholder="0.00" autocomplete="off">
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="cwReportPf">PF Collected %</label>
                                <input form="{{ $mailFormId }}" type="text" name="pf_collected_pct" id="cwReportPf" class="form-control form-control-sm js-cw-report-pct" inputmode="decimal" value="{{ $mailPf !== null && $mailPf !== '' ? $mailPf : '' }}" placeholder="0.00" maxlength="6" autocomplete="off">
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="cwReportDsaPct">DSA Payout %</label>
                                <input form="{{ $mailFormId }}" type="text" name="dsa_payout_pct" id="cwReportDsaPct" class="form-control form-control-sm js-cw-report-dsa js-cw-report-pct" inputmode="decimal" value="{{ $mailDsaPct !== null && $mailDsaPct !== '' ? $mailDsaPct : '' }}" placeholder="0.00" maxlength="6" autocomplete="off">
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="cwReportDsaAmt">DSA Payout Amount</label>
                                <input type="text" id="cwReportDsaAmt" class="form-control form-control-sm" value="{{ $mailDsaAmt !== null && $mailDsaAmt !== '' ? $indianAmt($mailDsaAmt, 2) : '' }}" readonly tabindex="-1">
                                <input type="hidden" id="cwReportDisbAmt" value="{{ $disb['amount'] ?? '' }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label mb-1" for="cwReportSubvention">Any Subvention</label>
                                <input form="{{ $mailFormId }}" type="text" name="subvention" id="cwReportSubvention" class="form-control form-control-sm" maxlength="500" value="{{ $mailSubvention }}" placeholder="Subvention note or amount">
                            </div>
                        </div>
                    </div>
                @else
                    <div class="cw-report-rows">
                        <div class="cw-report-row"><span class="ico"><i class="bi bi-file-earmark-text"></i></span><span class="meta"><span class="k">Application Number</span><span class="v">{{ $mailAppNo !== '' ? $mailAppNo : '—' }}</span></span></div>
                        <div class="cw-report-row"><span class="ico"><i class="bi bi-hash"></i></span><span class="meta"><span class="k">LAN / LOS / CBS</span><span class="v">{{ $mailLan !== '' ? $mailLan : '—' }}</span></span></div>
                        <div class="cw-report-row"><span class="ico"><i class="bi bi-clipboard-check"></i></span><span class="meta"><span class="k">OTC / PDD</span><span class="v">{{ $mailOtc !== '' ? $mailOtc : '—' }}</span></span></div>
                        <div class="cw-report-row"><span class="ico"><i class="bi bi-building"></i></span><span class="meta"><span class="k">Bank Branch</span><span class="v">{{ $mailBankBranch !== '' ? $mailBankBranch : '—' }}</span></span></div>
                        <div class="cw-report-row is-wide"><span class="ico"><i class="bi bi-envelope"></i></span><span class="meta"><span class="k">Banker Mail</span><span class="v">{{ $mailBankerMail !== '' ? $mailBankerMail : '—' }}</span></span></div>
                        <div class="cw-report-row is-amt"><span class="ico"><i class="bi bi-shield"></i></span><span class="meta"><span class="k">Insurance</span><span class="v">{{ $money($mailInsurance) }}</span></span></div>
                        <div class="cw-report-row"><span class="ico"><i class="bi bi-percent"></i></span><span class="meta"><span class="k">PF Collected %</span><span class="v">{{ $pct($mailPf) }}</span></span></div>
                        <div class="cw-report-row"><span class="ico"><i class="bi bi-percent"></i></span><span class="meta"><span class="k">DSA Payout %</span><span class="v">{{ $pct($mailDsaPct) }}</span></span></div>
                        <div class="cw-report-row is-amt"><span class="ico"><i class="bi bi-cash"></i></span><span class="meta"><span class="k">DSA Payout Amt</span><span class="v">{{ $money($mailDsaAmt) }}</span></span></div>
                        <div class="cw-report-row is-wide"><span class="ico"><i class="bi bi-chat-left-text"></i></span><span class="meta"><span class="k">Subvention</span><span class="v">{{ $mailSubvention !== '' ? $mailSubvention : '—' }}</span></span></div>
                    </div>
                @endif
            </div>
        </div>

        @unless($disbReported)
            <div class="cw-report-note">
                <i class="bi bi-info-circle"></i>
                <span>Notifies <strong>Accounts</strong>, <strong>PMS</strong> & <strong>Cluster</strong> with these fields, then locks edits.</span>
            </div>
        @endunless
    </div>
    <div class="cw-dr-foot">
        <button type="button" class="btn-login-cancel js-cw-disb-report-close">{{ $disbReported && ! $canCorrectPmsMail ? 'Close' : 'Cancel' }}</button>
        @if($canCorrectPmsMail && $disbReported && $pmsRejectedItem)
            <form method="POST"
                  action="{{ route('goal.bank-applications.mail-to-bank', $disbApp) }}"
                  id="cwMailToBankCorrectForm"
                  class="js-cw-ajax-save m-0"
                  data-no-loader
                  data-ajax-reload="1">
                @csrf
                @method('PATCH')
                <input type="hidden" name="resubmit" value="1">
                <input type="hidden" name="pms_item_id" value="{{ $pmsRejectedItem->id }}">
                <button type="submit" class="btn-login-save" id="cwMailToBankCorrectSubmit">
                    <i class="bi bi-arrow-repeat"></i> Resubmit to PMS
                </button>
            </form>
        @elseif(! $disbReported && $canEdit)
            <form method="POST"
                  action="{{ route('goal.bank-applications.disbursement-report', $disbApp) }}"
                  id="cwDisbursementReportForm"
                  class="js-cw-ajax-save m-0"
                  data-no-loader
                  data-ajax-reload="1">
                @csrf
                <button type="submit" class="btn-login-save" id="cwDisbursementReportSubmit">
                    <i class="bi bi-send-check"></i> Confirm Report
                </button>
            </form>
        @endif
    </div>
</aside>
@push('scripts')
<script>
(function () {
    var drawer = document.getElementById('cwDisbursementReportDrawer');
    var backdrop = document.getElementById('cwDisbursementReportBackdrop');
    if (!drawer) return;

    function portalToBody(el) {
        if (el && el.parentElement !== document.body) {
            document.body.appendChild(el);
        }
    }

    function parseNum(v) {
        var n = parseFloat(String(v == null ? '' : v).replace(/[^\d.\-]/g, ''));
        return isFinite(n) ? n : null;
    }
    function formatIndian(n, decimals) {
        if (n === null || n === undefined || !isFinite(n)) return '';
        decimals = decimals == null ? 2 : decimals;
        try {
            return Number(n).toLocaleString('en-IN', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            });
        } catch (e) {
            return (Math.round(n * Math.pow(10, decimals)) / Math.pow(10, decimals)).toFixed(decimals);
        }
    }
    function clampPct(el) {
        if (!el) return null;
        var raw = String(el.value || '').replace(/[^\d.]/g, '');
        if (raw === '') { el.value = ''; return null; }
        var parts = raw.split('.');
        if (parts.length > 2) raw = parts[0] + '.' + parts.slice(1).join('');
        var n = parseFloat(raw);
        if (!isFinite(n)) { el.value = ''; return null; }
        if (n > 100) n = 100;
        if (n < 0) n = 0;
        // Keep typing friendly: only force-cap display when over 100
        if (parseFloat(raw) > 100) {
            el.value = String(n);
        } else {
            el.value = raw;
        }
        return n;
    }
    function formatInrInput(el) {
        if (!el) return null;
        var n = parseNum(el.value);
        if (n === null) { el.value = ''; return null; }
        el.value = formatIndian(n, 2);
        return n;
    }
    function recalcReportDsa() {
        var pctEl = document.getElementById('cwReportDsaPct');
        var amtEl = document.getElementById('cwReportDsaAmt');
        var disbEl = document.getElementById('cwReportDisbAmt');
        if (!pctEl || !amtEl) return;
        var disb = parseNum(disbEl && disbEl.value);
        var pct = clampPct(pctEl);
        if (disb !== null && pct !== null) {
            amtEl.value = formatIndian(Math.round(disb * (pct / 100) * 100) / 100, 2);
        } else {
            amtEl.value = '';
        }
    }
    drawer.querySelectorAll('.js-cw-report-pct').forEach(function (el) {
        el.addEventListener('input', function () {
            clampPct(el);
            if (el.id === 'cwReportDsaPct') recalcReportDsa();
        });
        el.addEventListener('blur', function () {
            var n = clampPct(el);
            if (n !== null) el.value = String(n);
            if (el.id === 'cwReportDsaPct') recalcReportDsa();
        });
    });
    drawer.querySelectorAll('.js-cw-report-inr').forEach(function (el) {
        el.addEventListener('blur', function () { formatInrInput(el); });
        if (el.value) formatInrInput(el);
    });
    var reportForm = document.getElementById('cwDisbursementReportForm');
    if (reportForm) {
        reportForm.addEventListener('submit', function () {
            drawer.querySelectorAll('.js-cw-report-inr').forEach(function (el) {
                var n = parseNum(el.value);
                el.value = n === null ? '' : String(n);
            });
            drawer.querySelectorAll('.js-cw-report-pct').forEach(function (el) {
                var n = clampPct(el);
                if (n !== null && n > 100) el.value = '100';
            });
        });
    }
    recalcReportDsa();

    function closeOtcDd() {
        var dd = document.getElementById('cwReportOtcDd');
        var trigger = document.getElementById('cwReportOtcTrigger');
        if (dd) dd.classList.remove('is-open');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
    }
    function bindOtcDd() {
        var dd = document.getElementById('cwReportOtcDd');
        if (!dd || dd.dataset.bound === '1') return;
        dd.dataset.bound = '1';
        var trigger = document.getElementById('cwReportOtcTrigger');
        var hidden = document.getElementById('cwReportOtc');
        var label = trigger ? trigger.querySelector('.lbl') : null;
        if (trigger) {
            trigger.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var open = dd.classList.toggle('is-open');
                trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }
        dd.querySelectorAll('.cw-otc-menu button[data-value]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var val = btn.getAttribute('data-value') || '';
                if (hidden) hidden.value = val;
                if (label) {
                    label.textContent = val || 'Select status';
                    label.classList.toggle('is-ph', !val);
                }
                dd.querySelectorAll('.cw-otc-menu button[data-value]').forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                closeOtcDd();
            });
        });
        document.addEventListener('click', function (e) {
            if (!dd.contains(e.target)) closeOtcDd();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeOtcDd();
        });
    }
    bindOtcDd();

    function openDrawer() {
        portalToBody(backdrop);
        portalToBody(drawer);
        closeOtcDd();
        if (backdrop) {
            backdrop.hidden = false;
            requestAnimationFrame(function () { backdrop.classList.add('is-open'); });
        }
        drawer.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('cw-disb-report-open');
        recalcReportDsa();
        var closeBtn = drawer.querySelector('.js-cw-disb-report-close');
        if (closeBtn) {
            setTimeout(function () { try { closeBtn.focus(); } catch (e) {} }, 80);
        }
    }

    function closeDrawer() {
        closeOtcDd();
        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        if (backdrop) {
            backdrop.classList.remove('is-open');
            setTimeout(function () {
                if (backdrop && !backdrop.classList.contains('is-open')) backdrop.hidden = true;
            }, 220);
        }
        document.body.classList.remove('cw-disb-report-open');
    }

    document.addEventListener('click', function (e) {
        var openBtn = e.target.closest('.js-cw-disb-report-open');
        if (openBtn) {
            e.preventDefault();
            openDrawer();
            return;
        }
        if (e.target.closest('.js-cw-disb-report-close')) {
            e.preventDefault();
            closeDrawer();
            return;
        }
        if (e.target === backdrop) {
            closeDrawer();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
            closeDrawer();
        }
    });
})();
</script>
@endpush
@endif

@if($canEdit && $disbApp && $sanctionDone && ! $disbReported)
@php
    $modalAmount = $disb['amount'] ?? '';
    $modalPayin = $disb['payin_pct'] ?? $defaultPayin;
    $modalPayout = $disb['payout_pct'] ?? $defaultPayout;
    $modalDate = $disb['disbursed_on'] ?? now()->toDateString();
    $modalNote = $disb['note'] ?? '';
@endphp
<style>
#cwDisbursementDetailsModal .modal-content{border:0;border-radius:16px;overflow:hidden;box-shadow:0 20px 48px rgba(15,23,42,.18)}
#cwDisbursementDetailsModal .modal-header{
    display:flex;align-items:center;gap:10px;padding:1rem 1.15rem;border-bottom:1px solid #eef2f7;background:#fff;
}
#cwDisbursementDetailsModal .modal-title{margin:0;font-size:1.05rem;font-weight:700;color:#0f172a}
#cwDisbursementDetailsModal .modal-close{
    margin-left:auto;width:34px;height:34px;border:0;border-radius:10px;background:#f1f5f9;color:#64748b;
    display:inline-flex;align-items:center;justify-content:center;
}
#cwDisbursementDetailsModal .modal-close:hover{background:#e2e8f0;color:#0f172a}
#cwDisbursementDetailsModal .modal-body{padding:1.1rem 1.15rem 1rem;background:#fff}
#cwDisbursementDetailsModal .form-label{font-size:.82rem;font-weight:700;color:#334155;margin-bottom:.35rem}
#cwDisbursementDetailsModal .form-control{
    height:44px;border-radius:10px;border:1px solid #dbe3f0;font-size:.9rem;font-weight:600;
}
#cwDisbursementDetailsModal .form-control:focus{border-color:#14b8a6;box-shadow:0 0 0 3px rgba(20,184,166,.18)}
#cwDisbursementDetailsModal textarea.form-control{height:auto;min-height:80px;font-weight:500}
#cwDisbursementDetailsModal .form-text{margin-top:.35rem;font-size:.75rem;color:#64748b}
#cwDisbursementDetailsModal .cw-disb-calc{
    display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:.85rem;
    padding:.75rem;border-radius:12px;background:#f8fafc;border:1px solid #eef2f7;
}
#cwDisbursementDetailsModal .cw-disb-calc .k{display:block;font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.03em}
#cwDisbursementDetailsModal .cw-disb-calc .v{display:block;margin-top:2px;font-size:.92rem;font-weight:800;color:#0f172a;font-variant-numeric:tabular-nums}
#cwDisbursementDetailsModal .modal-footer{
    display:flex;justify-content:flex-end;align-items:center;gap:10px;
    padding:.9rem 1.15rem;border-top:1px solid #eef2f7;background:#f8fafc;
}
#cwDisbursementDetailsModal .btn-login-cancel,
#cwDisbursementDetailsModal .btn-login-save{
    height:42px;padding:0 16px;border-radius:10px;font-size:.86rem;font-weight:700;
    display:inline-flex;align-items:center;justify-content:center;gap:6px;cursor:pointer;
}
#cwDisbursementDetailsModal .btn-login-cancel{border:1px solid #cbd5e1;background:#fff;color:#475569}
#cwDisbursementDetailsModal .btn-login-save{border:0;background:#0d9488;color:#fff;box-shadow:0 6px 14px rgba(13,148,136,.28)}
</style>
<div class="modal fade" id="cwDisbursementDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="POST"
              action="{{ route('goal.bank-applications.disbursement-details', $disbApp) }}"
              id="cwDisbursementDetailsForm"
              class="modal-content js-cw-ajax-save"
              data-no-loader
              data-ajax-reload="1">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title">Disbursement Details</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="cwDisbAmount">Disbursed amount <span class="text-danger">*</span></label>
                        <input type="text" name="amount" id="cwDisbAmount" class="form-control js-cw-disb-calc js-cw-num-only" required inputmode="decimal" autocomplete="off" value="{{ $modalAmount }}" placeholder="0.00">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cwDisbDate">Disbursement date <span class="text-danger">*</span></label>
                        <input type="date" name="disbursed_on" id="cwDisbDate" class="form-control" required value="{{ $modalDate }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cwDisbPayin">Payin % <span class="text-danger">*</span></label>
                        <input type="text" name="payin_pct" id="cwDisbPayin" class="form-control js-cw-disb-calc js-cw-num-only" required inputmode="decimal" autocomplete="off" value="{{ $modalPayin }}" placeholder="0.00">
                        <div class="form-text">Default policy {{ $defaultPayin }}%</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cwDisbPayout">Payout % <span class="text-danger">*</span></label>
                        <input type="text" name="payout_pct" id="cwDisbPayout" class="form-control js-cw-disb-calc js-cw-num-only" required inputmode="decimal" autocomplete="off" value="{{ $modalPayout }}" placeholder="0.00">
                        <div class="form-text">Default policy {{ $defaultPayout }}%</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="cwDisbNote">Note <span class="text-muted fw-semibold">(optional)</span></label>
                        <input type="text" name="note" id="cwDisbNote" class="form-control" maxlength="2000" value="{{ $modalNote }}" placeholder="Optional note">
                    </div>
                </div>
                <div class="cw-disb-calc">
                    <div><span class="k">Payin Amt</span><span class="v" id="cwDisbPayinAmt">—</span></div>
                    <div><span class="k">Payout Amt</span><span class="v" id="cwDisbPayoutAmt">—</span></div>
                    <div><span class="k">Net Revenue</span><span class="v" id="cwDisbNet">—</span></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-login-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-login-save"><i class="bi bi-check2"></i> Save Details</button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script>
(function () {
    function money(n) {
        if (!isFinite(n)) return '—';
        return '₹ ' + Math.round(n).toLocaleString('en-IN');
    }
    function sanitizeNum(el) {
        if (!el) return;
        var raw = String(el.value || '');
        var cleaned = raw.replace(/[^0-9.]/g, '');
        var parts = cleaned.split('.');
        if (parts.length > 2) {
            cleaned = parts[0] + '.' + parts.slice(1).join('');
        }
        if (cleaned !== raw) el.value = cleaned;
    }
    function recalc() {
        var amount = parseFloat(document.getElementById('cwDisbAmount')?.value || '');
        var payin = parseFloat(document.getElementById('cwDisbPayin')?.value || '');
        var payout = parseFloat(document.getElementById('cwDisbPayout')?.value || '');
        var payinAmt = (isFinite(amount) && isFinite(payin)) ? (amount * payin / 100) : NaN;
        var payoutAmt = (isFinite(amount) && isFinite(payout)) ? (amount * payout / 100) : NaN;
        var net = (isFinite(payinAmt) && isFinite(payoutAmt)) ? (payinAmt - payoutAmt) : NaN;
        var elPayin = document.getElementById('cwDisbPayinAmt');
        var elPayout = document.getElementById('cwDisbPayoutAmt');
        var elNet = document.getElementById('cwDisbNet');
        if (elPayin) elPayin.textContent = money(payinAmt);
        if (elPayout) elPayout.textContent = money(payoutAmt);
        if (elNet) elNet.textContent = money(net);
    }
    document.querySelectorAll('.js-cw-num-only').forEach(function (el) {
        el.addEventListener('input', function () {
            sanitizeNum(el);
            recalc();
        });
        el.addEventListener('blur', function () {
            sanitizeNum(el);
            recalc();
        });
        el.addEventListener('change', recalc);
    });
    document.querySelectorAll('.js-cw-disb-calc:not(.js-cw-num-only)').forEach(function (el) {
        el.addEventListener('input', recalc);
        el.addEventListener('change', recalc);
    });
    var modal = document.getElementById('cwDisbursementDetailsModal');
    if (modal) {
        modal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            var focus = btn ? (btn.getAttribute('data-focus') || 'amount') : 'amount';
            setTimeout(function () {
                recalc();
                var map = { amount: 'cwDisbAmount', payin: 'cwDisbPayin', payout: 'cwDisbPayout' };
                var id = map[focus] || 'cwDisbAmount';
                var input = document.getElementById(id);
                if (input) input.focus();
            }, 180);
        });
    }
    recalc();
})();
</script>
@endpush
@endif
