{{-- Reassign --}}
@if($canReassign)
<div class="modal fade" id="cwReassignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('goal.cases.reassign', $case) }}" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Reassign Case</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Eligible employee</label>
                    <select name="owner_id" class="form-select" required>
                        <option value="">Select…</option>
                        @foreach($reassignUsers as $u)
                            <option value="{{ $u->id }}" @selected((int)$case->owner_id === (int)$u->id)>{{ $u->name }} ({{ strtoupper($u->job_role ?: 'SM') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label">Reason <span class="text-danger">*</span></label>
                    <textarea name="reason" class="form-control" rows="3" required maxlength="500"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-primary-cw">Reassign</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Add Lender Application --}}
@if($canEdit)
<div class="modal fade" id="cwAddLenderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('goal.cases.bank-applications.store', $case) }}" enctype="multipart/form-data" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Add Lender Application</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Lender <span class="text-danger">*</span></label>
                        <input type="text" name="lender_name" class="form-control" required maxlength="150" list="cwLenderList" placeholder="e.g. HDFC Bank">
                        <datalist id="cwLenderList">
                            <option value="HDFC Bank"><option value="ICICI Bank"><option value="SBI"><option value="Axis Bank">
                            <option value="Kotak Mahindra"><option value="Bajaj Finserv"><option value="Tata Capital">
                        </datalist>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Bank Login ID <span class="text-danger">*</span></label>
                        <input type="text" name="application_ref" class="form-control" required maxlength="100" placeholder="Bank login / application ID">
                        <div class="form-text">ID issued by the bank when the case is logged in.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Login Date</label>
                        <input type="date" name="login_date" class="form-control" value="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Bank Login" selected>Bank Login</option>
                            <option value="Processing">Processing</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Follow-up</label>
                        <input type="date" name="follow_up_at" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Requested Amount</label>
                        <input type="number" step="0.01" name="requested_amount" class="form-control" value="{{ $case->loan_amount }}">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Supporting Evidence</label>
                        <input type="file" name="evidence" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" maxlength="1000"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-primary-cw">Save Application</button>
            </div>
        </form>
    </div>
</div>

{{-- Set / Edit Bank Login ID --}}
@if($canEdit)
<style>
#cwBankLoginIdModal .modal-content,
#cwStageQueryModal .modal-content,
#cwStageAddNoteModal .modal-content,
#cwStageViewNotesModal .modal-content,
#cwSanctionUploadModal .modal-content{border:0;border-radius:16px;overflow:hidden;box-shadow:0 20px 48px rgba(15,23,42,.18)}
#cwBankLoginIdModal .modal-header,
#cwStageQueryModal .modal-header,
#cwStageAddNoteModal .modal-header,
#cwStageViewNotesModal .modal-header,
#cwSanctionUploadModal .modal-header{
    display:flex;align-items:center;gap:10px;padding:1rem 1.15rem;border-bottom:1px solid #eef2f7;background:#fff;
}
#cwBankLoginIdModal .modal-title,
#cwStageQueryModal .modal-title,
#cwStageAddNoteModal .modal-title,
#cwStageViewNotesModal .modal-title,
#cwSanctionUploadModal .modal-title{margin:0;font-size:1.05rem;font-weight:700;color:#0f172a}
#cwBankLoginIdModal .modal-close,
#cwStageQueryModal .modal-close,
#cwStageAddNoteModal .modal-close,
#cwStageViewNotesModal .modal-close,
#cwSanctionUploadModal .modal-close{
    margin-left:auto;width:34px;height:34px;border:0;border-radius:10px;background:#f1f5f9;color:#64748b;
    display:inline-flex;align-items:center;justify-content:center;
}
#cwBankLoginIdModal .modal-close:hover,
#cwStageQueryModal .modal-close:hover,
#cwStageAddNoteModal .modal-close:hover,
#cwStageViewNotesModal .modal-close:hover,
#cwSanctionUploadModal .modal-close:hover{background:#e2e8f0;color:#0f172a}
#cwBankLoginIdModal .modal-body,
#cwStageQueryModal .modal-body,
#cwStageAddNoteModal .modal-body,
#cwStageViewNotesModal .modal-body,
#cwSanctionUploadModal .modal-body{padding:1.1rem 1.15rem 1rem;background:#fff}
#cwBankLoginIdModal .cw-login-lender,
#cwStageQueryModal .cw-login-lender,
#cwStageAddNoteModal .cw-login-lender,
#cwStageViewNotesModal .cw-login-lender,
#cwSanctionUploadModal .cw-login-lender{
    display:inline-flex;align-items:center;gap:6px;margin-bottom:.55rem;padding:.35rem .65rem;border-radius:999px;
    background:#ecfeff;border:1px solid #a5f3fc;color:#0e7490;font-size:.78rem;font-weight:700;
}
#cwSanctionUploadModal .cw-sanction-requested{
    display:inline-flex;align-items:center;gap:8px;margin:0 0 .85rem;padding:.4rem .7rem;border-radius:10px;
    border:1px solid #e2e8f0;background:#f8fafc;font-variant-numeric:tabular-nums;
}
#cwSanctionUploadModal .cw-sanction-requested-label{
    color:#64748b;font-size:.68rem;font-weight:700;letter-spacing:.02em;text-transform:uppercase;white-space:nowrap;
}
#cwSanctionUploadModal .cw-sanction-requested-value{
    color:#0f172a;font-size:.86rem;font-weight:800;white-space:nowrap;
}
#cwBankLoginIdModal .form-label,
#cwStageQueryModal .form-label,
#cwStageAddNoteModal .form-label,
#cwSanctionUploadModal .form-label{font-size:.82rem;font-weight:700;color:#334155;margin-bottom:.35rem}
#cwBankLoginIdModal .form-control,
#cwStageQueryModal .form-control,
#cwStageAddNoteModal .form-control,
#cwSanctionUploadModal .form-control{
    height:44px;border-radius:10px;border:1px solid #dbe3f0;font-size:.9rem;font-weight:600;
}
#cwStageQueryModal textarea.form-control,
#cwStageAddNoteModal textarea.form-control,
#cwSanctionUploadModal textarea.form-control{height:auto;min-height:100px;font-weight:500;resize:vertical}
#cwBankLoginIdModal .form-control:focus,
#cwStageQueryModal .form-control:focus,
#cwStageAddNoteModal .form-control:focus,
#cwSanctionUploadModal .form-control:focus{
    border-color:#14b8a6;box-shadow:0 0 0 3px rgba(20,184,166,.18);
}
#cwBankLoginIdModal .form-text,
#cwStageQueryModal .form-text,
#cwStageAddNoteModal .form-text,
#cwSanctionUploadModal .form-text{margin-top:.4rem;font-size:.75rem;color:#64748b}
#cwBankLoginIdModal .modal-footer,
#cwStageQueryModal .modal-footer,
#cwStageAddNoteModal .modal-footer,
#cwStageViewNotesModal .modal-footer,
#cwSanctionUploadModal .modal-footer{
    display:flex;justify-content:flex-end;align-items:center;gap:10px;
    padding:.9rem 1.15rem;border-top:1px solid #eef2f7;background:#f8fafc;
}
#cwBankLoginIdModal .btn-login-cancel,
#cwBankLoginIdModal .btn-login-save,
#cwStageQueryModal .btn-login-cancel,
#cwStageQueryModal .btn-login-save,
#cwStageAddNoteModal .btn-login-cancel,
#cwStageAddNoteModal .btn-login-save,
#cwStageViewNotesModal .btn-login-cancel,
#cwSanctionUploadModal .btn-login-cancel,
#cwSanctionUploadModal .btn-login-save{
    height:42px;padding:0 16px;border-radius:10px;font-size:.86rem;font-weight:700;
    display:inline-flex;align-items:center;justify-content:center;gap:6px;cursor:pointer;white-space:nowrap;
}
#cwBankLoginIdModal .btn-login-cancel,
#cwStageQueryModal .btn-login-cancel,
#cwStageAddNoteModal .btn-login-cancel,
#cwStageViewNotesModal .btn-login-cancel,
#cwSanctionUploadModal .btn-login-cancel{
    border:1px solid #cbd5e1;background:#fff;color:#475569;
}
#cwBankLoginIdModal .btn-login-cancel:hover,
#cwStageQueryModal .btn-login-cancel:hover,
#cwStageAddNoteModal .btn-login-cancel:hover,
#cwStageViewNotesModal .btn-login-cancel:hover,
#cwSanctionUploadModal .btn-login-cancel:hover{background:#f1f5f9;border-color:#94a3b8;color:#0f172a}
#cwBankLoginIdModal .btn-login-save,
#cwStageQueryModal .btn-login-save,
#cwStageAddNoteModal .btn-login-save,
#cwSanctionUploadModal .btn-login-save{
    border:0;background:#0d9488;color:#fff;box-shadow:0 6px 14px rgba(13,148,136,.28);
}
#cwBankLoginIdModal .btn-login-save:hover,
#cwStageQueryModal .btn-login-save:hover,
#cwStageAddNoteModal .btn-login-save:hover,
#cwSanctionUploadModal .btn-login-save:hover{background:#0f766e;color:#fff}
#cwBankLoginIdModal .btn-login-save i,
#cwStageQueryModal .btn-login-save i,
#cwStageAddNoteModal .btn-login-save i,
#cwSanctionUploadModal .btn-login-save i{font-size:1rem}
#cwStageViewNotesModal .cw-stage-notes-list{display:flex;flex-direction:column;gap:8px}
#cwStageViewNotesModal .cw-stage-note-card{
    padding:.7rem .8rem;border-radius:10px;border:1px solid #e2e8f0;background:#f8fafc;
}
#cwStageViewNotesModal .cw-stage-note-card .t{font-size:.86rem;font-weight:600;color:#0f172a;line-height:1.4;white-space:pre-wrap}
#cwStageViewNotesModal .cw-stage-note-card .m{margin-top:.35rem;font-size:.72rem;color:#64748b;font-weight:600}
#cwStageViewNotesModal .cw-stage-notes-empty{font-size:.86rem;color:#94a3b8;font-weight:600;padding:.5rem 0}
#cwSanctionUploadModal .cw-existing-file{
    display:none;margin-bottom:.75rem;padding:.45rem .65rem;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;
    font-size:.78rem;font-weight:600;color:#475569;
}
#cwSanctionUploadModal .cw-existing-file.is-visible{display:block}
</style>
<div class="modal fade" id="cwBankLoginIdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="cwBankLoginIdForm" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title">Bank Login ID</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="cw-login-lender" id="cwBankLoginIdLender"><i class="bi bi-bank2"></i> <span>—</span></div>
                <label class="form-label" for="cwBankLoginIdInput">Bank Login ID <span class="text-danger">*</span></label>
                <input type="text" name="application_ref" id="cwBankLoginIdInput" class="form-control" required maxlength="100" placeholder="Enter bank login / application ID" autocomplete="off">
                <div class="form-text">ID issued by the bank when this lender application is logged in.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-login-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-login-save"><i class="bi bi-check2"></i> Save Login ID</button>
            </div>
        </form>
    </div>
