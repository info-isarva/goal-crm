@php
    $accItems = ($case->accountsItems ?? collect())->sortByDesc('id')->values();
    $bmUser = auth()->user();
    $canRaisePayout = $bmUser && (
        (int) ($bmUser->crm_role_type ?? 0) === 8
        || in_array(strtolower((string) ($bmUser->job_role ?? '')), ['bm', 'branch_manager'], true)
        || in_array((int) ($bmUser->crm_role_type ?? 0), [7], true)
        || ($bmUser->hasCrmPermission('edit_case_workspace_guard') ?? false)
    );
    $canViewAccounts = $bmUser && ($bmUser->hasCrmPermission('accounts_queue_guard') ?? false);
    $inr = fn ($n) => '₹ '.number_format((float) $n, 2);
    $pctFmt = function ($n) {
        if ($n === null || $n === '') {
            return null;
        }

        return rtrim(rtrim(number_format((float) $n, 2), '0'), '.').'%';
    };
@endphp

@foreach($accItems as $acc)
    @continue($case->isNoPayoutSource() || ! $acc->payinCompleted())
    @php
        $commercial = app(\App\Services\Goal\GoalAccountsQueueService::class)->commercialTerms(
            is_array($case->branch_mis) ? $case->branch_mis : []
        );
        $payoutExpected = $acc->payout?->expected_amount
            ?? ($commercial['payout_amount'] ?? null);
        $st = $acc->payout_request_status ?: 'Awaiting BM';
        $badgeClass = match ($st) {
            'Released' => 'bm-pr-badge is-ok',
            'Requested' => 'bm-pr-badge is-wait',
            default => 'bm-pr-badge is-action',
        };
        $badgeText = match ($st) {
            'Released' => 'Released',
            'Requested' => 'Sent to Accounts',
            default => 'Action needed',
        };

        $leadSourceRaw = strtolower(trim((string) ($case->lead?->source ?? data_get($case->customer_details, 'lead_source') ?? '')));
        $leadType = match (true) {
            str_contains($leadSourceRaw, 'vrm') => 'vrm',
            str_contains($leadSourceRaw, 'direct') => 'direct',
            str_contains($leadSourceRaw, 'connector') => 'connector',
            default => 'other',
        };
        $leadTypeLabel = match ($leadType) {
            'vrm' => 'VRM',
            'direct' => 'Direct Source',
            'connector' => 'Connector Source',
            default => $leadSourceRaw !== '' ? ucwords(str_replace('_', ' ', $leadSourceRaw)) : '—',
        };
        $vrmName = null;
        if ($leadType === 'vrm') {
            $vrmName = $case->lead?->vrmCalls()->with('user:id,name')->latest()->first()?->user?->name
                ?? $case->lead?->creator?->name
                ?? '—';
        }
        $salesStaffName = $case->owner?->name ?: '—';
        $connectorDetails = is_array(data_get($case->customer_details, 'connector'))
            ? data_get($case->customer_details, 'connector')
            : [];
    @endphp
    <div class="bm-pr" id="bm-payout-request">
        <div class="bm-pr-top">
            <div class="bm-pr-title">
                <span class="bm-pr-ico" aria-hidden="true"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <div class="bm-pr-h">Pay-in completed · {{ $leadType === 'direct' ? 'No payout (Direct Source)' : 'Raise payout request' }}</div>
                    <div class="bm-pr-sub">{{ $leadType === 'direct' ? 'Direct Source cases do not carry a payout.' : 'Accounts pays the branch only after you submit this request' }}</div>
                </div>
            </div>
            <span class="{{ $leadType === 'direct' ? 'bm-pr-badge is-ok' : $badgeClass }}">{{ $leadType === 'direct' ? 'No payout' : $badgeText }}</span>
        </div>

        <div class="bm-pr-stats">
            <div class="bm-pr-stat">
                <i class="bi bi-person"></i>
                <div>
                    <span>Customer</span>
                    <strong>{{ $case->customer_name ?: '—' }}</strong>
                </div>
            </div>
            <div class="bm-pr-stat">
                <i class="bi bi-building"></i>
                <div>
                    <span>Branch</span>
                    <strong>{{ $case->orgUnit?->name ?: '—' }}</strong>
                </div>
            </div>
            <div class="bm-pr-stat">
                <i class="bi bi-diagram-3"></i>
                <div>
                    <span>Lead Type</span>
                    <strong>{{ $leadTypeLabel }}</strong>
                </div>
            </div>
            <div class="bm-pr-stat">
                <i class="bi bi-receipt"></i>
                <div>
                    <span>Pay-in total</span>
                    <strong>{{ $acc->invoice_total_amount !== null ? $inr($acc->invoice_total_amount) : '—' }}</strong>
                </div>
            </div>
            <div class="bm-pr-stat">
                <i class="bi bi-wallet2"></i>
                <div>
                    <span>Expected payout</span>
                    <strong>{{ $leadType === 'direct' ? 'No payout' : ($payoutExpected !== null ? $inr($payoutExpected) : '—') }}</strong>
                </div>
            </div>
        </div>

        @if($leadType === 'vrm')
            <div class="bm-pr-note is-wait" style="margin-bottom:10px;">
                <i class="bi bi-headset"></i>
                <div>
                    <strong>VRM Name:</strong> {{ $vrmName ?: '—' }}
                    &nbsp;·&nbsp;
                    <strong>Sales Staff Name:</strong> {{ $salesStaffName }}
                </div>
            </div>
        @elseif($leadType === 'connector')
            <div class="bm-pr-note is-wait" style="margin-bottom:10px;">
                <i class="bi bi-person-vcard"></i>
                <div>
                    <strong>Connector Details:</strong>
                    {{ trim((string) ($connectorDetails['name'] ?? '')) ?: '—' }}
                    @if(!empty($connectorDetails['phone'])) · {{ $connectorDetails['phone'] }} @endif
                    @if(!empty($connectorDetails['email'])) · {{ $connectorDetails['email'] }} @endif
                    @if(!empty($connectorDetails['bank_name'])) · Bank: {{ $connectorDetails['bank_name'] }} @endif
                    @if(!empty($connectorDetails['account_number'])) · A/C: {{ $connectorDetails['account_number'] }} @endif
                    @if(!empty($connectorDetails['ifsc'])) · IFSC: {{ $connectorDetails['ifsc'] }} @endif
                </div>
            </div>
        @endif

        @if($leadType === 'direct')
            <div class="bm-pr-note is-ok">
                <i class="bi bi-info-circle"></i>
                <div>
                    <strong>Direct Source</strong> — No payout applicable for this case.
                </div>
            </div>
        @elseif($acc->payoutRequestReleased())
            <div class="bm-pr-note is-ok">
                <i class="bi bi-shield-check"></i>
                <div>
                    Accounts released payout
                    <span>{{ optional($acc->payout_released_at)->format('d M Y, h:i A') ?: '—' }}</span>
                    @php $shownPayoutPct = $commercial['payout_pct'] ?? $acc->referral_pct; @endphp
                    @if($shownPayoutPct !== null)
                        · {{ $leadType === 'connector' ? 'Connector' : 'Payout' }} {{ $pctFmt($shownPayoutPct) }}
                        @if($acc->referral_name) ({{ $acc->referral_name }}) @endif
                    @endif
                </div>
            </div>
        @elseif($acc->payout_request_status === 'Requested')
            <div class="bm-pr-note is-wait">
                <i class="bi bi-hourglass-split"></i>
                <div>
                    Request sent {{ optional($acc->payout_requested_at)->format('d M Y, h:i A') ?: '—' }}
                    by {{ $acc->payoutRequester?->name ?: 'BM' }}. Waiting for Accounts release.
                    @php $shownReqPct = $commercial['payout_pct'] ?? $acc->referral_pct; @endphp
                    @if($shownReqPct !== null)
                        <span>{{ $leadType === 'connector' ? 'Connector' : 'Payout' }}: {{ $acc->referral_name ?: '—' }} · {{ $pctFmt($shownReqPct) }}</span>
                    @endif
                </div>
            </div>
        @elseif($canRaisePayout)
            @if($acc->payout_request_status === 'Rejected')
                <div class="bm-pr-note mb-2" style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;">
                    <i class="bi bi-x-octagon-fill text-danger"></i>
                    <div>
                        <strong>Payout request rejected by Accounts.</strong>
                        @if(filled(data_get($acc->workspace_meta, 'payout_reject_reason')))
                            <span>Reason: {{ data_get($acc->workspace_meta, 'payout_reject_reason') }}</span>
                        @endif
                        <span>Please review and resubmit below.</span>
                    </div>
                </div>
            @endif
            <form method="POST" action="{{ route('goal.accounts.payout-request', $acc) }}" class="bm-pr-form">
                @csrf
                @if($leadType === 'connector')
                    <input type="hidden" name="referral_name" value="{{ old('referral_name', $acc->referral_name ?: trim((string) ($connectorDetails['name'] ?? ''))) }}">
                @endif
                <div class="bm-pr-fields">
                    @php
                        $maxPayinPct = isset($commercial['payin_pct']) && (float) $commercial['payin_pct'] > 0
                            ? (float) $commercial['payin_pct']
                            : 100;
                        $defaultConnPct = $acc->referral_pct !== null
                            ? $acc->referral_pct
                            : ($commercial['payout_pct'] ?? null);
                    @endphp
                    <div class="bm-pr-field pct" style="min-width:140px;">
                        <label for="bm-ref-pct-{{ $acc->id }}">{{ $leadType === 'connector' ? 'Connector %' : 'Payout %' }} <em>(Max {{ rtrim(rtrim(number_format($maxPayinPct, 2), '0'), '.') }}%)</em></label>
                        <input id="bm-ref-pct-{{ $acc->id }}" type="number" step="0.01" min="0" max="{{ $maxPayinPct }}" name="referral_pct"
                               value="{{ old('referral_pct', $defaultConnPct) }}" placeholder="0">
                    </div>
                    <div class="bm-pr-field grow">
                        <label for="bm-ref-note-{{ $acc->id }}">Note <em>(optional)</em></label>
                        <input id="bm-ref-note-{{ $acc->id }}" type="text" name="referral_note" maxlength="2000"
                               value="{{ old('referral_note', $acc->referral_note) }}" placeholder="Optional">
                    </div>
                    <div class="bm-pr-field grow-2">
                        <label for="bm-req-note-{{ $acc->id }}">Message to Accounts <em>(optional)</em></label>
                        <input id="bm-req-note-{{ $acc->id }}" type="text" name="payout_request_note" maxlength="2000"
                               value="{{ old('payout_request_note', $acc->payout_request_note) }}"
                               placeholder="Optional message to Accounts">
                    </div>
                    <div class="bm-pr-actions">
                        <button type="submit" class="bm-pr-btn">
                            <i class="bi bi-send-fill"></i> Raise request
                        </button>
                        @if($canViewAccounts)
                            <a href="{{ route('goal.accounts.show', $acc) }}" class="bm-pr-link">Accounts</a>
                        @endif
                    </div>
                </div>
            </form>
        @else
            <div class="bm-pr-note">
                <i class="bi bi-info-circle"></i>
                <div>Pay-in completed. Branch Manager will raise the payout request.</div>
            </div>
        @endif
    </div>
