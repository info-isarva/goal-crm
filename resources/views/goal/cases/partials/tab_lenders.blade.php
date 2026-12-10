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
            <div><span class="k">Banker Contact</span><span class="v">{{ $brBank['banker_contact'] ?? '—' }}</span></div>
        </div>
        <div class="cw-reco-bank-kv">
            <span class="cw-reco-bank-kv-ico ico-mail"><i class="bi bi-envelope"></i></span>
            <div><span class="k">Banker Mail</span><span class="v">{{ $brBank['banker_mail'] ?? '—' }}</span></div>
        </div>
        <div class="cw-reco-bank-kv">
            <span class="cw-reco-bank-kv-ico ico-reco"><i class="bi bi-lightbulb"></i></span>
            <div><span class="k">Bank Recommended By</span><span class="v">{{ $brBank['by'] ?? $brBank['recommended_by'] ?? '—' }}</span></div>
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
                    <div class="sec-sub">Manage lender application, bank login ID, stage status, queries and remarks.</div>
                </div>
            </div>
            @if($lenderApps->isNotEmpty() && $activeLenderApp)
                @php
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
                    $processKeys = ['legal', 'technical', 'credit', 'sanction'];
                    $isActivePanel = $activeLenderApp && (int) $activeLenderApp->id === (int) $ba->id;
                    $hasLoginId = filled($ba->application_ref);
                    $disbLocked = $ba->disbursementReported();
                    $loginUpdated = $fmtStageTs($stages['login']['completed_at'] ?? null)
                        ?: ($ba->login_date ? $fmtStageTs($ba->login_date) : null);
                    $stageNoteAction = route('goal.bank-applications.process-stage-note', $ba);
                @endphp
                <div class="cw-stage-app" id="lender-app-{{ $ba->id }}" @if(! $isActivePanel) hidden @endif>
                    <div class="cw-login-bar">
                        <div class="cw-login-bar-left">
                            <span class="cw-login-bar-label">Bank Login ID</span>
                            <span class="cw-login-id {{ $hasLoginId ? '' : 'is-missing' }}">{{ $hasLoginId ? $ba->application_ref : 'Not added' }}</span>
                            @if($hasLoginId)
                                <span class="cw-login-added"><i class="bi bi-check2"></i> Added</span>
                            @endif
                            @if($canEdit && ! $disbLocked)
                                @if($hasLoginId)
                                    <button type="button"
                                            class="cw-login-edit"
                                            data-bs-toggle="modal"
                                            data-bs-target="#cwBankLoginIdModal"
                                            data-login-id-action="{{ route('goal.bank-applications.login-id', $ba) }}"
                                            data-login-id="{{ $ba->application_ref }}"
                                            data-lender-name="{{ $ba->lender_name }}"
                                            title="Edit Login ID">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                @else
                                    <button type="button"
                                            class="btn btn-sm d-inline-flex align-items-center gap-1"
                                            style="background:var(--theme-primary,#0f766e);color:#fff;border:0;border-radius:8px;padding:4px 12px;font-size:.76rem;font-weight:700;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#cwBankLoginIdModal"
                                            data-login-id-action="{{ route('goal.bank-applications.login-id', $ba) }}"
                                            data-login-id=""
                                            data-lender-name="{{ $ba->lender_name }}"
                                            title="Add Login ID">
                                        <i class="bi bi-plus-lg"></i> Add Login ID
                                    </button>
                                @endif
                            @endif
                        </div>
                        <div class="cw-login-bar-right">
                            <span class="cw-stage-updated">
                                @if($loginUpdated)
                                    <i class="bi bi-calendar3"></i> Updated On: {{ $loginUpdated }}
                                @else
                                    Updated On: —
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="table-responsive cw-stage-table-wrap">
                        <table class="table mb-0 align-middle cw-lender-table cw-stage-table cw-stage-table-modern">
                            <colgroup>
                                <col style="width:16%">
                                <col style="width:14%">
                                <col style="width:32%">
                                <col style="width:18%">
                                <col style="width:20%">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>Stage</th>
                                    <th>Status</th>
                                    <th>Query Status</th>
                                    <th>Updated On</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($processKeys as $stageKey)
                                    @php
                                        $stageRow = $stages[$stageKey];
                                        $unlocked = $ba->isStageUnlocked($stageKey);
                                        $completed = (bool) ($stageRow['completed'] ?? false);
                                        $note = trim((string) ($stageRow['note'] ?? ''));
                                        $hasQuery = $note !== '';
                                        $remarks = is_array($stageRow['remarks'] ?? null) ? $stageRow['remarks'] : [];
                                        $lastRemark = $remarks !== [] ? (string) ($remarks[array_key_last($remarks)]['text'] ?? '') : '';
                                        $filePath = trim((string) ($stageRow['file_path'] ?? ''));
                                        $fileName = trim((string) ($stageRow['file_name'] ?? ''));
                                        $isSanction = $stageKey === 'sanction';
                                        $sanctionAmount = $isSanction ? ($stageRow['sanction_amount'] ?? null) : null;
                                        $hasSanctionFile = $filePath !== '';
                                        $hasSanctionAmount = $isSanction && $sanctionAmount !== null && (float) $sanctionAmount > 0;
                                        $canAct = $canEdit && $unlocked && ! $completed && ! $disbLocked;
                                        $canManageStage = $canEdit && $unlocked && ! $disbLocked;
                                        $statusValue = $completed ? 'completed' : 'pending';
                                        $rowClass = $completed ? 'is-done' : ($unlocked ? 'is-active' : 'is-locked');
                                        $statusKey = $completed ? 'completed' : ($unlocked ? 'pending' : 'locked');
                                        $updatedRaw = $stageRow['completed_at']
                                            ?? ($isSanction ? ($stageRow['file_uploaded_at'] ?? null) : null)
                                            ?? ($stageRow['noted_at'] ?? null);
                                        if (! $updatedRaw && $remarks !== []) {
                                            $updatedRaw = $remarks[array_key_last($remarks)]['at'] ?? null;
                                        }
                                        $updatedDisp = $fmtStageTs($updatedRaw) ?: '—';
                                    @endphp
                                    <tr class="cw-stage-row {{ $rowClass }}">
                                        <td data-label="Stage">
                                            <div class="cw-stage-name">
                                                <span class="cw-stage-ico" aria-hidden="true"><i class="bi {{ $ba->stageIcon($stageKey) }}"></i></span>
                                                <span>{{ $ba->stageLabel($stageKey) }}</span>
                                            </div>
                                        </td>
                                        <td data-label="Status">
                                            @if(! $unlocked)
                                                <span class="cw-stage-status is-locked"><i class="bi bi-lock"></i> Locked</span>
                                            @elseif($statusKey === 'completed')
                                                <span class="cw-stage-status is-completed"><i class="bi bi-check2"></i> Completed</span>
                                            @else
                                                <span class="cw-stage-status is-progress"><i class="bi bi-clock"></i> Pending</span>
                                            @endif
                                        </td>
                                        <td data-label="Query Status">
                                            @if($isSanction)
                                                @php
                                                    $sanctionAmtDisp = $hasSanctionAmount
                                                        ? \App\Helpers\MoneyFormatter::formatIndian($sanctionAmount, 2)
                                                        : '';
                                                @endphp
                                                @if($hasSanctionFile || $hasSanctionAmount)
                                                    <div class="cw-stage-sanction-block">
                                                        <div class="cw-stage-upload-wrap">
                                                            @if($hasSanctionFile)
                                                                <button type="button"
                                                                        class="cw-stage-upload-chip has-file"
                                                                        data-tip="View sanction file"
                                                                        aria-label="View sanction file"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#cwSanctionPreviewModal"
                                                                        data-file-url="{{ route('goal.bank-applications.sanction-stage-file', $ba) }}"
                                                                        data-download-url="{{ route('goal.bank-applications.sanction-stage-file', ['application' => $ba, 'download' => 1]) }}"
                                                                        data-file-name="{{ $fileName !== '' ? $fileName : 'Sanction file' }}">
                                                                    <i class="bi bi-file-earmark-text"></i>
                                                                    <span class="cw-stage-remark-text">{{ \Illuminate\Support\Str::limit($fileName !== '' ? $fileName : 'Sanction file', 28) }}</span>
                                                                </button>
                                                            @endif
                                                            @if($canEdit && $unlocked && ! $disbLocked)
                                                                <button type="button"
                                                                        class="btn cw-stage-icon-btn"
                                                                        data-tip="Update sanction"
                                                                        aria-label="Update sanction"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#cwSanctionUploadModal"
                                                                        data-sanction-upload-action="{{ route('goal.bank-applications.sanction-stage-upload', $ba) }}"
                                                                        data-lender-name="{{ $ba->lender_name }}"
                                                                        data-note="{{ $note }}"
                                                                        data-file-name="{{ $fileName }}"
                                                                        data-has-file="{{ $hasSanctionFile ? '1' : '0' }}"
                                                                        data-sanction-amount="{{ $hasSanctionAmount ? (string) $sanctionAmount : '' }}">
                                                                    <i class="bi bi-pencil"></i>
                                                                </button>
                                                            @endif
                                                        </div>
                                                        @if($hasSanctionAmount)
                                                            <div class="cw-stage-sanction-meta">
                                                                <span class="cw-stage-sanction-label">Sanctioned Amount</span>
                                                                <span class="cw-stage-sanction-value">{{ $sanctionAmtDisp !== '' ? '₹ '.$sanctionAmtDisp : '—' }}</span>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @elseif($canEdit && $unlocked && ! $disbLocked)
                                                    <button type="button"
                                                            class="cw-stage-upload-chip is-empty"
                                                            data-tip="Upload sanction file (required)"
                                                            aria-label="Upload sanction file (required)"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#cwSanctionUploadModal"
                                                            data-sanction-upload-action="{{ route('goal.bank-applications.sanction-stage-upload', $ba) }}"
                                                            data-lender-name="{{ $ba->lender_name }}"
                                                            data-note="{{ $note }}"
                                                            data-file-name=""
                                                            data-has-file="0"
                                                            data-sanction-amount="">
                                                        <i class="bi bi-upload"></i>
                                                        <span class="cw-stage-remark-ph">Upload file</span>
                                                    </button>
                                                @else
                                                    <span class="cw-stage-dash">—</span>
                                                @endif
                                            @elseif($unlocked)
                                                @php
                                                    $queryList = array_values($remarks);
                                                    if ($queryList === [] && $note !== '') {
                                                        $queryList[] = [
                                                            'text' => $note,
                                                            'at' => $stageRow['noted_at'] ?? null,
                                                        ];
                                                    }
                                                    $queryCount = count($queryList);
                                                    $notesTip = $queryCount === 1 ? 'View 1 query' : 'View '.$queryCount.' queries';
                                                @endphp
                                                <div class="cw-stage-query-wrap">
                                                    @if($canManageStage)
                                                        <button type="button"
                                                                class="cw-stage-remark-chip is-empty"
                                                                data-tip="Add query"
                                                                aria-label="Add query"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#cwStageAddNoteModal"
                                                                data-stage-note-action="{{ $stageNoteAction }}"
                                                                data-stage="{{ $stageKey }}"
                                                                data-stage-label="{{ $ba->stageLabel($stageKey) }}"
                                                                data-lender-name="{{ $ba->lender_name }}">
                                                            <i class="bi bi-plus-lg"></i>
                                                            <span class="cw-stage-remark-ph">Add query</span>
                                                        </button>
                                                    @else
                                                        <span class="cw-stage-remark-chip is-empty is-readonly">
                                                            <i class="bi bi-check2"></i>
                                                            <span class="cw-stage-remark-ph">{{ $queryCount > 0 ? 'Query added' : 'No query' }}</span>
                                                        </span>
                                                    @endif
                                                    <button type="button"
                                                            class="btn cw-stage-icon-btn"
                                                            data-tip="{{ $notesTip }}"
                                                            aria-label="{{ $notesTip }}"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#cwStageViewNotesModal"
                                                            data-stage-label="{{ $ba->stageLabel($stageKey) }}"
                                                            data-lender-name="{{ $ba->lender_name }}"
                                                            data-notes-title="Queries"
                                                            data-notes='@json($queryList)'>
                                                        <i class="bi bi-chat-left-text"></i>
                                                        <span>{{ $queryCount }}</span>
                                                    </button>
                                                </div>
                                            @else
                                                <span class="cw-stage-dash">—</span>
                                            @endif
                                        </td>
                                        <td data-label="Updated On">
                                            <span class="cw-stage-updated">
                                                @if($updatedDisp !== '—')
                                                    <i class="bi bi-calendar3"></i>
                                                @endif
                                                {{ $updatedDisp }}
                                            </span>
                                        </td>
                                        <td data-label="Action">
                                            <div class="cw-stage-actions">
                                                @if($canManageStage)
                                                    @php
                                                        $canCompleteSanction = ! $isSanction || ($hasSanctionFile && $hasSanctionAmount);
                                                    @endphp
                                                    <div class="dropdown">
                                                        <button type="button"
                                                                class="btn cw-stage-icon-btn is-update"
                                                                data-bs-toggle="dropdown"
                                                                aria-expanded="false"
                                                                data-tip="Update status"
                                                                aria-label="Update status">
                                                            <i class="bi bi-arrow-repeat"></i>
                                                            <span>Update Status</span>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end cw-stage-status-menu">
                                                            <li>
                                                                <form method="POST" action="{{ $stageNoteAction }}" class="js-cw-ajax-save" data-no-loader data-ajax-reload="1">
                                                                    @csrf
                                                                    @method('PATCH')
                                                                    <input type="hidden" name="stage" value="{{ $stageKey }}">
                                                                    <input type="hidden" name="status" value="pending">
                                                                    <button type="submit" class="dropdown-item {{ $statusValue === 'pending' ? 'active' : '' }}">
                                                                        <i class="bi bi-clock"></i> Pending
                                                                    </button>
                                                                </form>
                                                            </li>
                                                            <li>
                                                                @if($canCompleteSanction)
                                                                    <form method="POST" action="{{ $stageNoteAction }}" class="js-cw-ajax-save" data-no-loader data-ajax-reload="1">
                                                                        @csrf
                                                                        @method('PATCH')
                                                                        <input type="hidden" name="stage" value="{{ $stageKey }}">
                                                                        <input type="hidden" name="status" value="completed">
                                                                        <button type="submit" class="dropdown-item {{ $statusValue === 'completed' ? 'active' : '' }}">
                                                                            <i class="bi bi-check2"></i> Completed
                                                                        </button>
                                                                    </form>
                                                                @else
                                                                    <button type="button"
                                                                            class="dropdown-item disabled"
                                                                            disabled
                                                                            data-tip="Upload sanction file and amount first">
                                                                        <i class="bi bi-check2"></i> Completed
                                                                    </button>
                                                                @endif
                                                            </li>
                                                        </ul>
                                                    </div>
                                                @elseif(! $unlocked)
                                                    <span class="cw-stage-dash">—</span>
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