</div>

{{-- Stage query note (Legal / Technical / Credit) — optional --}}
<div class="modal fade" id="cwStageQueryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="cwStageQueryForm" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            @method('PATCH')
            <input type="hidden" name="stage" id="cwStageQueryStage" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="cwStageQueryTitle">Add Query</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="cw-login-lender" id="cwStageQueryLender"><i class="bi bi-bank2"></i> <span>—</span></div>
                <label class="form-label" for="cwStageQueryNote">Query note <span class="text-muted fw-semibold">(optional)</span></label>
                <textarea name="note" id="cwStageQueryNote" class="form-control" maxlength="2000" rows="5" placeholder="Enter query / note if needed"></textarea>
                <div class="form-text">Optional. You can mark this stage Completed without adding a query.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-login-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-login-save"><i class="bi bi-check2"></i> Save Query</button>
            </div>
        </form>
    </div>
</div>

{{-- Add stage query (multiple) --}}
<div class="modal fade" id="cwStageAddNoteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="cwStageAddNoteForm" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            @method('PATCH')
            <input type="hidden" name="stage" id="cwStageAddNoteStage" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="cwStageAddNoteTitle">Add Query</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="cw-login-lender" id="cwStageAddNoteLender"><i class="bi bi-bank2"></i> <span>—</span></div>
                <label class="form-label" for="cwStageAddNoteText">Query <span class="text-danger">*</span></label>
                <textarea name="remark" id="cwStageAddNoteText" class="form-control" maxlength="2000" rows="4" required placeholder="Enter query"></textarea>
                <div class="form-text">Each save adds another query. View all from the chat icon beside Add query.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-login-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-login-save"><i class="bi bi-plus-lg"></i> Add Query</button>
            </div>
        </form>
    </div>