@endforeach

@once
@push('styles')
<style>
.bm-pr{
    margin:0 0 14px;
    border:1px solid #d1fae5;
    border-radius:12px;
    background:#fff;
    overflow:hidden;
    box-shadow:0 1px 2px rgba(15,23,42,.04);
}
.bm-pr-top{
    display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;
    padding:10px 12px;
    background:linear-gradient(90deg,#ecfdf5,#f8fffb);
    border-bottom:1px solid #e2f5ea;
}
.bm-pr-title{display:flex;align-items:flex-start;gap:10px;min-width:0}
.bm-pr-ico{
    width:28px;height:28px;border-radius:8px;flex:0 0 auto;
    display:inline-flex;align-items:center;justify-content:center;
    background:#059669;color:#fff;font-size:.95rem;
}
.bm-pr-h{font-size:.9rem;font-weight:700;color:#0b1f3a;line-height:1.25}
.bm-pr-sub{font-size:.72rem;color:#64748b;margin-top:1px}
.bm-pr-badge{
    font-size:.68rem;font-weight:700;letter-spacing:.02em;text-transform:uppercase;
    border-radius:999px;padding:4px 9px;white-space:nowrap;
}
.bm-pr-badge.is-action{background:#dbeafe;color:#1d4ed8}
.bm-pr-badge.is-wait{background:#fef3c7;color:#92400e}
.bm-pr-badge.is-ok{background:#d1fae5;color:#065f46}
.bm-pr-stats{
    display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;
    padding:10px 12px;border-bottom:1px solid #f1f5f9;
}
.bm-pr-stat{
    display:flex;align-items:flex-start;gap:7px;min-width:0;
    padding:7px 8px;border-radius:8px;background:#f8fafc;
}
.bm-pr-stat > i{color:#059669;font-size:.85rem;margin-top:2px}
.bm-pr-stat span{display:block;font-size:.65rem;color:#64748b;line-height:1.2}
.bm-pr-stat strong{display:block;font-size:.8rem;color:#0f172a;font-weight:650;line-height:1.25;word-break:break-word}
.bm-pr-form{padding:10px 12px 12px}
.bm-pr-form-label{
    display:flex;align-items:center;gap:6px;
    font-size:.75rem;font-weight:650;color:#0b1f3a;margin-bottom:8px;
}
.bm-pr-form-label i{color:#059669}
.bm-pr-form-label em{font-style:normal;font-weight:500;color:#94a3b8}
.bm-pr-fields{display:flex;flex-wrap:wrap;gap:8px;align-items:end}
.bm-pr-field{display:flex;flex-direction:column;gap:3px;min-width:0}
.bm-pr-field.grow{flex:1 1 140px}
.bm-pr-field.grow-2{flex:2 1 180px}
.bm-pr-field.pct{flex:0 0 72px}
.bm-pr-field label{font-size:.65rem;color:#64748b;margin:0}
.bm-pr-field input{
    height:34px;border:1px solid #dbe3ee;border-radius:8px;
    padding:0 10px;font-size:.8rem;color:#0f172a;background:#fff;width:100%;
}
.bm-pr-field input:focus{outline:none;border-color:#34d399;box-shadow:0 0 0 3px rgba(16,185,129,.12)}
.bm-pr-actions{display:flex;align-items:center;gap:8px;flex:0 0 auto;padding-bottom:1px}
.bm-pr-btn{
    height:34px;border:0;border-radius:8px;padding:0 12px;
    background:#059669;color:#fff;font-size:.8rem;font-weight:650;
    display:inline-flex;align-items:center;gap:6px;cursor:pointer;
}
.bm-pr-btn:hover{background:#047857}
.bm-pr-link{font-size:.75rem;color:#475569;text-decoration:none;font-weight:600}
.bm-pr-link:hover{color:#0b1f3a;text-decoration:underline}
.bm-pr-note{
    display:flex;align-items:flex-start;gap:8px;
    margin:0;padding:10px 12px;font-size:.8rem;color:#334155;
}
.bm-pr-note i{margin-top:2px}
.bm-pr-note span{display:inline;color:#64748b}
.bm-pr-note.is-ok{background:#ecfdf5;color:#065f46}
.bm-pr-note.is-wait{background:#fffbeb;color:#92400e}
@media (max-width: 991px){
    .bm-pr-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width: 575px){
    .bm-pr-stats{grid-template-columns:1fr}
    .bm-pr-actions{width:100%}
    .bm-pr-btn{width:100%;justify-content:center}
}
</style>
@endpush
@endonce
