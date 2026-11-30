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

.cw-visit-backdrop{
    position:fixed;inset:0;z-index:10640;background:rgba(15,23,42,.42);
    opacity:0;visibility:hidden;transition:opacity .2s ease,visibility .2s ease;
}
.cw-visit-backdrop.is-open{opacity:1;visibility:visible}
.cw-visit-drawer{
    position:fixed;top:0;right:0;bottom:0;z-index:10650;
    width:min(440px,100vw);max-width:100%;
    background:#fff;box-shadow:-12px 0 40px rgba(15,23,42,.18);
    display:flex;flex-direction:column;
    transform:translateX(104%);transition:transform .22s ease;
}
.cw-visit-drawer.is-open{transform:translateX(0)}
.cw-visit-drawer .cw-vd-head{
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
    padding:18px 20px 14px;border-bottom:1px solid #e8edf5;background:#fff;flex-shrink:0;
}
.cw-visit-drawer .cw-vd-title-wrap{display:flex;align-items:flex-start;gap:12px;min-width:0}
.cw-visit-drawer .cw-vd-icon{
    width:40px;height:40px;border-radius:12px;background:var(--theme-100);color:var(--theme-primary);
    display:inline-flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;
}
.cw-visit-drawer .cw-vd-title{margin:0;font-size:1.05rem;font-weight:800;color:#0f172a}
.cw-visit-drawer .cw-vd-sub{margin-top:2px;font-size:.8rem;color:#64748b;line-height:1.35}
.cw-visit-drawer .cw-vd-close{
    width:34px;height:34px;border:0;border-radius:10px;background:#f1f5f9;color:#475569;
    display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;
}
.cw-visit-drawer .cw-vd-close:hover{background:#e2e8f0;color:#0f172a}
.cw-visit-drawer .cw-vd-body{
    flex:1 1 auto;overflow:auto;padding:16px 20px 12px;-webkit-overflow-scrolling:touch;
}
.cw-visit-drawer .cw-vd-foot{
    display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;
    padding:14px 20px;border-top:1px solid #e8edf5;background:#fff;
}
.cw-visit-drawer .form-label{font-size:.82rem;font-weight:700;color:#334155;margin-bottom:6px}
.cw-visit-drawer .form-control,.cw-visit-drawer .form-select{
    border-radius:10px;border:1px solid #d1d5db;min-height:42px;
}
.cw-visit-drawer .form-text{font-size:.75rem;color:#94a3b8}
.cw-visit-drawer .cw-vd-case-box{
    padding:12px 14px;border-radius:12px;border:1px solid #e2e8f0;background:#f8fafc;margin-bottom:14px;
}
.cw-visit-drawer .cw-vd-case-box .label{
    font-size:.72rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.04em;
}
.cw-visit-drawer .cw-vd-case-box .value{font-size:.9rem;font-weight:700;color:#0f172a;margin-top:4px;line-height:1.35}
.cw-visit-drawer .cw-vd-case-box .meta{font-size:.78rem;color:#64748b;margin-top:2px}
.cw-visit-drawer .btn-save{
    background:var(--theme-primary);color:#fff;border:none;border-radius:10px;
    height:42px;padding:0 16px;font-weight:700;display:inline-flex;align-items:center;gap:6px;
}
.cw-visit-drawer .btn-save:hover{background:var(--theme-primary-hover);color:#fff}
.cw-visit-drawer .btn-cancel{
    border:1px solid var(--theme-300);background:#fff;color:var(--theme-primary);border-radius:10px;
    height:42px;padding:0 14px;font-weight:600;
}
body.cw-visit-drawer-open{overflow:hidden}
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
    <form method="POST" action="{{ route('goal.visits.store') }}" id="cwVisitScheduleForm"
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

            <div class="mb-3">
                <label class="form-label" for="cw_vis_task_type">Task Type <span class="text-danger">*</span></label>
                <select name="task_type" id="cw_vis_task_type" class="form-select" required>
                    <option value="visit">Customer Visit</option>
                    <option value="followup">Follow-up</option>
                </select>
            </div>

            <div class="row g-3 mb-1">
                <div class="col-6">
                    <label class="form-label" for="cw_vis_date">Scheduled Date <span class="text-danger">*</span></label>
                    <input type="text" name="scheduled_date" id="cw_vis_date" class="form-control js-datepicker"
                           required placeholder="dd-mm-yyyy" autocomplete="off" data-min-date="today">
                </div>
                <div class="col-6">
                    <label class="form-label" for="cw_vis_time">Scheduled Time <span class="text-danger">*</span></label>
                    <input type="text" name="scheduled_time" id="cw_vis_time" class="form-control js-timepicker"
                           required placeholder="hh:mm" autocomplete="off">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="cw_vis_assigned">Assigned To <span class="text-danger">*</span></label>
                <select name="assigned_to" id="cw_vis_assigned" class="form-select" required>
                    <option value="">Select employee</option>
                    @foreach($visitAssignees as $u)
                        <option value="{{ $u->id }}" @selected((int) $case->owner_id === (int) $u->id)>
                            {{ $u->name }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Staff from this case branch</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="cw_vis_location">Location</label>
                <input type="text" name="location" id="cw_vis_location" class="form-control" placeholder="Optional visit location">
            </div>

            <div class="mb-1">
                <label class="form-label" for="cw_vis_notes">Purpose / Notes</label>
                <textarea name="notes" id="cw_vis_notes" class="form-control" rows="3"
                          placeholder="Enter visit purpose or follow-up notes…"></textarea>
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
    <form method="POST" action="#" id="cwVisitCompleteForm"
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
            <div class="mb-3">
                <label class="form-label" for="cw_vis_outcome">Outcome <span class="text-danger">*</span></label>
                <select name="outcome" id="cw_vis_outcome" class="form-select" required>
                    <option value="">Select outcome</option>
                    <option value="Met customer">Met customer</option>
                    <option value="Documents collected">Documents collected</option>
                    <option value="Follow-up required">Follow-up required</option>
                    <option value="Not reachable">Not reachable</option>
                    <option value="Completed">Completed</option>
                </select>
            </div>
            <div class="mb-1">
                <label class="form-label" for="cw_vis_complete_notes">Completion notes</label>
                <textarea name="notes" id="cw_vis_complete_notes" class="form-control" rows="3" placeholder="Optional notes"></textarea>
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
    var storeAction = form ? form.getAttribute('action') : '';
    var defaultAssignee = @json((string) ($case->owner_id ?: ''));

    function setFlatpickrValue(el, value) {
        if (!el) return;
        if (el._flatpickr) {
            if (value) el._flatpickr.setDate(value, true);
            else el._flatpickr.clear();
            return;
        }
        el.value = value || '';
    }

    function ensurePickers(root) {
        if (!root || !window.IsarvaDatepicker || typeof window.IsarvaDatepicker.init !== 'function') return;
        window.IsarvaDatepicker.init(root);
    }

    function openDrawer(drawer) {
        if (!drawer) return;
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
    }

    function openComplete(btn) {
        if (!btn) return;
        var cForm = document.getElementById('cwVisitCompleteForm');
        cForm.action = btn.getAttribute('data-action') || '#';
        document.getElementById('cwVisitCompleteTitle').textContent = btn.getAttribute('data-title') || 'Complete task';
        document.getElementById('cw_vis_outcome').value = '';
        document.getElementById('cw_vis_complete_notes').value = '';
        openDrawer(completeDrawer);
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