</div>

{{-- Sanction stage file upload (file mandatory, note optional) --}}
<div class="modal fade" id="cwSanctionUploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="cwSanctionUploadForm" enctype="multipart/form-data" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Sanction Document</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                @php
                    $sanctionRequestedDisp = \App\Helpers\MoneyFormatter::formatIndian($case->loan_amount, 2);
                @endphp
                <div class="cw-login-lender" id="cwSanctionUploadLender"><i class="bi bi-bank2"></i> <span>—</span></div>
                <div class="cw-sanction-requested" id="cwSanctionRequestedAmount">
                    <span class="cw-sanction-requested-label">Requested Amount</span>
                    <span class="cw-sanction-requested-value">{{ $sanctionRequestedDisp !== '' ? '₹ '.$sanctionRequestedDisp : '—' }}</span>
                </div>
                <div class="cw-existing-file" id="cwSanctionExistingFile"></div>
                <label class="form-label" for="cwSanctionUploadAmount">Sanctioned amount <span class="text-danger">*</span></label>
                <input type="text" name="sanction_amount" id="cwSanctionUploadAmount"
                       class="form-control js-decimal" data-decimals="2" required
                       inputmode="decimal" autocomplete="off" placeholder="Enter sanctioned amount">
                <div class="form-text mb-3">Amount approved / sanctioned by the bank.</div>
                <label class="form-label" for="cwSanctionUploadFile">Sanction file <span class="text-danger" id="cwSanctionFileRequiredMark">*</span></label>
                <input type="file" name="file" id="cwSanctionUploadFile" class="form-control" required accept=".pdf,.jpg,.jpeg,.png,.webp">
                <div class="form-text mb-3" id="cwSanctionFileHelp">PDF or image, max 10 MB. Required before marking Sanction completed.</div>
                <label class="form-label" for="cwSanctionUploadNote">Note <span class="text-muted fw-semibold">(optional)</span></label>
                <textarea name="note" id="cwSanctionUploadNote" class="form-control" maxlength="2000" rows="3" placeholder="Optional note"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-login-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-login-save"><i class="bi bi-upload"></i> Save File</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- View stage notes (available for all viewers) --}}
<div class="modal fade" id="cwStageViewNotesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cwStageViewNotesTitle">Notes</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="cw-login-lender" id="cwStageViewNotesLender"><i class="bi bi-bank2"></i> <span>—</span></div>
                <div id="cwStageViewNotesList" class="cw-stage-notes-list"></div>
                <div id="cwStageViewNotesEmpty" class="cw-stage-notes-empty" hidden>No queries yet.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-login-cancel" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<style>
#cwStageViewNotesModal .modal-content{border:0;border-radius:16px;overflow:hidden;box-shadow:0 20px 48px rgba(15,23,42,.18)}
#cwStageViewNotesModal .modal-header{display:flex;align-items:center;gap:10px;padding:1rem 1.15rem;border-bottom:1px solid #eef2f7;background:#fff}
#cwStageViewNotesModal .modal-title{margin:0;font-size:1.05rem;font-weight:700;color:#0f172a}
#cwStageViewNotesModal .modal-close{margin-left:auto;width:34px;height:34px;border:0;border-radius:10px;background:#f1f5f9;color:#64748b;display:inline-flex;align-items:center;justify-content:center}
#cwStageViewNotesModal .modal-body{padding:1.1rem 1.15rem 1rem;background:#fff}
#cwStageViewNotesModal .cw-login-lender{display:inline-flex;align-items:center;gap:6px;margin-bottom:.75rem;padding:.35rem .65rem;border-radius:999px;background:#ecfeff;border:1px solid #a5f3fc;color:#0e7490;font-size:.78rem;font-weight:700}
#cwStageViewNotesModal .modal-footer{display:flex;justify-content:flex-end;align-items:center;gap:10px;padding:.9rem 1.15rem;border-top:1px solid #eef2f7;background:#f8fafc}
#cwStageViewNotesModal .btn-login-cancel{height:42px;padding:0 16px;border-radius:10px;font-size:.86rem;font-weight:700;border:1px solid #cbd5e1;background:#fff;color:#475569}
#cwStageViewNotesModal .cw-stage-notes-list{display:flex;flex-direction:column;gap:8px}
#cwStageViewNotesModal .cw-stage-note-card{padding:.7rem .8rem;border-radius:10px;border:1px solid #e2e8f0;background:#f8fafc}
#cwStageViewNotesModal .cw-stage-note-card .t{font-size:.86rem;font-weight:600;color:#0f172a;line-height:1.4;white-space:pre-wrap}
#cwStageViewNotesModal .cw-stage-note-card .m{margin-top:.35rem;font-size:.72rem;color:#64748b;font-weight:600}
#cwStageViewNotesModal .cw-stage-notes-empty{font-size:.86rem;color:#94a3b8;font-weight:600;padding:.5rem 0}
</style>