@once
@push('scripts')
<script>
(function () {
    var sel = document.getElementById('cwLenderAppSwitch');
    if (sel) {
        sel.addEventListener('change', function () {
            document.querySelectorAll('.cw-stage-app').forEach(function (el) {
                el.hidden = el.id !== sel.value;
            });
        });
    }

    // Lightweight tooltips (Bootstrap Tooltip is not bundled)
    var tipEl = null;
    var showTimer = null;
    function ensureTip() {
        if (tipEl) return tipEl;
        tipEl = document.createElement('div');
        tipEl.className = 'cw-action-tip';
        tipEl.setAttribute('role', 'tooltip');
        document.body.appendChild(tipEl);
        return tipEl;
    }
    function hideTip() {
        if (showTimer) {
            clearTimeout(showTimer);
            showTimer = null;
        }
        if (tipEl) tipEl.classList.remove('is-on');
    }
    function showTip(anchor) {
        var text = (anchor.getAttribute('data-tip') || anchor.getAttribute('aria-label') || '').trim();
        if (!text) return;
        var tip = ensureTip();
        tip.textContent = text;
        tip.classList.remove('is-on');
        tip.style.visibility = 'hidden';
        tip.style.display = 'block';
        var rect = anchor.getBoundingClientRect();
        var tipW = tip.offsetWidth || 0;
        var tipH = tip.offsetHeight || 0;
        var left = Math.round(rect.left + rect.width / 2 - tipW / 2);
        left = Math.max(8, Math.min(left, window.innerWidth - tipW - 8));
        tip.style.left = left + 'px';
        tip.style.top = Math.round(rect.top - tipH - 10) + 'px';
        tip.style.visibility = '';
        showTimer = setTimeout(function () {
            tip.classList.add('is-on');
        }, 40);
    }
    document.addEventListener('mouseover', function (e) {
        var anchor = e.target.closest('.cw-page [data-tip]');
        if (!anchor) return;
        showTip(anchor);
    });
    document.addEventListener('mouseout', function (e) {
        var anchor = e.target.closest('.cw-page [data-tip]');
        if (!anchor) return;
        var to = e.relatedTarget;
        if (to && anchor.contains(to)) return;
        hideTip();
    });
    document.addEventListener('focusin', function (e) {
        var anchor = e.target.closest('.cw-page [data-tip]');
        if (anchor) showTip(anchor);
    });
    document.addEventListener('focusout', function (e) {
        var anchor = e.target.closest('.cw-page [data-tip]');
        if (anchor) hideTip();
    });
    document.addEventListener('scroll', hideTip, true);
    window.addEventListener('resize', hideTip);
})();
</script>
@endpush
@endonce
