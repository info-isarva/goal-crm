@php
    $brBank = is_array($case->bm_reco ?? null) ? $case->bm_reco : [];
    $recoBankStatus = (string) ($brBank['approval_status'] ?? $brBank['status'] ?? '');
    $showApprovedBank = $recoBankStatus === 'Approved' && filled($brBank['suggested_bank'] ?? null);
    $recoAmountDisp = \App\Helpers\MoneyFormatter::formatIndian(
        $brBank['recommended_amount'] ?? $brBank['amount'] ?? $brBank['required_amount'] ?? $case->loan_amount,
        2
    );
    $approvedAtDisp = null;
    if (! empty($brBank['approved_at'])) {
        try {
            $approvedAtDisp = \Illuminate\Support\Carbon::parse($brBank['approved_at'])->timezone(config('app.timezone'))->format('d M Y, h:i a');
        } catch (\Throwable $e) {
            $approvedAtDisp = (string) $brBank['approved_at'];
        }
    }
    $linkedBankApp = $case->bankApplications
        ->first(function ($ba) use ($brBank) {
            return mb_strtolower((string) $ba->lender_name) === mb_strtolower((string) ($brBank['suggested_bank'] ?? ''));
        }) ?? $case->bankApplications->first();
    $bankLoginId = $linkedBankApp?->application_ref ?: ($case->application_ref ?? null);
@endphp

@if($showApprovedBank)
<div class="cw-reco-bank-approved is-compact">
    <div class="cw-reco-bank-approved-title">
        <span class="cw-reco-bank-approved-ico" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
        <div class="min-w-0 flex-1">
            <div class="cw-reco-bank-approved-heading">
                Approved BM Recommendation
                <span class="cw-reco-status is-approved">Approved</span>
            </div>
            <div class="cw-reco-bank-approved-sub">
                <span><i class="bi bi-bank2"></i> {{ $brBank['suggested_bank'] }}@if(!empty($brBank['bank_code'])) ({{ $brBank['bank_code'] }})@endif</span>
                <span class="sep">·</span>
                <span class="amt"><i class="bi bi-currency-rupee"></i> {{ $recoAmountDisp !== '' ? $recoAmountDisp : '—' }}</span>
                <span class="sep">·</span>
                <span class="{{ filled($bankLoginId) ? 'login-ok' : 'login-miss' }}">
                    <i class="bi bi-fingerprint"></i>
                    {{ filled($bankLoginId) ? $bankLoginId : 'Login ID not added' }}
                </span>
            </div>
        </div>
    </div>
    <div class="cw-reco-bank-approved-grid">
        <div class="cw-reco-bank-kv">
            <span class="cw-reco-bank-kv-ico ico-product"><i class="bi bi-house-door"></i></span>
            <div><span class="k">Requirement</span><span class="v">{{ $brBank['requirement'] ?? ($case->product ?: '—') }}</span></div>
        </div>
        <div class="cw-reco-bank-kv">
            <span class="cw-reco-bank-kv-ico ico-person"><i class="bi bi-person-badge"></i></span>
            <div><span class="k">Banker</span><span class="v">{{ $brBank['banker_name'] ?? '—' }}</span></div>
        </div>
        <div class="cw-reco-bank-kv">
            <span class="cw-reco-bank-kv-ico ico-phone"><i class="bi bi-telephone"></i></span>
            <div><span class="k">Contact</span><span class="v">{{ $brBank['banker_contact'] ?? '—' }}</span></div>
        </div>
        <div class="cw-reco-bank-kv">
            <span class="cw-reco-bank-kv-ico ico-mail"><i class="bi bi-envelope"></i></span>
            <div><span class="k">Mail</span><span class="v">{{ $brBank['banker_mail'] ?? '—' }}</span></div>
        </div>
        <div class="cw-reco-bank-kv">
            <span class="cw-reco-bank-kv-ico ico-reco"><i class="bi bi-lightbulb"></i></span>
            <div><span class="k">Recommended By</span><span class="v">{{ $brBank['by'] ?? $brBank['recommended_by'] ?? '—' }}</span></div>
        </div>
        <div class="cw-reco-bank-kv">
            <span class="cw-reco-bank-kv-ico ico-approved"><i class="bi bi-person-check"></i></span>
            <div>
                <span class="k">Approved By</span>
                <span class="v">
                    {{ $brBank['approved_by'] ?? '—' }}
                    @if($approvedAtDisp)<span class="cw-reco-bank-meta">{{ $approvedAtDisp }}</span>@endif
                </span>
            </div>
        </div>
    </div>