{{-- Sanction file preview (large viewer popup) --}}
<style>
#cwSanctionPreviewModal .modal-dialog{
    width:96vw !important;
    max-width:96vw !important;
    height:94vh !important;
    margin:3vh auto !important;
}
#cwSanctionPreviewModal .modal-content{
    border:0;border-radius:14px;overflow:hidden;
    box-shadow:0 24px 56px rgba(15,23,42,.28);
    height:94vh !important;
    display:flex;flex-direction:column;
}
#cwSanctionPreviewModal .modal-header{
    display:flex;align-items:center;gap:10px;padding:.85rem 1.1rem;
    border-bottom:1px solid #eef2f7;background:#fff;flex:0 0 auto;
}
#cwSanctionPreviewModal .modal-title{
    margin:0;font-size:1rem;font-weight:700;color:#0f172a;
    min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
}
#cwSanctionPreviewModal .modal-close{
    margin-left:auto;width:34px;height:34px;border:0;border-radius:10px;background:#f1f5f9;color:#64748b;
    display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;
}
#cwSanctionPreviewModal .modal-close:hover{background:#e2e8f0;color:#0f172a}
#cwSanctionPreviewModal .modal-body{
    padding:0;background:#111827;flex:1 1 auto;min-height:0;
    display:flex;align-items:stretch;justify-content:center;overflow:hidden;
}
#cwSanctionPreviewModal .cw-preview-frame,
#cwSanctionPreviewModal .cw-preview-img{
    width:100%;height:100%;border:0;background:#fff;display:block;
}
#cwSanctionPreviewModal .cw-preview-img{object-fit:contain;padding:16px;background:#111827}
#cwSanctionPreviewModal .cw-preview-empty{
    margin:auto;color:#94a3b8;font-size:.9rem;font-weight:600;padding:2rem;text-align:center;
}
#cwSanctionPreviewModal .modal-footer{
    display:flex;justify-content:flex-end;align-items:center;gap:10px;flex-wrap:wrap;
    padding:.8rem 1.1rem;border-top:1px solid #eef2f7;background:#f8fafc;flex:0 0 auto;
}
#cwSanctionPreviewModal .btn-preview-action{
    height:40px;padding:0 14px;border-radius:10px;font-size:.84rem;font-weight:700;
    display:inline-flex;align-items:center;justify-content:center;gap:6px;cursor:pointer;white-space:nowrap;text-decoration:none;
}
#cwSanctionPreviewModal .btn-preview-close{border:1px solid #cbd5e1;background:#fff;color:#475569}
#cwSanctionPreviewModal .btn-preview-close:hover{background:#f1f5f9;border-color:#94a3b8;color:#0f172a}
#cwSanctionPreviewModal .btn-preview-print{border:1px solid #bfdbfe;background:#eff6ff;color:#1d4ed8}
#cwSanctionPreviewModal .btn-preview-print:hover{background:#dbeafe;color:#1e40af}
#cwSanctionPreviewModal .btn-preview-download{border:0;background:#0d9488;color:#fff;box-shadow:0 6px 14px rgba(13,148,136,.28)}
#cwSanctionPreviewModal .btn-preview-download:hover{background:#0f766e;color:#fff}
@media (max-width:767.98px){
    #cwSanctionPreviewModal .modal-dialog,
    #cwSanctionPreviewModal .modal-content{width:100vw !important;max-width:100vw !important;height:100vh !important;margin:0 !important;border-radius:0}
}
</style>
<div class="modal fade" id="cwSanctionPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cwSanctionPreviewTitle">Sanction file</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body" id="cwSanctionPreviewBody">
                <div class="cw-preview-empty">Loading preview…</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-preview-action btn-preview-close" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn-preview-action btn-preview-print" id="cwSanctionPreviewPrint"><i class="bi bi-printer"></i> Print</button>
                <a href="#" class="btn-preview-action btn-preview-download" id="cwSanctionPreviewDownload" download><i class="bi bi-download"></i> Download</a>
            </div>
        </div>
    </div>
</div>

