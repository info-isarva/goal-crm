@php
    $visitTasks = $case->tasks
        ->whereIn('task_type', ['visit', 'followup'])
        ->sortByDesc(fn ($t) => $t->due_at?->timestamp ?? 0)
        ->values();
    $openCount = $visitTasks->filter(fn ($t) => ! $t->isCompleted())->count();
    $overdueCount = $visitTasks->filter(fn ($t) => $t->isOverdue())->count();
    $doneCount = $visitTasks->filter(fn ($t) => $t->isCompleted())->count();
    $visitAssignees = $reassignUsers ?? collect();
    $statusPill = fn ($s) => match ($s) {
        'Completed' => 'ok',
        'Overdue' => 'bad',
        'Upcoming' => 'process',
        'Cancelled' => 'draft',
        default => 'login',
    };
    $typeIcon = fn ($type) => $type === 'followup' ? 'bi-telephone' : 'bi-geo-alt';
    $caseBranchName = $case->orgUnit?->name ?: '';
    $caseLabel = trim(($case->case_no ?: '—').' — '.($case->customer_name ?: '').' ('.($case->status ?: '').')');
    $returnToVisits = route('goal.cases.show', $case).'?tab=followups&section=visits';
@endphp

<style>
.cw-page .cw-visit-type{
    display:inline-flex;align-items:center;gap:6px;font-weight:600;color:#0f172a;font-size:.84rem;
}
.cw-page .cw-visit-type i{
    width:26px;height:26px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;
    font-size:.82rem;flex-shrink:0;
}
.cw-page .cw-visit-type.is-visit i{background:#ecfdf5;color:#059669}
.cw-page .cw-visit-type.is-followup i{background:#eff6ff;color:#2563eb}
.cw-page .cw-visit-when{
    display:inline-flex;align-items:center;gap:6px;color:#334155;white-space:nowrap;
}
.cw-page .cw-visit-when i{color:#94a3b8;font-size:.8rem}
.cw-page .cw-visit-notes{color:#475569;line-height:1.35;max-width:280px}
.cw-page .cw-visit-notes .outcome{font-weight:600;color:#0f172a;margin-bottom:2px}
.cw-page .cw-visit-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:6px}
.cw-page .cw-visit-act{
    width:30px;height:30px;padding:0;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;
    border:1px solid #CBD5E1;background:#fff;color:#334155;text-decoration:none;
}
.cw-page .cw-visit-act:hover{border-color:var(--theme-300);color:#1E3A8A;background:var(--theme-100)}
.cw-page .cw-visit-act.is-ok{border-color:#a7f3d0;background:#ecfdf5;color:#047857}
.cw-page .cw-visit-act.is-ok:hover{background:#d1fae5;color:#065f46}
.cw-page .cw-visit-kpis{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 12px}
.cw-page .cw-visit-kpis .kpi{
    min-width:110px;padding:.55rem .85rem;border:1px solid #E2E8F0;border-radius:12px;background:#fff;
}
.cw-page .cw-visit-kpis .kpi .n{font-size:1.05rem;font-weight:700;color:#0f172a;line-height:1.2}
.cw-page .cw-visit-kpis .kpi .l{font-size:.72rem;font-weight:600;color:#64748b;margin-top:2px}

/* Above mobile-topbar (z-index 11000) so title + close stay visible */
.cw-visit-backdrop{
    position:fixed;inset:0;z-index:12040;background:rgba(15,23,42,.48);
    opacity:0;visibility:hidden;transition:opacity .2s ease,visibility .2s ease;
}
.cw-visit-backdrop.is-open{opacity:1;visibility:visible}
.cw-visit-drawer{
    --cw-vd-pad-x:20px;
    position:fixed;top:0;right:0;bottom:0;z-index:12050;
    width:min(440px,100vw);max-width:100%;
    background:#fff;box-shadow:-12px 0 40px rgba(15,23,42,.18);
    display:flex;flex-direction:column;
    transform:translateX(104%);transition:transform .22s ease;
    padding-top:env(safe-area-inset-top,0px);
    padding-bottom:env(safe-area-inset-bottom,0px);
}
.cw-visit-drawer.is-open{transform:translateX(0)}
.cw-visit-drawer .cw-vd-head{
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
    padding:16px var(--cw-vd-pad-x) 12px;border-bottom:1px solid #e8edf5;background:#fff;flex-shrink:0;
}
.cw-visit-drawer .cw-vd-title-wrap{display:flex;align-items:flex-start;gap:12px;min-width:0;flex:1}
.cw-visit-drawer .cw-vd-icon{
    width:40px;height:40px;border-radius:12px;background:var(--theme-100);color:var(--theme-primary);
    display:inline-flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;
}
.cw-visit-drawer .cw-vd-title{margin:0;font-size:1.05rem;font-weight:800;color:#0f172a;line-height:1.25}
.cw-visit-drawer .cw-vd-sub{margin-top:2px;font-size:.8rem;color:#64748b;line-height:1.35}
.cw-visit-drawer .cw-vd-close{
    width:36px;height:36px;border:0;border-radius:10px;background:#f1f5f9;color:#475569;
    display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;
}
.cw-visit-drawer .cw-vd-close:hover{background:#e2e8f0;color:#0f172a}
.cw-visit-drawer .cw-vd-body{
    flex:1 1 auto;overflow:auto;padding:14px var(--cw-vd-pad-x) 12px;-webkit-overflow-scrolling:touch;
    overscroll-behavior:contain;
}
.cw-visit-drawer .cw-vd-foot{
    display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;
    padding:12px var(--cw-vd-pad-x) calc(12px + env(safe-area-inset-bottom,0px));
    border-top:1px solid #e8edf5;background:#fff;
}
.cw-visit-drawer .form-label{font-size:.82rem;font-weight:700;color:#334155;margin-bottom:6px}
.cw-visit-drawer .form-control,.cw-visit-drawer .form-select{
    border-radius:10px;border:1px solid #d1d5db;min-height:42px;width:100%;
}
.cw-visit-drawer .form-control.is-invalid,
.cw-visit-drawer .form-select.is-invalid{
    border-color:#dc2626;box-shadow:0 0 0 3px rgba(220,38,38,.12);
}
.cw-visit-drawer .cw-vd-field-error{
    display:none;margin-top:5px;font-size:.75rem;font-weight:600;color:#dc2626;line-height:1.3;
}
.cw-visit-drawer .cw-vd-field-error.is-visible{display:block}
.cw-visit-drawer .form-text{font-size:.75rem;color:#94a3b8}
.cw-visit-drawer .mb-3.has-error .form-text{display:none}
.cw-visit-drawer .cw-vd-case-box{
    padding:12px 14px;border-radius:12px;border:1px solid #e2e8f0;background:#f8fafc;margin-bottom:14px;
}
.cw-visit-drawer .cw-vd-case-box .label{
    font-size:.72rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.04em;
}
.cw-visit-drawer .cw-vd-case-box .value{font-size:.9rem;font-weight:700;color:#0f172a;margin-top:4px;line-height:1.35;word-break:break-word}
.cw-visit-drawer .cw-vd-case-box .meta{font-size:.78rem;color:#64748b;margin-top:2px}
.cw-visit-drawer .btn-save{
    background:var(--theme-primary);color:#fff;border:none;border-radius:10px;
    height:42px;padding:0 16px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:6px;
}
.cw-visit-drawer .btn-save:hover{background:var(--theme-primary-hover);color:#fff}
.cw-visit-drawer .btn-cancel{
    border:1px solid var(--theme-300);background:#fff;color:var(--theme-primary);border-radius:10px;
    height:42px;padding:0 14px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;
}
body.cw-visit-drawer-open{overflow:hidden !important;touch-action:none}
body.cw-visit-drawer-open .mobile-topbar,
body.cw-visit-drawer-open .top-slim-header,
body.cw-visit-drawer-open .top-slim-footer,
body.cw-visit-drawer-open .sidebar,
body.cw-visit-drawer-open .sidebar-shell{
    z-index:1 !important;
}

@media (max-width:767.98px){
    .cw-visit-drawer{
        --cw-vd-pad-x:14px;
        width:100vw;max-width:100vw;left:0;right:0;
        border-radius:0;
    }
    .cw-visit-drawer .cw-vd-head{padding-top:12px}
    .cw-visit-drawer .cw-vd-icon{width:36px;height:36px;border-radius:10px;font-size:1rem}
    .cw-visit-drawer .cw-vd-title{font-size:.98rem}
    .cw-visit-drawer .cw-vd-sub{font-size:.74rem}
    .cw-visit-drawer .cw-vd-foot{
        display:grid;grid-template-columns:1fr 1.2fr;gap:8px;justify-content:stretch;
    }
    .cw-visit-drawer .btn-cancel,
    .cw-visit-drawer .btn-save{width:100%}
    .cw-visit-drawer .row.g-3 > [class*="col-"]{flex:0 0 100%;max-width:100%;width:100%}
}
</style>

<div class="cw-visit-kpis">
    <div class="kpi"><div class="n">{{ $visitTasks->count() }}</div><div class="l">Total</div></div>
    <div class="kpi"><div class="n">{{ $openCount }}</div><div class="l">Open</div></div>
    <div class="kpi"><div class="n">{{ $overdueCount }}</div><div class="l">Overdue</div></div>
    <div class="kpi"><div class="n">{{ $doneCount }}</div><div class="l">Completed</div></div>
</div>

<div class="sec-card cw-table-card">
    <div class="sec-head has-line">
        <div class="sec-head-left">
            <span class="sec-ico ico-teal"><i class="bi bi-geo-alt"></i></span>
            <div>
                <h6>Visits &amp; Follow-ups</h6>
                <div class="sec-sub">Customer interaction history for this case</div>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('goal.visits.index', ['q' => $case->case_no]) }}" class="btn-ghost">
                <i class="bi bi-grid"></i> Visits hub
            </a>
            @if($canEdit)
                <button type="button" class="btn-primary-cw js-cw-visit-schedule">
                    <i class="bi bi-plus-lg"></i> Schedule
                </button>
            @endif
        </div>
    </div>

    <div class="cw-table-wrap">
        @if($visitTasks->isEmpty())
            <div class="cw-empty-inline">
                <span>No visits or follow-ups yet.</span>
                @if($canEdit)
                    <button type="button" class="btn-ghost js-cw-visit-schedule" style="height:34px;padding:0 12px;margin-left:8px">
                        <i class="bi bi-plus-lg"></i> Schedule
                    </button>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <colgroup>
                        <col style="width:18%">
                        <col style="width:18%">
                        <col style="width:14%">
                        <col style="width:12%">
                        <col style="width:26%">
                        <col style="width:12%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Scheduled</th>
                            <th>Assigned</th>
                            <th>Status</th>
                            <th>Outcome / Notes</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($visitTasks as $task)
                            @php
                                $st = $task->displayStatus();
                                $typeKey = $task->task_type === 'followup' ? 'followup' : 'visit';
                            @endphp
                            <tr>
                                <td data-label="Type">
                                    <span class="cw-visit-type is-{{ $typeKey }}">
                                        <i class="bi {{ $typeIcon($task->task_type) }}"></i>
                                        {{ $task->typeLabel() }}
                                    </span>
                                </td>
                                <td data-label="Scheduled">
                                    <span class="cw-visit-when">
                                        <i class="bi bi-calendar3"></i>
                                        {{ optional($task->due_at)->format('d M Y, h:i A') ?: '—' }}
                                    </span>
                                </td>
                                <td data-label="Assigned">{{ $task->assignee?->name ?: '—' }}</td>
                                <td data-label="Status">
                                    <span class="status-pill {{ $statusPill($st) }}">{{ $st }}</span>
                                </td>
                                <td data-label="Outcome / Notes">
                                    <div class="cw-visit-notes">
                                        @if(filled($task->outcome))
                                            <div class="outcome">{{ $task->outcome }}</div>
                                        @endif
                                        {{ \Illuminate\Support\Str::limit($task->notes, 90) ?: (filled($task->outcome) ? '' : '—') }}
                                    </div>
                                </td>
                                <td class="text-end cw-col-actions" data-label="Actions">
                                    <div class="cw-visit-actions">
                                        @if(! $task->isCompleted() && $canEdit)
                                            <button type="button" class="cw-visit-act js-cw-visit-edit" title="Edit"
                                                    aria-label="Edit visit / follow-up"
                                                    data-action="{{ route('goal.visits.update', $task) }}"
                                                    data-type="{{ $task->task_type }}"
                                                    data-date="{{ optional($task->due_at)->format('Y-m-d') }}"
                                                    data-time="{{ optional($task->due_at)->format('H:i') }}"
                                                    data-assigned="{{ $task->assigned_to }}"
                                                    data-notes="{{ e($task->notes) }}"
                                                    data-location="{{ e($task->location) }}">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="cw-visit-act is-ok js-cw-visit-complete" title="Mark complete"
                                                    aria-label="Mark complete"
                                                    data-action="{{ route('goal.visits.complete', $task) }}"
                                                    data-title="{{ $task->typeLabel() }} — {{ $case->customer_name }}">
                                                <i class="bi bi-check2"></i>
                                            </button>
                                        @else
                                            <a href="{{ route('goal.visits.index', ['q' => $case->case_no]) }}"
                                               class="cw-visit-act" title="Open in Visits hub" aria-label="Open in Visits hub">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="cw-table-note">
                <i class="bi bi-info-circle"></i>
                Showing {{ $visitTasks->count() }} task(s) for this case. Use Visits hub for calendar and filters.
            </div>
        @endif
    </div>
</div>

@if($canEdit)
<div class="cw-visit-backdrop" id="cwVisitBackdrop" hidden></div>

{{-- Schedule / Edit side panel --}}
<aside class="cw-visit-drawer" id="cwVisitScheduleDrawer" aria-hidden="true" aria-labelledby="cwVisitScheduleTitle">
    <form method="POST" action="{{ route('goal.visits.store') }}" id="cwVisitScheduleForm" novalidate
          style="display:flex;flex-direction:column;height:100%;min-height:0;">
        @csrf
        <input type="hidden" name="_method" id="cw_vis_method" value="POST">
        <input type="hidden" name="goal_loan_case_id" value="{{ $case->id }}">
        <input type="hidden" name="return_to" value="{{ $returnToVisits }}">

        <div class="cw-vd-head">
            <div class="cw-vd-title-wrap">
                <span class="cw-vd-icon"><i class="bi bi-calendar-plus" id="cw_vis_head_ico"></i></span>
                <div>
                    <h5 class="cw-vd-title" id="cwVisitScheduleTitle">Schedule Visit / Follow-up</h5>
                    <div class="cw-vd-sub" id="cwVisitScheduleSub">Add a customer visit or follow-up for this case.</div>
                </div>
            </div>
            <button type="button" class="cw-vd-close js-cw-visit-close" aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="cw-vd-body">
            <div class="cw-vd-case-box">
                <div class="label">Loan case</div>
                <div class="value">{{ $case->case_no }} — {{ $case->customer_name }}</div>
                <div class="meta">{{ $caseBranchName ?: 'Branch not set' }} · {{ $case->status }}</div>
            </div>

            <div class="mb-3" data-field="task_type">
                <label class="form-label" for="cw_vis_task_type">Task Type <span class="text-danger">*</span></label>
                <select name="task_type" id="cw_vis_task_type" class="form-select">
                    <option value="visit">Customer Visit</option>
                    <option value="followup">Follow-up</option>
                </select>
                <div class="cw-vd-field-error" data-error-for="task_type"></div>
            </div>

            <div class="row g-3 mb-1">
                <div class="col-6" data-field="scheduled_date">
                    <label class="form-label" for="cw_vis_date">Scheduled Date <span class="text-danger">*</span></label>
                    <input type="text" name="scheduled_date" id="cw_vis_date" class="form-control js-datepicker"
                           placeholder="dd-mm-yyyy" autocomplete="off" data-min-date="today">
                    <div class="cw-vd-field-error" data-error-for="scheduled_date"></div>
                </div>
                <div class="col-6" data-field="scheduled_time">
                    <label class="form-label" for="cw_vis_time">Scheduled Time <span class="text-danger">*</span></label>
                    <input type="text" name="scheduled_time" id="cw_vis_time" class="form-control js-timepicker"
                           placeholder="hh:mm" autocomplete="off">
                    <div class="cw-vd-field-error" data-error-for="scheduled_time"></div>
                </div>
            </div>

            <div class="mb-3" data-field="assigned_to">
                <label class="form-label" for="cw_vis_assigned">Assigned To <span class="text-danger">*</span></label>
                <select name="assigned_to" id="cw_vis_assigned" class="form-select">
                    <option value="">Select employee</option>
                    @foreach($visitAssignees as $u)
                        <option value="{{ $u->id }}" @selected((int) $case->owner_id === (int) $u->id)>
                            {{ $u->name }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Staff from this case branch</div>
                <div class="cw-vd-field-error" data-error-for="assigned_to"></div>
            </div>

            <div class="mb-3" data-field="location">
                <label class="form-label" for="cw_vis_location">Location</label>
                <input type="text" name="location" id="cw_vis_location" class="form-control" placeholder="Optional visit location">
                <div class="cw-vd-field-error" data-error-for="location"></div>
            </div>

            <div class="mb-1" data-field="notes">
                <label class="form-label" for="cw_vis_notes">Purpose / Notes</label>
                <textarea name="notes" id="cw_vis_notes" class="form-control" rows="3"
                          placeholder="Enter visit purpose or follow-up notes…"></textarea>
                <div class="cw-vd-field-error" data-error-for="notes"></div>
            </div>
        </div>

        <div class="cw-vd-foot">
            <button type="button" class="btn-cancel js-cw-visit-close">Cancel</button>
            <button type="submit" class="btn-save" id="cw_vis_submit_btn">
                <i class="bi bi-check2"></i> <span>Save Task</span>
            </button>
        </div>
    </form>
</aside>

{{-- Complete side panel --}}
<aside class="cw-visit-drawer" id="cwVisitCompleteDrawer" aria-hidden="true" aria-labelledby="cwVisitCompleteTitle">
    <form method="POST" action="#" id="cwVisitCompleteForm" novalidate
          style="display:flex;flex-direction:column;height:100%;min-height:0;">
        @csrf
        <input type="hidden" name="return_to" value="{{ $returnToVisits }}">

        <div class="cw-vd-head">
            <div class="cw-vd-title-wrap">
                <span class="cw-vd-icon"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <h5 class="cw-vd-title" id="cwVisitCompleteTitle">Complete task</h5>
                    <div class="cw-vd-sub">Record the outcome for this visit / follow-up.</div>
                </div>
            </div>
            <button type="button" class="cw-vd-close js-cw-visit-close" aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="cw-vd-body">
            <div class="mb-3" data-field="outcome">
                <label class="form-label" for="cw_vis_outcome">Outcome <span class="text-danger">*</span></label>
                <select name="outcome" id="cw_vis_outcome" class="form-select">
                    <option value="">Select outcome</option>
                    <option value="Met customer">Met customer</option>
                    <option value="Documents collected">Documents collected</option>
                    <option value="Follow-up required">Follow-up required</option>
                    <option value="Not reachable">Not reachable</option>
                    <option value="Completed">Completed</option>
                </select>
                <div class="cw-vd-field-error" data-error-for="outcome"></div>
            </div>
            <div class="mb-1" data-field="notes">
                <label class="form-label" for="cw_vis_complete_notes">Completion notes</label>
                <textarea name="notes" id="cw_vis_complete_notes" class="form-control" rows="3" placeholder="Optional notes"></textarea>
                <div class="cw-vd-field-error" data-error-for="notes"></div>
            </div>
        </div>

        <div class="cw-vd-foot">
            <button type="button" class="btn-cancel js-cw-visit-close">Cancel</button>
            <button type="submit" class="btn-save"><i class="bi bi-check2"></i> Mark Complete</button>
        </div>
    </form>
</aside>

@push('scripts')
<script>
(function () {
    var backdrop = document.getElementById('cwVisitBackdrop');
    var scheduleDrawer = document.getElementById('cwVisitScheduleDrawer');
    var completeDrawer = document.getElementById('cwVisitCompleteDrawer');
    var form = document.getElementById('cwVisitScheduleForm');
    var completeForm = document.getElementById('cwVisitCompleteForm');
    var storeAction = form ? form.getAttribute('action') : '';
    var returnTo = @json($returnToVisits);
    var defaultAssignee = @json((string) ($case->owner_id ?: ''));
    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || (form && form.querySelector('input[name="_token"]')?.value)
        || '';

    function setFlatpickrValue(el, value) {
        if (!el) return;
        if (el._flatpickr) {
            if (value) el._flatpickr.setDate(value, true);
            else el._flatpickr.clear();
            return;
        }
        el.value = value || '';
    }

    function fieldValue(el) {
        if (!el) return '';
        if (el._flatpickr && el._flatpickr.selectedDates && el._flatpickr.selectedDates.length) {
            return String(el.value || '').trim();
        }
        return String(el.value || '').trim();
    }

    function ensurePickers(root) {
        if (!root || !window.IsarvaDatepicker || typeof window.IsarvaDatepicker.init !== 'function') return;
        window.IsarvaDatepicker.init(root);
    }

    function clearFieldErrors(root) {
        if (!root) return;
        root.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
        root.querySelectorAll('.cw-vd-field-error').forEach(function (el) {
            el.textContent = '';
            el.classList.remove('is-visible');
        });
        root.querySelectorAll('.has-error').forEach(function (el) { el.classList.remove('has-error'); });
    }

    function setFieldError(root, name, message) {
        if (!root || !name || !message) return;
        var wrap = root.querySelector('[data-field="' + name + '"]');
        var input = root.querySelector('[name="' + name + '"]');
        var err = root.querySelector('[data-error-for="' + name + '"]');
        if (wrap) wrap.classList.add('has-error');
        if (input) {
            input.classList.add('is-invalid');
            var alt = input._flatpickr && input._flatpickr.altInput;
            if (alt) alt.classList.add('is-invalid');
        }
        if (err) {
            err.textContent = message;
            err.classList.add('is-visible');
        }
    }

    function applyServerErrors(root, errors) {
        clearFieldErrors(root);
        if (!errors || typeof errors !== 'object') return;
        Object.keys(errors).forEach(function (key) {
            var msgs = errors[key];
            var msg = Array.isArray(msgs) ? msgs[0] : msgs;
            if (msg) setFieldError(root, key, String(msg));
        });
        var first = root.querySelector('.is-invalid, .cw-vd-field-error.is-visible');
        if (first) {
            try { first.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (e) {}
            var focusEl = root.querySelector('.is-invalid');
            if (focusEl) {
                var alt = focusEl._flatpickr && focusEl._flatpickr.altInput;
                try { (alt || focusEl).focus(); } catch (e2) {}
            }
        }
    }

    function validateSchedule() {
        clearFieldErrors(form);
        var ok = true;
        var typeEl = document.getElementById('cw_vis_task_type');
        var dateEl = document.getElementById('cw_vis_date');
        var timeEl = document.getElementById('cw_vis_time');
        var assignedEl = document.getElementById('cw_vis_assigned');

        if (!fieldValue(typeEl)) {
            setFieldError(form, 'task_type', 'Please select a task type.');
            ok = false;
        }
        if (!fieldValue(dateEl)) {
            setFieldError(form, 'scheduled_date', 'Scheduled date is required.');
            ok = false;
        }
        if (!fieldValue(timeEl)) {
            setFieldError(form, 'scheduled_time', 'Scheduled time is required.');
            ok = false;
        }
        if (!fieldValue(assignedEl)) {
            setFieldError(form, 'assigned_to', 'Please select an assignee.');
            ok = false;
        }
        if (!ok) {
            var first = form.querySelector('.is-invalid');
            if (first) {
                var alt = first._flatpickr && first._flatpickr.altInput;
                try { (alt || first).focus(); } catch (e) {}
            }
        }
        return ok;
    }

    function validateComplete() {
        clearFieldErrors(completeForm);
        var outcome = document.getElementById('cw_vis_outcome');
        if (!fieldValue(outcome)) {
            setFieldError(completeForm, 'outcome', 'Please select an outcome.');
            try { outcome && outcome.focus(); } catch (e) {}
            return false;
        }
        return true;
    }

    function setSubmitting(btn, busy) {
        if (!btn) return;
        btn.disabled = !!busy;
        btn.setAttribute('aria-busy', busy ? 'true' : 'false');
        if (busy) {
            btn.dataset.prevHtml = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving…';
        } else if (btn.dataset.prevHtml) {
            btn.innerHTML = btn.dataset.prevHtml;
        }
    }

    function submitAjax(formEl, opts) {
        opts = opts || {};
        var action = formEl.getAttribute('action');
        var methodInput = formEl.querySelector('input[name="_method"]');
        var method = (methodInput && methodInput.value) ? methodInput.value : (formEl.getAttribute('method') || 'POST');
        var fd = new FormData(formEl);
        var btn = formEl.querySelector('button[type="submit"]');
        setSubmitting(btn, true);

        fetch(action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: fd,
            credentials: 'same-origin'
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                return { res: res, data: data };
            });
        }).then(function (pack) {
            setSubmitting(btn, false);
            var res = pack.res;
            var data = pack.data || {};
            if (res.status === 422) {
                applyServerErrors(formEl, data.errors || {});
                return;
            }
            if (!res.ok) {
                var msg = data.message || 'Could not save. Please check the form and try again.';
                if (window.toastr) toastr.error(msg);
                else alert(msg);
                return;
            }
            closeDrawers();
            if (window.toastr && data.message) toastr.success(data.message);
            var target = (data.redirect || returnTo || window.location.href);
            window.location.assign(target);
        }).catch(function () {
            setSubmitting(btn, false);
            if (window.toastr) toastr.error('Network error. Please try again.');
            else alert('Network error. Please try again.');
        });
    }

    function portalToBody(el) {
        if (el && el.parentElement !== document.body) {
            document.body.appendChild(el);
        }
    }

    function openDrawer(drawer) {
        if (!drawer) return;
        portalToBody(backdrop);
        portalToBody(scheduleDrawer);
        portalToBody(completeDrawer);
        document.querySelectorAll('.cw-visit-drawer.is-open').forEach(function (d) {
            if (d !== drawer) {
                d.classList.remove('is-open');
                d.setAttribute('aria-hidden', 'true');
            }
        });
        if (backdrop) {
            backdrop.hidden = false;
            requestAnimationFrame(function () { backdrop.classList.add('is-open'); });
        }
        drawer.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('cw-visit-drawer-open');
        ensurePickers(drawer);
        clearFieldErrors(drawer);
        var closeBtn = drawer.querySelector('.js-cw-visit-close');
        if (closeBtn) {
            setTimeout(function () { try { closeBtn.focus(); } catch (e) {} }, 80);
        }
    }

    function closeDrawers() {
        document.querySelectorAll('.cw-visit-drawer.is-open').forEach(function (d) {
            d.classList.remove('is-open');
            d.setAttribute('aria-hidden', 'true');
        });
        if (backdrop) {
            backdrop.classList.remove('is-open');
            setTimeout(function () {
                if (backdrop && !backdrop.classList.contains('is-open')) backdrop.hidden = true;
            }, 220);
        }
        document.body.classList.remove('cw-visit-drawer-open');
    }

    function resetScheduleForm() {
        if (!form) return;
        form.action = storeAction;
        var method = document.getElementById('cw_vis_method');
        if (method) method.value = 'POST';
        document.getElementById('cwVisitScheduleTitle').textContent = 'Schedule Visit / Follow-up';
        document.getElementById('cwVisitScheduleSub').textContent = 'Add a customer visit or follow-up for this case.';
        document.getElementById('cw_vis_head_ico').className = 'bi bi-calendar-plus';
        document.querySelector('#cw_vis_submit_btn span').textContent = 'Save Task';
        document.getElementById('cw_vis_task_type').value = 'visit';
        document.getElementById('cw_vis_assigned').value = defaultAssignee || '';
        document.getElementById('cw_vis_location').value = '';
        document.getElementById('cw_vis_notes').value = '';
        setFlatpickrValue(document.getElementById('cw_vis_date'), '');
        setFlatpickrValue(document.getElementById('cw_vis_time'), '');
        clearFieldErrors(form);
    }

    function openSchedule() {
        resetScheduleForm();
        openDrawer(scheduleDrawer);
    }

    function openEdit(btn) {
        if (!form || !btn) return;
        form.action = btn.getAttribute('data-action') || storeAction;
        var method = document.getElementById('cw_vis_method');
        if (method) method.value = 'PUT';
        document.getElementById('cwVisitScheduleTitle').textContent = 'Edit Visit / Follow-up';
        document.getElementById('cwVisitScheduleSub').textContent = 'Update schedule details for this case.';
        document.getElementById('cw_vis_head_ico').className = 'bi bi-pencil-square';
        document.querySelector('#cw_vis_submit_btn span').textContent = 'Update Task';
        document.getElementById('cw_vis_task_type').value = btn.getAttribute('data-type') || 'visit';
        document.getElementById('cw_vis_assigned').value = btn.getAttribute('data-assigned') || '';
        document.getElementById('cw_vis_location').value = btn.getAttribute('data-location') || '';
        document.getElementById('cw_vis_notes').value = btn.getAttribute('data-notes') || '';
        openDrawer(scheduleDrawer);
        setFlatpickrValue(document.getElementById('cw_vis_date'), btn.getAttribute('data-date') || '');
        setFlatpickrValue(document.getElementById('cw_vis_time'), btn.getAttribute('data-time') || '');
        clearFieldErrors(form);
    }

    function openComplete(btn) {
        if (!btn || !completeForm) return;
        completeForm.action = btn.getAttribute('data-action') || '#';
        document.getElementById('cwVisitCompleteTitle').textContent = btn.getAttribute('data-title') || 'Complete task';
        document.getElementById('cw_vis_outcome').value = '';
        document.getElementById('cw_vis_complete_notes').value = '';
        openDrawer(completeDrawer);
        clearFieldErrors(completeForm);
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!validateSchedule()) return;
            submitAjax(form);
        });
        ['change', 'input'].forEach(function (evt) {
            form.addEventListener(evt, function (e) {
                var t = e.target;
                if (!t || !t.name) return;
                var wrap = form.querySelector('[data-field="' + t.name + '"]');
                if (wrap) wrap.classList.remove('has-error');
                t.classList.remove('is-invalid');
                if (t._flatpickr && t._flatpickr.altInput) t._flatpickr.altInput.classList.remove('is-invalid');
                var err = form.querySelector('[data-error-for="' + t.name + '"]');
                if (err) { err.textContent = ''; err.classList.remove('is-visible'); }
            });
        });
    }

    if (completeForm) {
        completeForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!validateComplete()) return;
            submitAjax(completeForm);
        });
        completeForm.addEventListener('change', function (e) {
            var t = e.target;
            if (!t || !t.name) return;
            clearFieldErrors(completeForm);
        });
    }

    document.querySelectorAll('.js-cw-visit-schedule').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            openSchedule();
        });
    });
    document.querySelectorAll('.js-cw-visit-edit').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            openEdit(btn);
        });
    });
    document.querySelectorAll('.js-cw-visit-complete').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            openComplete(btn);
        });
    });
    document.querySelectorAll('.js-cw-visit-close').forEach(function (btn) {
        btn.addEventListener('click', closeDrawers);
    });
    if (backdrop) backdrop.addEventListener('click', closeDrawers);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeDrawers();
    });
})();
</script>
@endpush
@endif