</div>
@elseif(in_array($recoBankStatus, ['Draft', 'Submitted', 'Pending BM', 'Pending Cluster', 'Rejected', ''], true))
@php
    $recoGatePending = in_array($recoBankStatus, ['Submitted', 'Pending BM', 'Pending Cluster'], true);
@endphp
<div class="cw-reco-bank-gate {{ $recoBankStatus === 'Rejected' ? 'is-rejected' : ($recoGatePending ? 'is-submitted' : 'is-draft') }}">
    <span class="cw-reco-bank-gate-ico" aria-hidden="true">
        <i class="bi {{ $recoBankStatus === 'Rejected' ? 'bi-x-octagon' : ($recoGatePending ? 'bi-hourglass-split' : 'bi-info-circle') }}"></i>
    </span>
    <div>
        @if($recoBankStatus === 'Pending Cluster')
            BM Recommendation is <strong>Pending Cluster</strong> — waiting for Cluster final approval before bank details appear here.
        @elseif(in_array($recoBankStatus, ['Submitted', 'Pending BM'], true))
            BM Recommendation is <strong>Pending BM</strong> — waiting for Branch Manager review, then Cluster final approval.
        @elseif($recoBankStatus === 'Rejected')
            BM Recommendation was <strong>Rejected</strong>. Revise and resubmit from the Recommendation tab.
        @else
            Complete recommendation approval first — bank details appear here after Cluster final approval (Sales → BM → Cluster).
        @endif
    </div>
</div>
@endif

@php
    $lenderApps = $case->bankApplications;
    $activeLenderApp = $linkedBankApp ?: $lenderApps->first();
    $fmtStageTs = function ($value) {
        if (! $value) {
            return null;
        }
        try {
            return \Illuminate\Support\Carbon::parse($value)->timezone(config('app.timezone'))->format('d M Y, h:i a');
        } catch (\Throwable $e) {
            return null;
        }
    };
@endphp