{{-- Add Document (checklist item, no file) --}}
<style>
#cwAddDocModal .cw-add-doc-meta{
    display:flex;flex-wrap:wrap;gap:8px 14px;margin:0 0 1rem;padding:.7rem .85rem;
    border-radius:10px;background:#f8fafc;border:1px solid #eef2f7;
}
#cwAddDocModal .cw-add-doc-meta .item{min-width:0}
#cwAddDocModal .cw-add-doc-meta .k{
    display:block;font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.03em;color:#94a3b8;margin-bottom:2px;
}
#cwAddDocModal .cw-add-doc-meta .v{
    font-size:.84rem;font-weight:700;color:#0f172a;line-height:1.25;
}
#cwAddDocModal .cw-add-doc-grid{
    display:grid;grid-template-columns:minmax(0,1.4fr) minmax(140px,.7fr);gap:12px;align-items:end;
}
#cwAddDocModal .cw-add-doc-grid .full{grid-column:1 / -1}
#cwAddDocModal .cw-req-row{
    display:flex;align-items:center;justify-content:space-between;gap:12px;
    margin:0;padding:.85rem .9rem;border-radius:10px;border:1px solid #e2e8f0;background:#fff;
}
#cwAddDocModal .cw-req-row .txt{min-width:0}
#cwAddDocModal .cw-req-row .ttl{display:block;font-size:.84rem;font-weight:700;color:#0f172a}
#cwAddDocModal .cw-req-row .sub{display:block;font-size:.72rem;color:#64748b;margin-top:2px}
#cwAddDocModal .cw-docs-switch{
    display:inline-flex;align-items:center;gap:8px;margin:0;cursor:pointer;user-select:none;flex-shrink:0;
}
#cwAddDocModal .cw-docs-switch input{position:absolute;opacity:0;width:0;height:0;pointer-events:none}
#cwAddDocModal .cw-docs-switch .track{
    position:relative;width:40px;height:22px;border-radius:999px;background:#cbd5e1;flex-shrink:0;transition:background .15s ease;
}
#cwAddDocModal .cw-docs-switch .track::after{
    content:"";position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;
    background:#fff;box-shadow:0 1px 2px rgba(15,23,42,.2);transition:transform .15s ease;
}
#cwAddDocModal .cw-docs-switch input:checked + .track{background:#0d9488}
#cwAddDocModal .cw-docs-switch input:checked + .track::after{transform:translateX(18px)}
#cwAddDocModal .cw-docs-switch .lbl{font-size:.78rem;font-weight:700;color:#64748b;min-width:1.75rem}
#cwAddDocModal .cw-docs-switch input:checked ~ .lbl{color:#0f766e}
#cwAddDocModal .modal-footer{
    display:flex;justify-content:flex-end;align-items:center;
    padding:.85rem 1.1rem;border-top:1px solid #eef2f7;background:#fafbfc;
}
#cwAddDocModal .cw-add-doc-actions{
    display:inline-grid;grid-template-columns:1fr 1fr;gap:10px;margin-left:auto;
}
#cwAddDocModal .btn-add-cancel,
#cwAddDocModal .btn-add-submit{
    height:40px;padding:0 14px;border-radius:10px;font-size:.88rem;font-weight:700;
    display:inline-flex;align-items:center;justify-content:center;gap:6px;cursor:pointer;
    width:100%;box-sizing:border-box;white-space:nowrap;
}
#cwAddDocModal .btn-add-cancel{
    border:1px solid #cbd5e1;background:#fff;color:#475569;
}
#cwAddDocModal .btn-add-cancel:hover{background:#f8fafc;border-color:#94a3b8;color:#0f172a}
#cwAddDocModal .btn-add-submit{
    border:1px solid transparent;background:var(--theme-primary,#0d9488);color:#fff;
    box-shadow:0 6px 14px rgba(13,148,136,.25);
}
#cwAddDocModal .btn-add-submit:hover{
    background:var(--theme-primary-hover,#0f766e);color:#fff;
}
@media (max-width:575.98px){
    #cwAddDocModal .cw-add-doc-grid{grid-template-columns:1fr}
    #cwAddDocModal .cw-add-doc-actions{display:grid;width:100%;margin-left:0}
}
</style>
<div class="modal fade" id="cwAddDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('goal.cases.documents.store', $case) }}" class="modal-content js-cw-ajax-save" id="cwAddDocForm" data-no-loader data-ajax-reload="1">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-file-earmark-plus me-1"></i> Add document</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="cw-add-doc-meta">
                    <div class="item">
                        <span class="k">Case</span>
                        <span class="v">{{ $case->case_no }}</span>
                    </div>
                    <div class="item" style="flex:1">
                        <span class="k">Customer</span>
                        <span class="v">{{ $case->customer_name ?: '—' }}</span>
                    </div>
                    @if($case->product)
                        <div class="item">
                            <span class="k">Product</span>
                            <span class="v">{{ $case->product }}</span>
                        </div>
                    @endif
                </div>

                <div class="cw-add-doc-grid">
                    <div>
                        <label class="form-label" for="cwAddDocLabel">Document name <span class="text-danger">*</span></label>
                        <input type="text" name="label" id="cwAddDocLabel" class="form-control" required maxlength="120"
                               placeholder="e.g. PAN Card, Aadhaar, Bank Statement" autocomplete="off">
                    </div>
                    <div>
                        <label class="form-label" for="cwAddDocParty">Party</label>
                        <select name="party" id="cwAddDocParty" class="form-select">
                            <option value="Applicant">Applicant</option>
                            <option value="Co-Applicant">Co-Applicant</option>
                        </select>
                    </div>
                    <div class="full">
                        <div class="cw-req-row">
                            <div class="txt">
                                <span class="ttl">Required for this case</span>
                                <span class="sub">Turn on if this must be verified before Ready for Login</span>
                            </div>
                            <label class="cw-docs-switch" for="cwAddDocRequired">
                                <input type="checkbox" name="mandatory" value="1" id="cwAddDocRequired">
                                <span class="track" aria-hidden="true"></span>
                                <span class="lbl" id="cwAddDocReqLbl">No</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <div class="cw-add-doc-actions">
                    <button type="button" class="btn-add-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-add-submit"><i class="bi bi-plus-lg"></i> Add document</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Reject Document --}}
<div class="modal fade" id="cwRejectDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('goal.cases.documents.verify', $case) }}" class="modal-content js-cw-ajax-save" id="cwRejectDocForm" data-no-loader data-ajax-reload="1">
            @csrf
            <input type="hidden" name="key" id="cwRejectDocKey">
            <input type="hidden" name="party" id="cwRejectDocParty" value="Applicant">
            <input type="hidden" name="action" value="Rejected">
            <div class="modal-header">
                <h5 class="modal-title">Reject Document</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Rejection reason <span class="text-danger">*</span></label>
                <textarea name="rejection_reason" class="form-control" rows="3" required maxlength="500"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-primary-cw" style="background:#dc2626">Reject</button>
            </div>
        </form>
    </div>
</div>

