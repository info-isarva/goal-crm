@extends('layouts.app')

@section('content')
<div class="container-fluid p-4">
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-bottom py-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h4 class="mb-0 fw-bold">Commercial Rates</h4>
                    <small class="text-muted">
                        Super Admin only — default Payin % and Payout % used on Disbursement Details and Branch MIS.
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

            <form method="POST" action="{{ route('goal_commercial_rates.settings.update') }}" class="mw-100" style="max-width:520px">
                @csrf
                <p class="small text-muted mb-3">
                    Enter rates as <strong>percent points</strong> (example: <code>0.35</code> means 0.35%).
                    These prefill Disbursement Details. Amounts still calculate as
                    <em>Disbursed × % ÷ 100</em>.
                </p>

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="payin_pct">Payin % <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="text"
                               class="form-control js-settings-num-only"
                               id="payin_pct"
                               name="payin_pct"
                               value="{{ old('payin_pct', $rates['payin_pct']) }}"
                               required
                               inputmode="decimal"
                               autocomplete="off"
                               placeholder="0.00">
                        <span class="input-group-text">%</span>
                    </div>
                    <div class="form-text">Config fallback: {{ $configPayin }}%</div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold" for="payout_pct">Payout % <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="text"
                               class="form-control js-settings-num-only"
                               id="payout_pct"
                               name="payout_pct"
                               value="{{ old('payout_pct', $rates['payout_pct']) }}"
                               required
                               inputmode="decimal"
                               autocomplete="off"
                               placeholder="0.00">
                        <span class="input-group-text">%</span>
                    </div>
                    <div class="form-text">Config fallback: {{ $configPayout }}%</div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save Rates</button>
                    <a href="{{ route('settings.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    document.querySelectorAll('.js-settings-num-only').forEach(function (el) {
        el.addEventListener('input', function () {
            var raw = String(el.value || '');
            var cleaned = raw.replace(/[^0-9.]/g, '');
            var parts = cleaned.split('.');
            if (parts.length > 2) cleaned = parts[0] + '.' + parts.slice(1).join('');
            if (cleaned !== raw) el.value = cleaned;
        });
    });
})();
</script>
@endsection
