{{-- Shared Create Lead modal (Lead Register + VRM Calling) --}}
@php
    $canCreateLead = !empty($canCreateLead);
    $createDispositions = $createDispositions ?? ($dispositions ?? collect());
    $createProducts = $createProducts ?? ($products ?? collect());
    $createBranches = $createBranches ?? ($branches ?? collect());
    $branchChangeLocked = !empty($branchChangeLocked) || !empty($branchLocked);
    $defaultBranchId = old('goal_org_unit_id', $defaultBranchId ?? auth()->user()->goal_org_unit_id);
    $defaultDisposition = old('disposition')
        ?: ($defaultDisposition ?? null)
        ?: optional($createDispositions->firstWhere('name', 'Interested'))->name
        ?: optional($createDispositions->first())->name;
    $defaultSource = old('source', $defaultSource ?? 'VRM');
    $openCreateLeadModal = !empty($openCreateLeadModal);
    $createLeadReturnTo = $createLeadReturnTo ?? '';
@endphp

@if($canCreateLead)
<style>
.ll-create-modal .modal-content {
    border: none; border-radius: 16px; overflow: hidden;
    box-shadow: 0 24px 48px rgba(15, 23, 42, 0.18);
}
.ll-create-modal form#createLeadForm {
    min-height: 0; display: flex; flex-direction: column; flex: 1 1 auto; overflow: hidden;
}
.ll-create-modal .modal-header {
    border-bottom: 1px solid #e8edf5; padding: 18px 24px 16px; align-items: flex-start;
    flex-shrink: 0; background: #fff;
}
.ll-create-modal .modal-title-wrap { display: flex; align-items: flex-start; gap: 12px; }
.ll-create-modal .modal-icon {
    width: 44px; height: 44px; border-radius: 12px; background: var(--theme-100); color: var(--theme-primary);
    display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;
}
.ll-create-modal .modal-title { font-size: 1.2rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25; }
.ll-create-modal .modal-sub { font-size: 0.86rem; color: #64748b; margin-top: 3px; line-height: 1.35; }
.ll-create-modal .modal-close { margin-top: 2px; }
.ll-create-modal .modal-body {
    padding: 18px 24px 12px; overflow-y: auto; flex: 1 1 auto; min-height: 0;
    scrollbar-width: none; -ms-overflow-style: none;
}
.ll-create-modal .modal-body::-webkit-scrollbar { width: 0; height: 0; display: none; }
.ll-create-modal .modal-footer {
    border-top: 1px solid #e8edf5; padding: 14px 24px;
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    flex-shrink: 0; background: #fff;
}
.ll-create-modal .form-section { margin-bottom: 20px; }
.ll-create-modal .form-section:last-child { margin-bottom: 8px; }
.ll-create-modal .section-bar {
    display: flex; align-items: center; gap: 8px;
    background: var(--theme-50); color: var(--theme-primary-hover); border-radius: 8px;
    padding: 10px 14px; margin: 0 0 12px; font-weight: 700; font-size: 0.9rem;
}
.ll-create-modal .section-bar i { font-size: 0.95rem; }
.ll-create-modal .field-grid {
    display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    column-gap: 18px; row-gap: 12px; align-items: start;
}
.ll-create-modal .field { min-width: 0; width: 100%; display: flex; flex-direction: column; }
.ll-create-modal .field.field-span-2 { grid-column: 1 / -1; }
.ll-create-modal .form-label {
    display: block; height: 16px; font-size: 0.8rem; font-weight: 600; color: #334155;
    margin: 0 0 6px; line-height: 16px; white-space: nowrap;
}
.ll-create-modal .form-label .req { color: #ef4444; margin-left: 2px; }
.ll-create-modal .input-icon { position: relative; width: 100%; }
.ll-create-modal .input-icon > i,
.ll-create-modal .input-icon > .rupee {
    position: absolute; left: 10px; top: 50%; transform: translateY(-50%);
    color: #94a3b8; font-size: 0.85rem; z-index: 2; pointer-events: none;
    line-height: 1; width: 14px; text-align: center;
}
.ll-create-modal .input-icon .rupee { font-weight: 700; font-style: normal; font-size: 0.88rem; }
.ll-create-modal .input-icon.textarea-icon > i { top: 10px; transform: none; }
.ll-create-modal .form-control,
.ll-create-modal .form-select {
    width: 100%; border-radius: 8px; border: 1px solid #d1d5db;
    color: #0f172a; background-color: #fff; box-shadow: none; min-height: 38px;
}
.ll-create-modal .input-icon .form-control,
.ll-create-modal .input-icon .form-select { padding-left: 30px; }
.ll-create-modal textarea.form-control { min-height: 72px; resize: vertical; line-height: 1.4; }
.ll-create-modal .input-icon textarea.form-control { padding-left: 30px; }
.ll-create-modal .form-control::placeholder { color: #94a3b8; }
.ll-create-modal .form-control:focus,
.ll-create-modal .form-select:focus {
    border-color: var(--theme-300); box-shadow: 0 0 0 3px var(--theme-primary-ring);
}
.ll-create-modal .field .form-text { margin-top: 4px; margin-bottom: 0; line-height: 1.3; font-size: .72rem; }
.ll-create-modal .field-error {
    display: none; margin-top: 4px; font-size: 0.75rem; font-weight: 500; color: #dc2626; line-height: 1.3;
}
.ll-create-modal .field-error.show { display: block; }
.ll-create-modal .form-control.is-invalid,
.ll-create-modal .form-select.is-invalid { border-color: #fca5a5 !important; }
.ll-create-modal .consent-row {
    margin-top: 4px; padding: 0;
    display: flex; align-items: center; gap: 8px; min-height: 38px;
}
.ll-create-modal .consent-row .form-check {
    margin: 0; padding: 0; display: inline-flex; align-items: center; gap: 8px; min-height: 0 !important;
}
.ll-create-modal .form-check-input {
    width: 16px; height: 16px; margin: 0; flex-shrink: 0; border-color: #cbd5e1;
}
.ll-create-modal .form-check-input:checked { background-color: var(--theme-primary); border-color: var(--theme-primary); }
.ll-create-modal .form-check-label { font-size: 0.875rem; color: #334155; margin: 0; line-height: 1.3; }
.ll-create-modal .footer-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
.ll-create-modal .btn-clear,
.ll-create-modal .btn-cancel,
.ll-create-modal .btn-save-new,
.ll-create-modal .btn-save-lead {
    border-radius: 8px; height: 40px; padding: 0 14px;
    font-weight: 600; font-size: 0.875rem;
    display: inline-flex; align-items: center; gap: 6px;
}
.ll-create-modal .btn-clear,
.ll-create-modal .btn-cancel,
.ll-create-modal .btn-save-new {
    border: 1px solid var(--theme-300); background: #fff; color: var(--theme-primary);
}
.ll-create-modal .btn-clear:hover,
.ll-create-modal .btn-cancel:hover,
.ll-create-modal .btn-save-new:hover { background: var(--theme-50); color: var(--theme-primary-hover); }
.ll-create-modal .btn-save-lead {
    background: var(--theme-primary); color: #fff; border: 1px solid var(--theme-primary); font-weight: 700;
}
.ll-create-modal .btn-save-lead:hover { background: var(--theme-primary-hover); color: #fff; border-color: var(--theme-primary-hover); }
.ll-create-modal .dup-hint { margin-top: 6px; font-size: 0.75rem; color: #b45309; font-weight: 600; }
@media (max-width: 767.98px) {
    .ll-create-modal .field-grid { grid-template-columns: 1fr; }
    .ll-create-modal .modal-footer {
        display: grid !important; grid-template-columns: 1fr 1fr; gap: 10px;
        padding: 12px 14px calc(12px + env(safe-area-inset-bottom, 0px));
    }
    .ll-create-modal .modal-footer .footer-actions { display: contents; }
    .ll-create-modal .modal-footer .btn-clear,
    .ll-create-modal .modal-footer .btn-cancel,
    .ll-create-modal .modal-footer .btn-save-new,
    .ll-create-modal .modal-footer .btn-save-lead {
        width: 100%; min-height: 48px; height: 48px; justify-content: center;
    }
}
</style>

<div class="modal fade ll-create-modal" id="createLeadModal" tabindex="-1" aria-labelledby="createLeadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="{{ route('goal.leads.store') }}" id="createLeadForm" novalidate>
                @csrf
                @if($createLeadReturnTo !== '')
                    <input type="hidden" name="return_to" value="{{ $createLeadReturnTo }}">
                @endif
                <input type="hidden" name="source" id="create_source" value="{{ $defaultSource }}">
                <input type="hidden" name="lead_type" id="create_lead_type" value="{{ old('lead_type', 'immediate') }}">

                <div class="modal-header">
                    <div class="modal-title-wrap">
                        <span class="modal-icon"><i class="bi bi-person-plus"></i></span>
                        <div>
                            <h5 class="modal-title" id="createLeadModalLabel">Create Lead</h5>
                            <div class="modal-sub">Capture customer details and follow-up.</div>
                        </div>
                    </div>
                    <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
                </div>

                <div class="modal-body">
                    <div class="form-section">
                        <div class="section-bar"><i class="bi bi-person"></i> Customer Details</div>
                        <div class="field-grid">
                            <div class="field {{ $errors->has('customer_name') ? 'is-invalid' : '' }}">
                                <label class="form-label" for="create_customer_name">Customer <span class="req">*</span></label>
                                <div class="input-icon">
                                    <i class="bi bi-person"></i>
                                    <input type="text" name="customer_name" id="create_customer_name"
                                           class="form-control {{ $errors->has('customer_name') ? 'is-invalid' : '' }}"
                                           value="{{ old('customer_name') }}" required maxlength="150"
                                           placeholder="Full name" autocomplete="off">
                                </div>
                                <div class="field-error {{ $errors->has('customer_name') ? 'show' : '' }}">{{ $errors->first('customer_name') }}</div>
                            </div>
                            <div class="field {{ $errors->has('mobile') ? 'is-invalid' : '' }}">
                                <label class="form-label" for="create_mobile">Mobile <span class="req">*</span></label>
                                <div class="input-icon">
                                    <i class="bi bi-telephone"></i>
                                    <input type="text" name="mobile" id="create_mobile"
                                           class="form-control {{ $errors->has('mobile') ? 'is-invalid' : '' }}"
                                           value="{{ old('mobile') }}" maxlength="10" inputmode="numeric"
                                           pattern="[0-9]{10}" placeholder="10-digit mobile" autocomplete="off" required>
                                </div>
                                <div id="create_party_matches" class="dup-hint" style="display:none;"></div>
                                <div class="field-error {{ $errors->has('mobile') ? 'show' : '' }}">{{ $errors->first('mobile') }}</div>
                            </div>
                            <div class="field {{ $errors->has('email') ? 'is-invalid' : '' }}">
                                <label class="form-label" for="create_email">Email</label>
                                <div class="input-icon">
                                    <i class="bi bi-envelope"></i>
                                    <input type="email" name="email" id="create_email"
                                           class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}"
                                           value="{{ old('email') }}" maxlength="150"
                                           placeholder="Optional email address" autocomplete="off">
                                </div>
                                <div class="field-error {{ $errors->has('email') ? 'show' : '' }}">{{ $errors->first('email') }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="section-bar"><i class="bi bi-sliders"></i> Lead Details</div>
                        <div class="field-grid">
                            <div class="field {{ $errors->has('disposition') ? 'is-invalid' : '' }}">
                                <label class="form-label" for="create_disposition">Disposition <span class="req">*</span></label>
                                <div class="input-icon">
                                    <i class="bi bi-tag"></i>
                                    <select name="disposition" id="create_disposition" class="form-select js-select2"
                                            data-placeholder="Select disposition" data-search="false" required>
                                        <option value="">Select disposition</option>
                                        @foreach($createDispositions as $d)
                                            <option value="{{ $d->name }}"
                                                    data-maps-to-lead-type="{{ $d->maps_to_lead_type ?: ($d->name === 'Callback' ? 'future' : 'immediate') }}"
                                                    @selected($defaultDisposition === $d->name)>{{ $d->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field-error {{ $errors->has('disposition') ? 'show' : '' }}">{{ $errors->first('disposition') }}</div>
                            </div>
                            <div class="field">
                                <label class="form-label" for="create_product">Product</label>
                                <div class="input-icon">
                                    <i class="bi bi-mortarboard"></i>
                                    <select name="product" id="create_product" class="form-select js-select2"
                                            data-placeholder="Select product" data-allow-clear="true">
                                        <option value=""></option>
                                        @foreach($createProducts as $p)
                                            <option value="{{ $p->product_name }}" @selected(old('product')===$p->product_name)>{{ $p->product_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="field">
                                <label class="form-label" for="create_loan_amount">Loan Amount</label>
                                <div class="input-icon">
                                    <span class="rupee">₹</span>
                                    <input name="loan_amount" id="create_loan_amount" type="text" inputmode="decimal"
                                           data-decimals="2" class="form-control js-decimal"
                                           value="{{ old('loan_amount') }}" placeholder="e.g. 5,00,000.00">
                                </div>
                            </div>
                            <div class="field">
                                <label class="form-label" for="create_goal_org_unit_id">Branch</label>
                                @if($branchChangeLocked)
                                    <input type="hidden" name="goal_org_unit_id" value="{{ $defaultBranchId }}">
                                    <div class="input-icon">
                                        <i class="bi bi-building"></i>
                                        <input type="text" id="create_goal_org_unit_id" class="form-control"
                                               value="{{ optional($createBranches->firstWhere('id', (int) $defaultBranchId))->name ?? optional(auth()->user()->orgUnit)->name ?? 'Your branch' }}"
                                               readonly disabled>
                                    </div>
                                @else
                                    <div class="input-icon">
                                        <i class="bi bi-building"></i>
                                        <select name="goal_org_unit_id" id="create_goal_org_unit_id"
                                                class="form-select js-select2" data-placeholder="Select branch" data-allow-clear="true">
                                            <option value="">Select branch</option>
                                            @foreach($createBranches as $b)
                                                <option value="{{ $b->id }}" @selected(old('goal_org_unit_id', auth()->user()->goal_org_unit_id)==$b->id)>{{ $b->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </div>
                            <div class="field {{ $errors->has('follow_up_at') ? 'is-invalid' : '' }}">
                                <label class="form-label" for="create_follow_up_at">
                                    Follow-up date &amp; time <span class="req" id="create_follow_req" style="display:none;">*</span>
                                </label>
                                <div class="input-icon">
                                    <i class="bi bi-calendar3"></i>
                                    <input type="text" name="follow_up_at" id="create_follow_up_at"
                                           class="form-control js-datetimepicker {{ $errors->has('follow_up_at') ? 'is-invalid' : '' }}"
                                           data-min-date="today"
                                           value="{{ old('follow_up_at', now()->format('Y-m-d H:i')) }}"
                                           placeholder="dd-mm-yyyy --:--" autocomplete="off">
                                </div>
                                <div class="form-text text-muted">Defaults to now. Required when disposition maps to Future / Callback.</div>
                                <div class="field-error {{ $errors->has('follow_up_at') ? 'show' : '' }}">{{ $errors->first('follow_up_at') }}</div>
                            </div>
                            <div class="field field-span-2">
                                <label class="form-label" for="create_notes">Notes</label>
                                <div class="input-icon textarea-icon">
                                    <i class="bi bi-file-text"></i>
                                    <textarea name="notes" id="create_notes" class="form-control" rows="3"
                                              placeholder="Add notes or remarks...">{{ old('notes') }}</textarea>
                                </div>
                            </div>
                            <div class="field field-span-2">
                                <div class="consent-row">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="1" name="consent_recorded"
                                               id="consent_recorded" @checked(old('consent_recorded'))>
                                        <label class="form-check-label" for="consent_recorded">Consent recorded</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-clear" id="btnClearCreateLead">
                        <i class="bi bi-eraser"></i> Clear
                    </button>
                    <div class="footer-actions">
                        <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_and_new" value="1" class="btn btn-save-new">
                            <i class="bi bi-plus-lg"></i> Save &amp; New
                        </button>
                        <button type="submit" class="btn btn-save-lead">
                            <i class="bi bi-check-lg"></i> Save Lead
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const dispositionEl = document.getElementById('create_disposition');
    const leadTypeEl = document.getElementById('create_lead_type');
    const followUpEl = document.getElementById('create_follow_up_at');
    const followReq = document.getElementById('create_follow_req');
    const preferredDisp = @json($defaultDisposition);
    const keepBranch = @json((string) ($defaultBranchId ?? ''));

    function syncCreateDisposition() {
        if (!dispositionEl || !leadTypeEl) return;
        const opt = dispositionEl.options[dispositionEl.selectedIndex];
        const mapsTo = (opt && opt.getAttribute('data-maps-to-lead-type')) || 'immediate';
        const leadType = mapsTo === 'future' ? 'future' : 'immediate';
        leadTypeEl.value = leadType;
        if (followUpEl) followUpEl.required = leadType === 'future';
        if (followReq) followReq.style.display = leadType === 'future' ? '' : 'none';
    }

    function stampCreateFollowUpNow() {
        if (!followUpEl) return;
        const d = new Date();
        const pad = function (n) { return String(n).padStart(2, '0'); };
        const nowStr = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate())
            + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
        if (followUpEl._flatpickr) followUpEl._flatpickr.setDate(nowStr, true);
        else followUpEl.value = nowStr;
    }

    function resetCreateLeadForm() {
        const form = document.getElementById('createLeadForm');
        if (!form) return;
        ['create_customer_name', 'create_mobile', 'create_email', 'create_loan_amount', 'create_notes', 'create_follow_up_at']
            .forEach(function (id) {
                const el = document.getElementById(id);
                if (!el) return;
                el.value = '';
                if (el._flatpickr) el._flatpickr.clear();
            });
        const consent = document.getElementById('consent_recorded');
        if (consent) consent.checked = false;
        const matchBox = document.getElementById('create_party_matches');
        if (matchBox) { matchBox.style.display = 'none'; matchBox.innerHTML = ''; }
        if (dispositionEl) {
            dispositionEl.value = preferredDisp || '';
            if (window.jQuery) window.jQuery(dispositionEl).val(preferredDisp || null).trigger('change');
        }
        const productEl = document.getElementById('create_product');
        if (productEl && productEl.tagName === 'SELECT') {
            productEl.value = '';
            if (window.jQuery) window.jQuery(productEl).val(null).trigger('change');
        }
        const branchEl = document.getElementById('create_goal_org_unit_id');
        if (branchEl && branchEl.tagName === 'SELECT' && !branchEl.disabled) {
            branchEl.value = keepBranch;
            if (window.jQuery) window.jQuery(branchEl).val(keepBranch || null).trigger('change');
        }
        stampCreateFollowUpNow();
        syncCreateDisposition();
    }

    dispositionEl?.addEventListener('change', syncCreateDisposition);
    if (window.jQuery) {
        window.jQuery(document).on('change select2:select select2:clear', '#create_disposition', syncCreateDisposition);
    }
    syncCreateDisposition();
    document.getElementById('btnClearCreateLead')?.addEventListener('click', resetCreateLeadForm);

    const createLeadModalEl = document.getElementById('createLeadModal');
    createLeadModalEl?.addEventListener('shown.bs.modal', function () {
        syncCreateDisposition();
        if (!@json($errors->has('follow_up_at'))) {
            stampCreateFollowUpNow();
        }
    });

    const mobileEl = document.getElementById('create_mobile');
    const matchBox = document.getElementById('create_party_matches');
    let matchTimer = null;
    function renderMatches(data) {
        if (!matchBox) return;
        const leads = (data && data.leads) || [];
        const cases = (data && data.cases) || [];
        if (!leads.length && !cases.length) {
            matchBox.style.display = 'none';
            matchBox.innerHTML = '';
            return;
        }
        const bits = [];
        leads.slice(0, 3).forEach(function (l) {
            bits.push('<a href="' + l.url + '" target="_blank" rel="noopener">' + (l.ref_no || 'Lead') + '</a> · ' + (l.status || ''));
        });
        cases.slice(0, 3).forEach(function (c) {
            bits.push('<a href="' + c.url + '" target="_blank" rel="noopener">' + (c.case_no || 'Case') + '</a> · ' + (c.status || ''));
        });
        matchBox.innerHTML = 'Possible duplicates: ' + bits.join(' · ');
        matchBox.style.display = '';
    }
    function fetchMatches() {
        if (!mobileEl || !matchBox) return;
        const mobile = (mobileEl.value || '').trim();
        if (mobile.replace(/\D+/g, '').length < 8) {
            matchBox.style.display = 'none';
            matchBox.innerHTML = '';
            return;
        }
        const url = @json(route('goal.leads.party-matches')) + '?mobile=' + encodeURIComponent(mobile);
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) { if (data) renderMatches(data); })
            .catch(function () {});
    }
    mobileEl?.addEventListener('input', function () {
        clearTimeout(matchTimer);
        matchTimer = setTimeout(fetchMatches, 400);
    });
    mobileEl?.addEventListener('blur', fetchMatches);

    @if($openCreateLeadModal)
    if (createLeadModalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(createLeadModalEl).show();
    }
    @endif
})();
</script>
@endif