{{-- Add Query --}}
<div class="modal fade" id="cwAddQueryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="" id="cwAddQueryForm" enctype="multipart/form-data" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Add Bank Query</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Lender Application</label>
                    <select name="application_id" id="cwQueryAppSelect" class="form-select" required>
                        @foreach($case->bankApplications as $ba)
                            <option value="{{ $ba->id }}" data-action="{{ route('goal.bank-applications.queries.store', $ba) }}">
                                {{ $ba->lender_name }} — {{ $ba->application_ref ?: ('#'.$ba->id) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Query Details <span class="text-danger">*</span></label>
                    <textarea name="details" class="form-control" rows="3" required maxlength="2000"></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Responsible Employee</label>
                        <select name="responsible_user_id" class="form-select" required>
                            <option value="{{ $case->owner_id }}">{{ $case->owner?->name ?? 'Owner' }}</option>
                            @foreach(($reassignUsers ?? collect()) as $u)
                                @if((int)$u->id !== (int)$case->owner_id)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Due Date</label>
                        <input type="date" name="due_at" class="form-control" required value="{{ now()->addDays(4)->toDateString() }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Attachment</label>
                        <input type="file" name="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="blocks_processing" value="1" id="cwBlocksProc" checked>
                            <label class="form-check-label" for="cwBlocksProc">Blocks progression to Processing</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-primary-cw">Save Query</button>
            </div>
        </form>
    </div>
</div>

{{-- Resolve Query --}}
<div class="modal fade" id="cwResolveQueryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="" id="cwResolveQueryForm" enctype="multipart/form-data" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Resolve Bank Query</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Resolution Remarks <span class="text-danger">*</span></label>
                    <textarea name="resolution_remarks" class="form-control" rows="3" required maxlength="2000"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Resolution Evidence</label>
                    <input type="file" name="evidence" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="mark_non_blocking" value="1" id="cwNonBlock">
                    <label class="form-check-label" for="cwNonBlock">Mark as no longer blocking</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-primary-cw">Resolve</button>
            </div>
        </form>
    </div>
</div>

{{-- Add Sanction --}}
<div class="modal fade" id="cwAddSanctionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="" id="cwAddSanctionForm" enctype="multipart/form-data" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Record Sanction</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Lender Application</label>
                    <select name="application_id" id="cwSanctionAppSelect" class="form-select" required>
                        @foreach($case->bankApplications as $ba)
                            <option value="{{ $ba->id }}" data-action="{{ route('goal.bank-applications.sanctions.store', $ba) }}">
                                {{ $ba->lender_name }} — {{ $ba->application_ref ?: ('#'.$ba->id) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Sanctioned Amount <span class="text-danger">*</span></label>
                        <input type="text" name="sanction_amount" class="form-control js-decimal" data-decimals="2"
                               required inputmode="decimal" autocomplete="off" placeholder="0.00">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sanction Date</label>
                        <input type="date" name="sanction_date" class="form-control" required value="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Validity</label>
                        <input type="date" name="validity_until" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Terms</label>
                        <textarea name="terms" class="form-control" rows="2" maxlength="2000"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Change Reason (for revisions)</label>
                        <input type="text" name="change_reason" class="form-control" maxlength="500">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Supporting Evidence <span class="text-danger">*</span></label>
                        <input type="file" name="evidence" class="form-control" required accept=".pdf,.jpg,.jpeg,.png,.webp">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-primary-cw">Save Sanction</button>
            </div>
        </form>
    </div>
</div>

{{-- Add Disbursement --}}
<div class="modal fade" id="cwAddDisbModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('goal.cases.disbursements.store', $case) }}" enctype="multipart/form-data" class="modal-content js-cw-ajax-save" data-no-loader data-ajax-reload="1">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Record Disbursement</h5>
                <button type="button" class="modal-close" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Lender Application</label>
                        <select name="goal_bank_application_id" class="form-select">
                            <option value="">—</option>
                            @foreach($case->bankApplications as $ba)
                                <option value="{{ $ba->id }}">{{ $ba->lender_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Sanction</label>
                        <select name="goal_sanction_id" class="form-select">
                            <option value="">Active sanction</option>
                            @foreach($case->sanctions->where('status', 'Active') as $s)
                                <option value="{{ $s->id }}">Rev {{ $s->revision }} — ₹ {{ number_format((float)$s->sanction_amount, 0) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" class="form-control" required min="0.01">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Date</label>
                        <input type="date" name="disbursed_on" class="form-control" required value="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Lender Reference</label>
                        <input type="text" name="bank_reference" class="form-control" required maxlength="100">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <input type="text" name="evidence_note" class="form-control" maxlength="500">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Supporting Evidence <span class="text-danger">*</span></label>
                        <input type="file" name="evidence" class="form-control" required accept=".pdf,.jpg,.jpeg,.png,.webp">
                    </div>
                </div>
                <div class="hint">Saved as Pending Verification. Revenue is recognized only after an authorized reviewer verifies.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-primary-cw">Save Disbursement</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
(function () {
    var rejectModal = document.getElementById('cwRejectDocModal');
    if (rejectModal) {
        rejectModal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            if (!btn) return;
            document.getElementById('cwRejectDocKey').value = btn.getAttribute('data-doc-key') || '';
            document.getElementById('cwRejectDocParty').value = btn.getAttribute('data-doc-party') || 'Applicant';
        });
    }

    var addDocModal = document.getElementById('cwAddDocModal');
    var addDocReq = document.getElementById('cwAddDocRequired');
    var addDocReqLbl = document.getElementById('cwAddDocReqLbl');
    function syncAddDocReqLabel() {
        if (!addDocReqLbl || !addDocReq) return;
        addDocReqLbl.textContent = addDocReq.checked ? 'Yes' : 'No';
    }
    if (addDocReq) {
        addDocReq.addEventListener('change', syncAddDocReqLabel);
        syncAddDocReqLabel();
    }
    if (addDocModal) {
        addDocModal.addEventListener('show.bs.modal', function () {
            var form = document.getElementById('cwAddDocForm');
            if (form) form.reset();
            if (addDocReq) addDocReq.checked = false;
            syncAddDocReqLabel();
            var label = document.getElementById('cwAddDocLabel');
            if (label) setTimeout(function () { label.focus(); }, 200);
        });
    }

    function bindAppSelect(selectId, formId) {
        var sel = document.getElementById(selectId);
        var form = document.getElementById(formId);
        if (!sel || !form) return;
        var sync = function () {
            var opt = sel.options[sel.selectedIndex];
            if (opt && opt.getAttribute('data-action')) form.action = opt.getAttribute('data-action');
        };
        sel.addEventListener('change', sync);
        sync();
    }
    bindAppSelect('cwQueryAppSelect', 'cwAddQueryForm');
    bindAppSelect('cwSanctionAppSelect', 'cwAddSanctionForm');

    var resolveModal = document.getElementById('cwResolveQueryModal');
    if (resolveModal) {
        resolveModal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            var form = document.getElementById('cwResolveQueryForm');
            if (btn && form) form.action = btn.getAttribute('data-query-action') || '';
        });
    }

    function applyLenderAppId(appId) {
        if (!appId) return;
        ['cwQueryAppSelect', 'cwSanctionAppSelect'].forEach(function (id) {
            var sel = document.getElementById(id);
            if (!sel) return;
            sel.value = String(appId);
            sel.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    document.querySelectorAll('[data-bs-target="#cwAddQueryModal"], [data-bs-target="#cwAddSanctionModal"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyLenderAppId(btn.getAttribute('data-app-id'));
        });
    });

    ['cwAddQueryModal', 'cwAddSanctionModal'].forEach(function (id) {
        var modal = document.getElementById(id);
        if (!modal) return;
        modal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            if (btn) applyLenderAppId(btn.getAttribute('data-app-id'));
        });
    });

    var loginIdModal = document.getElementById('cwBankLoginIdModal');
    if (loginIdModal) {
        loginIdModal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            if (!btn) return;
            var form = document.getElementById('cwBankLoginIdForm');
            var input = document.getElementById('cwBankLoginIdInput');
            var lenderEl = document.getElementById('cwBankLoginIdLender');
            var action = btn.getAttribute('data-login-id-action') || '';
            var current = btn.getAttribute('data-login-id') || '';
            var lender = btn.getAttribute('data-lender-name') || 'Lender application';
            if (form) form.action = action;
            if (input) input.value = current;
            if (lenderEl) {
                var nameSpan = lenderEl.querySelector('span');
                if (nameSpan) nameSpan.textContent = lender;
                else lenderEl.textContent = lender;
            }
            setTimeout(function () { if (input) input.focus(); }, 180);
        });
    }

    var stageQueryModal = document.getElementById('cwStageQueryModal');
    if (stageQueryModal) {
        stageQueryModal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            if (!btn) return;
            var form = document.getElementById('cwStageQueryForm');
            var note = document.getElementById('cwStageQueryNote');
            var stageInput = document.getElementById('cwStageQueryStage');
            var title = document.getElementById('cwStageQueryTitle');
            var lenderEl = document.getElementById('cwStageQueryLender');
            var action = btn.getAttribute('data-stage-note-action') || '';
            var stage = btn.getAttribute('data-stage') || '';
            var stageLabel = btn.getAttribute('data-stage-label') || 'Stage';
            var lender = btn.getAttribute('data-lender-name') || 'Lender application';
            var currentNote = btn.getAttribute('data-note') || '';
            var readonly = btn.getAttribute('data-readonly') === '1';
            var saveBtn = form ? form.querySelector('.btn-login-save') : null;
            if (form) form.action = action;
            if (stageInput) stageInput.value = stage;
            if (note) {
                note.value = currentNote;
                note.readOnly = readonly;
            }
            if (title) {
                if (readonly) title.textContent = 'View ' + stageLabel + ' Query';
                else title.textContent = (currentNote ? 'Edit' : 'Add') + ' ' + stageLabel + ' Query';
            }
            if (saveBtn) saveBtn.style.display = readonly ? 'none' : '';
            if (lenderEl) {
                var nameSpan = lenderEl.querySelector('span');
                if (nameSpan) nameSpan.textContent = lender;
                else lenderEl.textContent = lender;
            }
            setTimeout(function () { if (note && !readonly) note.focus(); }, 180);
        });
    }

    var stageAddNoteModal = document.getElementById('cwStageAddNoteModal');
    if (stageAddNoteModal) {
        stageAddNoteModal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            if (!btn) return;
            var form = document.getElementById('cwStageAddNoteForm');
            var text = document.getElementById('cwStageAddNoteText');
            var stageInput = document.getElementById('cwStageAddNoteStage');
            var title = document.getElementById('cwStageAddNoteTitle');
            var lenderEl = document.getElementById('cwStageAddNoteLender');
            var action = btn.getAttribute('data-stage-note-action') || '';
            var stage = btn.getAttribute('data-stage') || '';
            var stageLabel = btn.getAttribute('data-stage-label') || 'Stage';
            var lender = btn.getAttribute('data-lender-name') || 'Lender application';
            if (form) form.action = action;
            if (stageInput) stageInput.value = stage;
            if (text) text.value = '';
            if (title) title.textContent = 'Add ' + stageLabel + ' Query';
            if (lenderEl) {
                var nameSpan = lenderEl.querySelector('span');
                if (nameSpan) nameSpan.textContent = lender;
                else lenderEl.textContent = lender;
            }
            setTimeout(function () { if (text) text.focus(); }, 180);
        });
    }

    var stageViewNotesModal = document.getElementById('cwStageViewNotesModal');
    if (stageViewNotesModal) {
        stageViewNotesModal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            if (!btn) return;
            var title = document.getElementById('cwStageViewNotesTitle');
            var lenderEl = document.getElementById('cwStageViewNotesLender');
            var list = document.getElementById('cwStageViewNotesList');
            var empty = document.getElementById('cwStageViewNotesEmpty');
            var stageLabel = btn.getAttribute('data-stage-label') || 'Stage';
            var lender = btn.getAttribute('data-lender-name') || 'Lender application';
            var notesTitle = btn.getAttribute('data-notes-title') || 'Notes';
            var notesRaw = btn.getAttribute('data-notes') || '[]';
            var notes = [];
            try { notes = JSON.parse(notesRaw); } catch (err) { notes = []; }
            if (!Array.isArray(notes)) notes = [];
            if (title) title.textContent = stageLabel + ' ' + notesTitle;
            if (lenderEl) {
                var nameSpan = lenderEl.querySelector('span');
                if (nameSpan) nameSpan.textContent = lender;
                else lenderEl.textContent = lender;
            }
            if (list) {
                list.innerHTML = '';
                notes.forEach(function (item) {
                    var text = (item && (item.text || item.note || item.remark)) ? String(item.text || item.note || item.remark) : '';
                    if (!text) return;
                    var meta = [];
                    if (item && item.by_name) meta.push(String(item.by_name));
                    if (item && item.at) meta.push(String(item.at));
                    var card = document.createElement('div');
                    card.className = 'cw-stage-note-card';
                    card.innerHTML = '<div class="t"></div>' + (meta.length ? '<div class="m"></div>' : '');
                    card.querySelector('.t').textContent = text;
                    if (meta.length) card.querySelector('.m').textContent = meta.join(' · ');
                    list.appendChild(card);
                });
            }
            var hasNotes = list && list.children.length > 0;
            if (empty) empty.hidden = !!hasNotes;
            if (list) list.hidden = !hasNotes;
        });
    }

    var sanctionUploadModal = document.getElementById('cwSanctionUploadModal');
    if (sanctionUploadModal) {
        sanctionUploadModal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            if (!btn) return;
            var form = document.getElementById('cwSanctionUploadForm');
            var fileInput = document.getElementById('cwSanctionUploadFile');
            var amountInput = document.getElementById('cwSanctionUploadAmount');
            var note = document.getElementById('cwSanctionUploadNote');
            var lenderEl = document.getElementById('cwSanctionUploadLender');
            var existing = document.getElementById('cwSanctionExistingFile');
            var fileReqMark = document.getElementById('cwSanctionFileRequiredMark');
            var fileHelp = document.getElementById('cwSanctionFileHelp');
            var action = btn.getAttribute('data-sanction-upload-action') || '';
            var lender = btn.getAttribute('data-lender-name') || 'Lender application';
            var currentNote = btn.getAttribute('data-note') || '';
            var fileName = btn.getAttribute('data-file-name') || '';
            var hasFile = btn.getAttribute('data-has-file') === '1';
            var currentAmount = btn.getAttribute('data-sanction-amount') || '';
            if (form) form.action = action;
            if (fileInput) {
                fileInput.value = '';
                fileInput.required = !hasFile;
            }
            if (fileReqMark) fileReqMark.style.display = hasFile ? 'none' : '';
            if (fileHelp) {
                fileHelp.textContent = hasFile
                    ? 'Leave empty to keep the current file, or choose a new file to replace it.'
                    : 'PDF or image, max 10 MB. Required before marking Sanction completed.';
            }
            if (amountInput) {
                var amtNum = parseFloat(String(currentAmount).replace(/[^\d.\-]/g, ''));
                if (isFinite(amtNum) && window.DecimalInput && typeof window.DecimalInput.formatIndian === 'function') {
                    amountInput.value = window.DecimalInput.formatIndian(String(amtNum), 2, { forceDecimals: true });
                } else if (isFinite(amtNum)) {
                    try {
                        amountInput.value = amtNum.toLocaleString('en-IN', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    } catch (err) {
                        amountInput.value = String(amtNum);
                    }
                } else {
                    amountInput.value = currentAmount || '';
                }
            }
            if (note) note.value = currentNote;
            if (existing) {
                if (fileName) {
                    existing.textContent = 'Current file: ' + fileName;
                    existing.classList.add('is-visible');
                } else {
                    existing.textContent = '';
                    existing.classList.remove('is-visible');
                }
            }
            if (lenderEl) {
                var nameSpan = lenderEl.querySelector('span');
                if (nameSpan) nameSpan.textContent = lender;
                else lenderEl.textContent = lender;
            }
            setTimeout(function () {
                if (window.DecimalInput && typeof window.DecimalInput.init === 'function') {
                    window.DecimalInput.init(sanctionUploadModal);
                }
                if (amountInput) amountInput.focus();
            }, 180);
        });
    }

    var sanctionPreviewModal = document.getElementById('cwSanctionPreviewModal');
    if (sanctionPreviewModal) {
        var previewBody = document.getElementById('cwSanctionPreviewBody');
        var previewTitle = document.getElementById('cwSanctionPreviewTitle');
        var previewDownload = document.getElementById('cwSanctionPreviewDownload');
        var previewPrint = document.getElementById('cwSanctionPreviewPrint');
        var previewFileUrl = '';

        function isImageName(name) {
            return /\.(png|jpe?g|webp|gif)$/i.test(name || '');
        }

        sanctionPreviewModal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            if (!btn) return;
            var fileUrl = btn.getAttribute('data-file-url') || '';
            var downloadUrl = btn.getAttribute('data-download-url') || fileUrl;
            var fileName = btn.getAttribute('data-file-name') || 'Sanction file';
            previewFileUrl = fileUrl;
            if (previewTitle) previewTitle.textContent = fileName;
            if (previewDownload) previewDownload.href = downloadUrl;
            if (!previewBody) return;

            if (!fileUrl) {
                previewBody.innerHTML = '<div class="cw-preview-empty">File not available.</div>';
                return;
            }

            if (isImageName(fileName)) {
                previewBody.innerHTML = '<img class="cw-preview-img" alt="' + fileName.replace(/"/g, '&quot;') + '" src="' + fileUrl + '">';
            } else {
                previewBody.innerHTML = '<iframe class="cw-preview-frame" title="' + fileName.replace(/"/g, '&quot;') + '" src="' + fileUrl + '#toolbar=1"></iframe>';
            }
        });

        sanctionPreviewModal.addEventListener('hidden.bs.modal', function () {
            previewFileUrl = '';
            if (previewBody) previewBody.innerHTML = '<div class="cw-preview-empty">Loading preview…</div>';
            if (previewDownload) previewDownload.href = '#';
        });

        if (previewPrint) {
            previewPrint.addEventListener('click', function () {
                var frame = previewBody ? previewBody.querySelector('iframe.cw-preview-frame') : null;
                var img = previewBody ? previewBody.querySelector('img.cw-preview-img') : null;
                try {
                    if (frame && frame.contentWindow) {
                        frame.contentWindow.focus();
                        frame.contentWindow.print();
                        return;
                    }
                } catch (err) {}
                if (img && img.src) {
                    var w = window.open('', '_blank');
                    if (!w) return;
                    w.document.write('<html><head><title>Print</title></head><body style="margin:0;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#fff" onload="window.print();window.close();"><img src="' + img.src + '" style="max-width:100%;height:auto"></body></html>');
                    w.document.close();
                    return;
                }
                if (previewFileUrl) {
                    var pw = window.open(previewFileUrl, '_blank');
                    if (pw) {
                        setTimeout(function () {
                            try { pw.print(); } catch (e2) {}
                        }, 700);
                    }
                }
            });
        }
    }

    document.querySelectorAll('.js-cw-stage-complete').forEach(function (cb) {
        cb.addEventListener('change', function () {
            if (!this.checked) return;
            var form = this.closest('form');
            if (form) {
                if (form.requestSubmit) form.requestSubmit();
                else form.submit();
            }
        });
    });
})();
</script>
@endpush
