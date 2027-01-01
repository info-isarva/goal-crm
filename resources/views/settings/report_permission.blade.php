@extends('layouts.app')

@push('styles')
<style>
    .sp-wrap { overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 12px; }
    .sp-table { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 900px; font-size: .86rem; }
    .sp-table th, .sp-table td { padding: .55rem .6rem; border-bottom: 1px solid #f1f5f9; background: #fff; }
    .sp-table thead th { position: sticky; top: 0; z-index: 2; background: #f8fafc; color: #475569;
        font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; text-align: center; white-space: nowrap; }
    .sp-table thead th.sp-name-col { text-align: left; }
    .sp-name-col { position: sticky; left: 0; z-index: 1; min-width: 280px; text-align: left; }
    .sp-table thead th.sp-name-col { z-index: 3; }
    .sp-table td.sp-cell { text-align: center; }
    .sp-cat td { background: #f0fdfa; color: #0f766e; font-weight: 700; font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; }
    .sp-item { display: flex; align-items: center; gap: .6rem; }
    .sp-ico { width: 30px; height: 30px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: #f1f5f9; flex-shrink: 0; }
    .sp-item-name { font-weight: 600; color: #0f172a; line-height: 1.2; }
    .sp-item-desc { color: #64748b; font-size: .75rem; line-height: 1.25; }
    .sp-table input[type=checkbox] { width: 1.05rem; height: 1.05rem; cursor: pointer; accent-color: #0f766e; }
    .sp-col-all { display: block; margin: .3rem auto 0; }
    .sp-table tbody tr:hover td { background: #f8fafc; }
</style>
@endpush

@section('content')
<div class="container-fluid p-4">
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-bottom py-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h4 class="mb-0 fw-bold">Report Permission</h4>
                    <small class="text-muted">
                        Super Admin only — choose which roles can see and open each MIS report.
                    </small>
                </div>
                <a href="{{ route('settings.index') }}" class="btn btn-light btn-sm">&laquo; Back to Settings</a>
            </div>
        </div>

        <div class="card-body p-4">
            @if(session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
            @endif

            <p class="small text-muted mb-3">
                A tick gives that role the report: it shows on the MIS Reports page <strong>and</strong> opens.
                Untick to hide and block it. A role with no reports ticked loses MIS Reports. Super Admin always has every report.
            </p>
            @if(($unsavedCount ?? 0) > 0)
                <div class="alert alert-warning py-2 small">
                    <i class="bi bi-info-circle me-1"></i>
                    {{ $unsavedCount }} report{{ $unsavedCount === 1 ? '' : 's' }} still follow the built-in access rule.
                    The ticks below show who can use them today — click <strong>Save</strong> to make this grid the rule.
                </div>
            @endif

            <form method="POST" action="{{ route('report_permission.update') }}" id="spForm">
                @csrf
                <div class="sp-wrap">
                    <table class="sp-table">
                        <thead>
                            <tr>
                                <th class="sp-name-col">Report</th>
                                @foreach($roles as $role)
                                    <th>
                                        {{ $role->name }}
                                        <input type="checkbox" class="sp-col-all" data-role="{{ $role->id }}"
                                               title="Select / clear all for {{ $role->name }}" aria-label="All reports for {{ $role->name }}">
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($groups as $category => $items)
                                <tr class="sp-cat">
                                    <td class="sp-name-col">{{ $category }}</td>
                                    <td colspan="{{ $roles->count() }}"></td>
                                </tr>
                                @foreach($items as $item)
                                    <tr>
                                        <td class="sp-name-col">
                                            <div class="sp-item">
                                                <span class="sp-ico" style="color: {{ $item['icon_color'] }}"><i class="bi {{ $item['icon'] }}"></i></span>
                                                <div>
                                                    <div class="sp-item-name">{{ $item['name'] }}</div>
                                                    <div class="sp-item-desc">{{ $item['description'] }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        @foreach($roles as $role)
                                            <td class="sp-cell">
                                                <input type="checkbox"
                                                       name="allowed[{{ $item['id'] }}][]"
                                                       value="{{ $role->id }}"
                                                       data-role="{{ $role->id }}"
                                                       aria-label="{{ $item['name'] }} for {{ $role->name }}"
                                                       @checked(in_array((int) $role->id, $allowed[$item['id']] ?? [], true))>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Save report permissions
                    </button>
                    <a href="{{ route('settings.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('spForm');
    if (!form) return;
    var cellsFor = function (roleId) {
        return form.querySelectorAll('td.sp-cell input[data-role="' + roleId + '"]');
    };
    var syncHeader = function (roleId) {
        var head = form.querySelector('.sp-col-all[data-role="' + roleId + '"]');
        var cells = Array.prototype.slice.call(cellsFor(roleId));
        var on = cells.filter(function (c) { return c.checked; }).length;
        head.checked = on === cells.length;
        head.indeterminate = on > 0 && on < cells.length;
    };
    form.querySelectorAll('.sp-col-all').forEach(function (head) {
        var roleId = head.getAttribute('data-role');
        syncHeader(roleId);
        head.addEventListener('change', function () {
            cellsFor(roleId).forEach(function (c) { c.checked = head.checked; });
            syncHeader(roleId);
        });
    });
    form.querySelectorAll('td.sp-cell input').forEach(function (cell) {
        cell.addEventListener('change', function () { syncHeader(cell.getAttribute('data-role')); });
    });
})();
</script>
@endpush
