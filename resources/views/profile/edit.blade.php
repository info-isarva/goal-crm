@extends('layouts.app')

@push('styles')
<style>
    .pf-page { padding: 1.25rem 1.5rem 2rem; }
    .pf-grid { display: grid; grid-template-columns: 320px minmax(0, 1fr); gap: 1.25rem; align-items: start; }
    @media (max-width: 991.98px) { .pf-grid { grid-template-columns: 1fr; } }

    .pf-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; box-shadow: 0 1px 3px rgba(15, 23, 42, .04); }

    /* Left: profile summary */
    .pf-summary { padding: 1.75rem 1.5rem 1.5rem; text-align: center; position: sticky; top: 1rem; }
    .pf-avatar-wrap { position: relative; width: 112px; height: 112px; margin: 0 auto 1rem; }
    .pf-avatar { width: 112px; height: 112px; border-radius: 50%; object-fit: cover; border: 4px solid #f0fdfa;
        box-shadow: 0 0 0 1px #ccfbf1; background: #f8fafc; }
    .pf-avatar-btn { position: absolute; right: 2px; bottom: 2px; width: 34px; height: 34px; border-radius: 50%;
        border: 3px solid #fff; background: var(--theme-primary, #0f766e); color: #fff; display: inline-flex;
        align-items: center; justify-content: center; cursor: pointer; font-size: .9rem; }
    .pf-avatar-btn:hover { filter: brightness(1.08); }
    .pf-name { font-size: 1.1rem; font-weight: 700; color: #0f172a; margin: 0; }
    .pf-email { font-size: .85rem; color: #64748b; margin: .2rem 0 .75rem; word-break: break-all; }
    .pf-role { display: inline-flex; align-items: center; gap: .35rem; padding: .25rem .7rem; border-radius: 999px;
        background: #f0fdfa; color: #0f766e; font-size: .75rem; font-weight: 700; }
    .pf-photo-hint { font-size: .75rem; color: #94a3b8; margin-top: .9rem; }
    .pf-photo-file { font-size: .75rem; color: #0f766e; margin-top: .35rem; min-height: 1em; word-break: break-all; }
    .pf-meta { margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid #f1f5f9; text-align: left; display: grid; gap: .6rem; }
    .pf-meta-row { display: flex; align-items: center; gap: .6rem; font-size: .82rem; color: #475569; }
    .pf-meta-row i { color: #94a3b8; width: 1rem; text-align: center; }
    .pf-verify { display: flex; gap: .5rem; align-items: flex-start; text-align: left; margin-top: 1rem; padding: .65rem .75rem;
        border-radius: 10px; background: #fffbeb; border: 1px solid #fde68a; font-size: .78rem; color: #92400e; }
    .pf-verify button { background: none; border: 0; padding: 0; color: #b45309; font-weight: 700; text-decoration: underline; cursor: pointer; font-size: .78rem; }

    /* Right: form */
    .pf-section { padding: 1.25rem 1.5rem; }
    .pf-section + .pf-section { border-top: 1px solid #f1f5f9; }
    .pf-section-head { display: flex; align-items: center; gap: .65rem; margin-bottom: 1rem; }
    .pf-section-ico { width: 32px; height: 32px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center;
        background: #f0fdfa; color: #0f766e; }
    .pf-section-title { margin: 0; font-size: .95rem; font-weight: 700; color: #0f172a; }
    .pf-section-sub { margin: 0; font-size: .78rem; color: #64748b; }
    .pf-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem 1.25rem; }
    .pf-fields .pf-full { grid-column: 1 / -1; }
    @media (max-width: 767.98px) { .pf-fields { grid-template-columns: 1fr; } }
    .pf-field label { display: block; font-size: .8rem; font-weight: 600; color: #334155; margin-bottom: .35rem; }
    .pf-field .req { color: #dc2626; }
    .pf-field .form-control, .pf-field .form-select { width: 100%; }
    .pf-error { color: #dc2626; font-size: .75rem; margin-top: .3rem; }
    .pf-actions { display: flex; align-items: center; justify-content: flex-end; gap: .75rem; padding: 1rem 1.5rem;
        border-top: 1px solid #f1f5f9; background: #f8fafc; border-radius: 0 0 14px 14px; }
    .pf-saved { display: flex; align-items: center; gap: .5rem; margin-bottom: 1rem; padding: .65rem 1rem; border-radius: 10px;
        background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: .85rem; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="pf-page">
    @include('profile.partials.update-profile-information-form')
</div>
@endsection