<div class="sec-card cw-table-card cw-lender-apps-card">
    <div class="sec-head has-line">
        <div class="cw-lender-apps-head w-100">
            <div class="sec-head-left">
                <span class="sec-ico ico-solid-green"><i class="bi bi-bank2"></i></span>
                <div>
                    <h6>Lender Applications</h6>
                    <div class="sec-sub">Complete the lender workflow: Login → Legal → Technical → Credit → Sanction.</div>
                </div>
            </div>
            @if($lenderApps->isNotEmpty() && $activeLenderApp)
                @php
                    $lenderRequestedDisp = \App\Helpers\MoneyFormatter::formatIndian($case->loan_amount, 2);
                    $lenderRecoRaw = $brBank['recommended_amount'] ?? null;
                    $lenderHasRecommended = filled($lenderRecoRaw)
                        && \App\Helpers\MoneyFormatter::parseAmount($lenderRecoRaw) !== null
                        && \App\Helpers\MoneyFormatter::parseAmount($lenderRecoRaw) > 0;
                    $lenderSecondaryRaw = $lenderHasRecommended
                        ? $lenderRecoRaw
                        : ($activeLenderApp->requested_amount
                            ?? $brBank['amount']
                            ?? $brBank['required_amount']
                            ?? null);
                    $lenderSecondaryDisp = \App\Helpers\MoneyFormatter::formatIndian($lenderSecondaryRaw, 2);
                    $lenderSecondaryLabel = $lenderHasRecommended ? 'Recommended Amount' : 'Required Amount';
                @endphp
                <div class="cw-lender-apps-tools">
                    @if($lenderApps->count() > 1)
                        <select class="cw-lender-bank-select" id="cwLenderAppSwitch" aria-label="Select lender">
                            @foreach($lenderApps as $opt)
                                <option value="lender-app-{{ $opt->id }}" @selected($activeLenderApp->id === $opt->id)>{{ $opt->lender_name }}</option>
                            @endforeach
                        </select>
                    @else
                        <span class="cw-lender-bank-chip"><i class="bi bi-bank2"></i> {{ $activeLenderApp->lender_name }}</span>
                    @endif
                    <span class="cw-lender-amt-chip" title="Customer requested amount">
                        <span class="cw-lender-amt-label">Requested Amount</span>
                        <span class="cw-lender-amt-value">{{ $lenderRequestedDisp !== '' ? '₹ '.$lenderRequestedDisp : '—' }}</span>
                    </span>
                    <span class="cw-lender-amt-chip is-recommended" title="{{ $lenderSecondaryLabel }}">
                        <span class="cw-lender-amt-label">{{ $lenderSecondaryLabel }}</span>
                        <span class="cw-lender-amt-value">{{ $lenderSecondaryDisp !== '' ? '₹ '.$lenderSecondaryDisp : '—' }}</span>
                    </span>
                </div>
            @endif
        </div>
    </div>
    <div class="cw-table-wrap">
        @if($lenderApps->isEmpty())
            <div class="cw-empty-inline">
                <span>No lender applications yet.</span>
            </div>
        @else
            @foreach($lenderApps as $ba)
                @php
                    $stages = $ba->normalizedProcessStages();
                    $stageKeys = \App\Models\GoalBankApplication::PROCESS_STAGES;
                    $isActivePanel = $activeLenderApp && (int) $activeLenderApp->id === (int) $ba->id;
                @endphp
                <div class="cw-stage-app" id="lender-app-{{ $ba->id }}" @if(! $isActivePanel) hidden @endif>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle cw-lender-table cw-stage-table">
                            <colgroup>
                                <col style="width:15%">
                                <col style="width:14%">
                                <col style="width:28%">
                                <col style="width:18%">
                                <col style="width:25%">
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
                                @foreach($stageKeys as $stageKey)
                                    @php
                                        $stageRow = $stages[$stageKey];
                                        $unlocked = $ba->isStageUnlocked($stageKey);
                                        $completed = (bool) ($stageRow['completed'] ?? false);
                                        $note = trim((string) ($stageRow['note'] ?? ''));
                                        $filePath = trim((string) ($stageRow['file_path'] ?? ''));
                                        $fileName = trim((string) ($stageRow['file_name'] ?? ''));
                                        $isLogin = $stageKey === 'login';
                                        $isSanction = $stageKey === 'sanction';
                                        $sanctionAmount = $isSanction ? ($stageRow['sanction_amount'] ?? null) : null;
                                        $hasLoginId = filled($ba->application_ref);
                                        $hasSanctionFile = $filePath !== '';
                                        $hasSanctionAmount = $isSanction && $sanctionAmount !== null && (float) $sanctionAmount > 0;
                                        $disbLocked = $ba->disbursementReported();
                                        $canAct = $canEdit && $unlocked && ! $completed && ! $disbLocked;
                                        $canComplete = $canAct && (
                                            $isLogin ? $hasLoginId : ($isSanction ? ($hasSanctionFile && $hasSanctionAmount) : true)
                                        );
                                        $rowClass = $completed ? 'is-done' : ($unlocked ? 'is-active' : 'is-locked');
                                        $statusKey = $completed ? 'completed' : ($unlocked ? 'progress' : 'locked');
                                        $updatedRaw = $stageRow['completed_at']
                                            ?? ($isSanction ? ($stageRow['file_uploaded_at'] ?? null) : null)
                                            ?? ($stageRow['noted_at'] ?? null)
                                            ?? ($isLogin && $ba->login_date ? $ba->login_date : null);
                                        $updatedDisp = $fmtStageTs($updatedRaw) ?: '—';
                                    @endphp
                                    <tr class="cw-stage-row {{ $rowClass }}">
                                        <td data-label="Stage">
                                            <div class="cw-stage-name">
                                                @if($completed)
                                                    <span class="cw-stage-dot is-done" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                                @elseif($unlocked)
                                                    <span class="cw-stage-dot is-active" aria-hidden="true"></span>
                                                @else
                                                    <span class="cw-stage-dot is-locked" aria-hidden="true"></span>
                                                @endif
                                                <span>{{ $ba->stageLabel($stageKey) }}</span>
                                            </div>
                                        </td>
                                        <td data-label="Status">
                                            @if($statusKey === 'completed')
                                                <span class="cw-stage-status is-completed"><i class="bi bi-check2"></i> Completed</span>
                                            @elseif($statusKey === 'progress')
                                                <span class="cw-stage-status is-progress"><i class="bi bi-clock"></i> In Progress</span>
                                            @else
                                                <span class="cw-stage-status is-locked"><i class="bi bi-lock"></i> Locked</span>
                                            @endif
                                        </td>
                                        <td data-label="Details">
                                            @if($isLogin)
                                                @if($hasLoginId)
                                                    <span class="cw-login-id">{{ $ba->application_ref }}</span>
                                                @else
                                                    <span class="cw-login-id is-missing">Not added</span>
                                                @endif
                                            @elseif($isSanction)
                                                @if($hasSanctionFile || $hasSanctionAmount)
                                                    <div class="cw-stage-details">
                                                        @if($hasSanctionFile)
                                                            <button type="button"
                                                                    class="cw-stage-file"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#cwSanctionPreviewModal"
                                                                    data-file-url="{{ route('goal.bank-applications.sanction-stage-file', $ba) }}"
                                                                    data-download-url="{{ route('goal.bank-applications.sanction-stage-file', ['application' => $ba, 'download' => 1]) }}"
                                                                    data-file-name="{{ $fileName !== '' ? $fileName : 'Sanction file' }}">
                                                                <i class="bi bi-file-earmark-pdf"></i>
                                                                {{ $fileName !== '' ? $fileName : 'View file' }}
                                                            </button>
                                                        @endif
                                                        @if($hasSanctionAmount)
                                                            <span class="cw-stage-amt">
                                                                Sanctioned:
                                                                ₹ {{ number_format((float) $sanctionAmount, 0) }}
                                                            </span>
                                                        @else
                                                            <span class="cw-stage-muted">Amount not added</span>
                                                        @endif
                                                        @if(filled($note))
                                                            <span class="cw-stage-note" title="{{ $note }}">{{ \Illuminate\Support\Str::limit($note, 70) }}</span>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="cw-stage-muted">File & amount required</span>
                                                @endif
                                            @elseif(filled($note))
                                                <span class="cw-stage-note" title="{{ $note }}">
                                                    <span class="cw-stage-note-label">Query added:</span>
                                                    {{ \Illuminate\Support\Str::limit($note, 80) }}
                                                </span>
                                            @else
                                                <span class="cw-stage-optional">No query (optional)</span>
                                            @endif
                                        </td>
                                        <td data-label="Updated On">
                                            <span class="cw-stage-updated">{{ $updatedDisp }}</span>
                                        </td>
                                        <td data-label="Action">
                                            <div class="cw-stage-actions">
                                                @if($isLogin)
                                                    @if($canEdit && ! $disbLocked)
                                                        <button type="button"
                                                                class="btn cw-stage-btn"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#cwBankLoginIdModal"
                                                                data-login-id-action="{{ route('goal.bank-applications.login-id', $ba) }}"
                                                                data-login-id="{{ $ba->application_ref }}"
                                                                data-lender-name="{{ $ba->lender_name }}">
                                                            <i class="bi bi-pencil"></i>
                                                            {{ $hasLoginId ? 'Edit Login ID' : 'Add Login ID' }}
                                                        </button>
                                                    @else
                                                        <span class="cw-stage-dash">{{ ($disbLocked || ! $canEdit) ? 'Locked' : '—' }}</span>
                                                    @endif
                                                @elseif($isSanction)
                                                    @if($canEdit && $unlocked && ! $disbLocked)
                                                        <button type="button"
                                                                class="btn cw-stage-btn"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#cwSanctionUploadModal"
                                                                data-sanction-upload-action="{{ route('goal.bank-applications.sanction-stage-upload', $ba) }}"
                                                                data-lender-name="{{ $ba->lender_name }}"
                                                                data-note="{{ $note }}"
                                                                data-file-name="{{ $fileName }}"
                                                                data-has-file="{{ $hasSanctionFile ? '1' : '0' }}"
                                                                data-sanction-amount="{{ $hasSanctionAmount ? (string) $sanctionAmount : '' }}">
                                                            <i class="bi bi-upload"></i>
                                                            {{ $hasSanctionFile || $completed ? 'Update Sanction' : 'Upload File' }}
                                                        </button>
                                                    @elseif($disbLocked || ! $canEdit)
                                                        <span class="cw-stage-dash">Locked</span>
                                                    @elseif(! $unlocked)
                                                        <span class="cw-stage-dash">—</span>
                                                    @else
                                                        <span class="cw-stage-dash">—</span>
                                                    @endif
                                                @else
                                                    @if($disbLocked || ! $canEdit)
                                                        <span class="cw-stage-dash">Locked</span>
                                                    @elseif($canAct)
                                                        <button type="button"
                                                                class="btn cw-stage-btn"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#cwStageQueryModal"
                                                                data-stage-note-action="{{ route('goal.bank-applications.process-stage-note', $ba) }}"
                                                                data-stage="{{ $stageKey }}"
                                                                data-stage-label="{{ $ba->stageLabel($stageKey) }}"
                                                                data-lender-name="{{ $ba->lender_name }}"
                                                                data-note="{{ $note }}">
                                                            <i class="bi bi-file-text"></i>
                                                            {{ filled($note) ? 'Edit Query' : 'Add Query' }}
                                                        </button>
                                                    @elseif(filled($note))
                                                        <button type="button"
                                                                class="btn cw-stage-btn"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#cwStageQueryModal"
                                                                data-stage-note-action="{{ route('goal.bank-applications.process-stage-note', $ba) }}"
                                                                data-stage="{{ $stageKey }}"
                                                                data-stage-label="{{ $ba->stageLabel($stageKey) }}"
                                                                data-lender-name="{{ $ba->lender_name }}"
                                                                data-note="{{ $note }}"
                                                                data-readonly="1">
                                                            <i class="bi bi-file-text"></i>
                                                            View Query
                                                        </button>
                                                    @else
                                                        <span class="cw-stage-dash">—</span>
                                                    @endif
                                                @endif

                                                @if($canComplete)
                                                    <form method="POST"
                                                          action="{{ route('goal.bank-applications.process-stage-complete', $ba) }}"
                                                          class="js-cw-ajax-save cw-stage-complete-form"
                                                          data-no-loader
                                                          data-ajax-reload="1">
                                                        @csrf
                                                        <input type="hidden" name="stage" value="{{ $stageKey }}">
                                                        <button type="submit" class="btn cw-stage-btn is-complete">
                                                            <i class="bi bi-check2-circle"></i>
                                                            Mark Complete
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>

@if($lenderApps->count() > 1)
@once
@push('scripts')
<script>
(function () {
    var sel = document.getElementById('cwLenderAppSwitch');
    if (!sel) return;
    sel.addEventListener('change', function () {
        document.querySelectorAll('.cw-stage-app').forEach(function (el) {
            el.hidden = el.id !== sel.value;
        });
    });
})();
</script>
@endpush
@endonce
@endif
