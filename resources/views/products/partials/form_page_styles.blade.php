@include('goal.partials.masters_page_styles')
<style>
.ms-page.product-form-page{max-width:none;width:100%}
.ms-page .form-card{
    background:#fff;border:1px solid #e8edf5;border-radius:14px;
    box-shadow:0 8px 22px rgba(148,163,184,.1);overflow:hidden;margin-bottom:1rem;
}
.ms-page .form-card-head{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.5rem;
    padding:.65rem 1rem;border-bottom:1px solid #eef2f7;
}
.ms-page .form-card-head h5{margin:0;font-size:.95rem;font-weight:800;display:inline-flex;align-items:center;gap:7px}
.ms-page .form-card-head h5 i{color:var(--theme-primary);font-size:.95rem}
.ms-page .form-card-head .head-sub{margin:.15rem 0 0;font-size:.72rem;color:#64748b}
.ms-page .form-card-body{padding:.85rem 1rem;background:#f8fafc}
.ms-page .form-card-body .form-label{font-size:.72rem;font-weight:700;color:#475569;margin-bottom:4px}
.ms-page .form-card-body .form-control,
.ms-page .form-card-body .form-select{
    min-height:34px;height:34px;border-radius:8px;border:1px solid #d1d5db;font-size:.82rem;background:#fff;padding:.3rem .65rem;
}
.ms-page .form-card-body textarea.form-control{min-height:64px;height:auto;padding:.45rem .65rem}
.ms-page .form-card-body .form-text{font-size:.68rem;margin-top:3px;color:#64748b}
.ms-page .form-card-body .form-check{min-height:auto;margin-bottom:0;padding-left:1.4em}
.ms-page .form-card-body .form-check-input{width:1em;height:1em;margin-top:.15em}
.ms-page .form-card-body .form-check-label{font-size:.8rem;font-weight:600;color:#334155}
.ms-page .field-icon{position:relative}
.ms-page .field-icon > i{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none;z-index:1;font-size:.85rem}
.ms-page .field-icon .form-control{padding-left:32px}
.ms-page .form-card-foot{
    display:flex;flex-wrap:wrap;justify-content:flex-end;gap:8px;
    padding:.7rem 1rem;border-top:1px solid #eef2f7;background:#fff;
}
.ms-page .select2-container{width:100% !important}
.ms-page .select2-container .select2-selection--single{
    min-height:34px !important;height:34px !important;border-radius:8px !important;
    border:1px solid #d1d5db !important;display:flex !important;align-items:center !important;
    padding:0 !important;
}
.ms-page .select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:32px !important;padding-left:10px !important;padding-right:26px !important;
    font-size:.82rem !important;display:block !important;width:100%;
    color:#0f172a !important;
}
.ms-page .select2-container--default .select2-selection--single .select2-selection__placeholder{
    line-height:32px !important;color:#94a3b8 !important;
}
.ms-page .select2-container--default .select2-selection--single .select2-selection__arrow{
    height:32px !important;top:1px !important;right:4px !important;
    display:flex;align-items:center;justify-content:center;
}
.ms-page .select2-container--default .select2-selection--single .select2-selection__clear{
    height:32px !important;margin-right:20px !important;float:right !important;
    font-size:.9rem;color:#94a3b8;position:relative;z-index:1;
}
.ms-page .is-tax-disabled{opacity:.55;pointer-events:none}
.ms-page .field-error{
    display:none;margin-top:3px;font-size:.7rem;font-weight:600;color:#dc2626;line-height:1.25;
}
.ms-page .field-error.show{display:block}
.ms-page .form-control.is-invalid,
.ms-page .form-select.is-invalid{
    border-color:#fca5a5 !important;box-shadow:0 0 0 2px rgba(239,68,68,.1) !important;
}
.ms-page .select2-container .select2-selection.is-invalid,
.ms-page .select2-container--default .select2-selection--single.is-invalid{
    border-color:#fca5a5 !important;box-shadow:0 0 0 2px rgba(239,68,68,.1) !important;
}
.ms-page .product-chip{
    display:inline-flex;align-items:center;gap:6px;padding:.22rem .6rem;border-radius:999px;
    background:#eff6ff;color:#1d4ed8;font-size:.7rem;font-weight:700;
}
.ms-page .field-manage{
    display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-bottom:4px;
}
.ms-page .field-manage .form-label{margin-bottom:0}
.ms-page .field-manage a{font-size:.68rem;font-weight:700;white-space:nowrap}
.ms-page .status-row{
    display:flex;align-items:center;gap:1.1rem;flex-wrap:wrap;
    min-height:34px;padding:.35rem .7rem;border:1px solid #e2e8f0;border-radius:8px;background:#fff;
}
.ms-page .optional-block{
    border:1px solid #e2e8f0;border-radius:10px;background:#fff;overflow:hidden;
}
.ms-page .optional-block > summary{
    list-style:none;cursor:pointer;user-select:none;
    display:flex;align-items:center;justify-content:space-between;gap:.75rem;
    padding:.5rem .75rem;font-size:.78rem;font-weight:700;color:#334155;background:#f8fafc;
    border-bottom:1px solid transparent;
}
.ms-page .optional-block[open] > summary{border-bottom-color:#e2e8f0;background:#f1f5f9}
.ms-page .optional-block > summary::-webkit-details-marker{display:none}
.ms-page .optional-block > summary .opt-left{display:inline-flex;align-items:center;gap:8px}
.ms-page .optional-block > summary .opt-left i{color:var(--theme-primary)}
.ms-page .optional-block > summary .opt-hint{font-size:.66rem;font-weight:600;color:#64748b}
.ms-page .optional-block > summary .opt-chevron{transition:transform .15s ease;color:#94a3b8;font-size:.75rem}
.ms-page .optional-block[open] > summary .opt-chevron{transform:rotate(180deg)}
.ms-page .optional-block .optional-body{padding:0;background:#fff}
.ms-page .optional-block .qt-rich-wrap{margin:0;border:0;box-shadow:none;background:transparent}
.ms-page .optional-block .tox-tinymce{
    border:0 !important;border-radius:0 !important;box-shadow:none !important;
}
.ms-page .optional-block .tox .tox-toolbar,
.ms-page .optional-block .tox .tox-toolbar__primary,
.ms-page .optional-block .tox .tox-toolbar__overflow{
    background:#f8fafc !important;border-bottom:1px solid #eef2f7 !important;
    padding:2px 4px !important;
}
.ms-page .optional-block .tox .tox-edit-area__iframe{background:#fff !important}
.ms-page .optional-block .tox .tox-statusbar{
    border-top:1px solid #eef2f7 !important;background:#fafbfc !important;
    min-height:26px !important;padding:0 8px !important;
}
.ms-page .optional-block .tox .tox-statusbar__path-item,
.ms-page .optional-block .tox .tox-statusbar__wordcount{font-size:11px !important;color:#94a3b8 !important}
.ms-page .optional-block .tox .tox-statusbar__branding{display:none !important}
.ms-page .optional-block .tox .tox-statusbar a[title*="help"],
.ms-page .optional-block .tox .tox-statusbar__help-text{display:none !important}
.ms-page .optional-block .qt-html-validate-ok{display:none}
.ms-page .optional-block .qt-html-validate-err{
    margin:0;padding:6px 10px;font-size:.72rem;font-weight:600;
    background:#fef2f2;border-top:1px solid #fecaca;color:#b91c1c;
}
.ms-page .product-form-grid{--bs-gutter-x:.7rem;--bs-gutter-y:.65rem}
@media (min-width:992px){
    .ms-page .product-form-grid .col-lg-compact{flex:0 0 33.333%;max-width:33.333%}
}
</style>
