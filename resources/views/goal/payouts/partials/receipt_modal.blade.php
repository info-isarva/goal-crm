@php
    $receiptAction = $receiptAction ?? '';
@endphp
<div class="modal fade" id="payReceiptModal" tabindex="-1" aria-labelledby="payReceiptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:640px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
            <form method="POST" action="{{ $receiptAction }}" id="payReceiptForm" novalidate>
                @csrf
                <div class="modal-header border-bottom px-4 py-3" style="background:#f8fafc;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:34px;height:34px;background:#dcfce7;color:#059669;font-size:1rem;">
                            <i class="bi bi-receipt-cutoff"></i>
                        </span>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold" id="payReceiptModalLabel" style="font-size:1rem;color:#0f172a;">Record Payout Receipt</h5>
                            <div class="text-muted" style="font-size:.75rem;">Posts to payout ledger; partial receipts allowed.</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="p-3 rounded-3 mb-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted mb-1" for="payRcCase" style="font-size:.72rem;">Case Reference</label>
                                <input type="text" class="form-control form-control-sm fw-bold bg-white" id="payRcCase" readonly value="" style="border-color:#e2e8f0;color:#0f172a;">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted mb-1" for="payRcExpected" style="font-size:.72rem;">Expected Payout (₹)</label>
                                <input type="text" class="form-control form-control-sm fw-bold bg-white" id="payRcExpected" readonly value="" style="border-color:#e2e8f0;color:#065f46;">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted mb-1" for="payRcReceived" style="font-size:.72rem;">Previously Received (₹)</label>
                                <input type="text" class="form-control form-control-sm fw-bold bg-white" id="payRcReceived" readonly value="" style="border-color:#e2e8f0;color:#334155;">
                            </div>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1" for="payRcAmount" style="color:#334155;">Receipt Amount (₹) <span class="text-danger">*</span></label>
                            <input type="text" inputmode="decimal" autocomplete="off" name="amount" id="payRcAmount" class="form-control js-decimal" required placeholder="0.00" style="border-radius:8px;border-color:#cbd5e1;">
                            <div id="payRcAmountErr" class="invalid-feedback" style="font-size:.74rem;"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1" for="payRcOn" style="color:#334155;">Received On <span class="text-danger">*</span></label>
                            <input type="text" name="received_on" id="payRcOn" class="form-control js-datepicker" required placeholder="Select date" value="{{ old('received_on', now()->format('Y-m-d')) }}" style="border-radius:8px;border-color:#cbd5e1;">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1" for="payRcRef" style="color:#334155;">Tally Reference Number</label>
                            <input type="text" name="reference" id="payRcRef" class="form-control" maxlength="100" placeholder="Enter Tally ref no." value="{{ old('reference') }}" style="border-radius:8px;border-color:#cbd5e1;">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1" for="payRcDiff" style="color:#334155;">Difference Reason / Remarks</label>
                            <textarea name="difference_reason" id="payRcDiff" class="form-control" rows="2" maxlength="255" placeholder="Required when receipt is less than outstanding expected amount" style="border-radius:8px;border-color:#cbd5e1;">{{ old('difference_reason') }}</textarea>
                            <input type="hidden" name="remarks" id="payRcRemarks" value="">
                        </div>
                    </div>
                    @if($errors->has('amount') || $errors->has('received_on'))
                        <div class="alert alert-danger py-2 mt-3 mb-0 small">{{ $errors->first() }}</div>
                    @endif
                </div>
                <div class="modal-footer border-top px-4 py-3" style="background:#f8fafc;">
                    <button type="button" class="btn btn-outline-secondary px-3" style="border-radius:8px;font-weight:600;" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn px-4 text-white" style="background:#059669;border-color:#059669;border-radius:8px;font-weight:600;">
                        <i class="bi bi-check2-circle me-1"></i> Save Receipt
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('payReceiptForm');
    const amtEl = document.getElementById('payRcAmount');
    const expEl = document.getElementById('payRcExpected');
    const recEl = document.getElementById('payRcReceived');
    const errEl = document.getElementById('payRcAmountErr');
    const modalEl = document.getElementById('payReceiptModal');
    if (!form || !amtEl) return;

    function parseNum(v) {
        const n = parseFloat(String(v || '').replace(/,/g, '').trim());
        return isFinite(n) ? n : 0;
    }

    function setAmountError(msg) {
        if (msg) {
            amtEl.classList.add('is-invalid');
            if (errEl) {
                errEl.textContent = msg;
                errEl.style.display = 'block';
            }
        } else {
            amtEl.classList.remove('is-invalid');
            if (errEl) {
                errEl.textContent = '';
                errEl.style.display = '';
            }
        }
    }

    function validateAmount() {
        const raw = String(amtEl.value || '').trim();
        if (raw === '') {
            setAmountError('Receipt amount is required.');
            return false;
        }
        const val = parseNum(raw);
        if (val <= 0) {
            setAmountError('Receipt amount must be greater than 0.');
            return false;
        }
        const expected = parseNum(expEl?.value);
        const received = parseNum(recEl?.value);
        const outstanding = Math.max(0, +(expected - received).toFixed(2));
        if (outstanding > 0 && val > outstanding + 0.01) {
            setAmountError('Cannot exceed outstanding amount (₹ ' + outstanding.toLocaleString('en-IN', { maximumFractionDigits: 2 }) + ').');
            return false;
        }
        setAmountError('');
        return true;
    }

    amtEl.addEventListener('input', function () {
        let v = String(amtEl.value || '').replace(/[^0-9.]/g, '');
        const parts = v.split('.');
        if (parts.length > 2) v = parts[0] + '.' + parts.slice(1).join('');
        if (parts.length === 2 && parts[1].length > 2) v = parts[0] + '.' + parts[1].slice(0, 2);
        if (amtEl.value !== v) amtEl.value = v;
        if (amtEl.classList.contains('is-invalid') || v !== '') {
            validateAmount();
        }
    });

    form.addEventListener('submit', function (e) {
        if (!validateAmount()) {
            e.preventDefault();
            e.stopPropagation();
            amtEl.focus();
        }
    });

    if (modalEl) {
        modalEl.addEventListener('show.bs.modal', function () {
            setAmountError('');
        });
    }
});
</script>
