{{-- Existing HL (BT Source) — lives on Customer tab --}}
@php
    $btRows = $btRows ?? [['loan_type' => '', 'loan_amt' => '', 'roi' => '', 'tenor' => '', 'emi' => '']];
    $loanTypeOpts = $loanTypeOpts ?? [
        '' => 'Select loan type',
        'Home Loan' => 'Home Loan',
        'LAP' => 'LAP',
        'Personal Loan' => 'Personal Loan',
        'Business Loan' => 'Business Loan',
        'Auto Loan' => 'Auto Loan',
        'Education Loan' => 'Education Loan',
        'Other' => 'Other',
    ];
    $canEditBt = $canEdit ?? false;
    $roBt = $canEditBt ? '' : 'readonly';
    $disBt = $canEditBt ? '' : 'disabled';
@endphp

<div class="cw-extra-section cw-existing-hl" id="cwLoans">
    <div class="cw-card-tw">
        <div class="cw-card-head cw-card-head-soft">
            <span class="cw-ico cw-ico-violet"><i class="bi bi-stack"></i></span>
            <h6 class="cw-card-title">Existing HL (BT Source)</h6>
            @if($canEditBt)
                <button type="button" class="cw-add-row-btn ms-auto" id="cwAddBtRow"><i class="bi bi-plus-lg"></i> Add Row</button>
            @endif
        </div>
        <div class="cw-reco-bt-list" id="cwBtSourceList">
            @foreach($btRows as $bi => $btRow)
                @php
                    $btRow = is_array($btRow) ? $btRow : [];
                    $btType = $btRow['loan_type'] ?? '';
                    $btTypeOpts = $loanTypeOpts;
                    if ($btType !== '' && ! array_key_exists($btType, $btTypeOpts)) {
                        $btTypeOpts[$btType] = $btType;
                    }
                @endphp
                <div class="cw-reco-bt-grid" data-bt-row>
                    <div>
                        <label class="cw-label">Loan Type</label>
                        <select class="cw-select" name="existing_loans[bt_source][{{ $bi }}][loan_type]" {{ $disBt }}>
                            @foreach($btTypeOpts as $val => $lab)
                                <option value="{{ $val }}" @selected($btType === $val)>{{ $lab }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="cw-label">Loan Amt</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                            <input type="text" inputmode="decimal" data-decimals="2" class="cw-input js-decimal"
                                   name="existing_loans[bt_source][{{ $bi }}][loan_amt]"
                                   value="{{ $btRow['loan_amt'] ?? '' }}" placeholder="Enter loan amt" {{ $roBt }}>
                        </div>
                    </div>
                    <div>
                        <label class="cw-label">ROI %</label>
                        <input class="cw-input" name="existing_loans[bt_source][{{ $bi }}][roi]"
                               value="{{ $btRow['roi'] ?? '' }}" placeholder="Enter ROI %" {{ $roBt }}>
                    </div>
                    <div>
                        <label class="cw-label">Tenor</label>
                        <input class="cw-input" name="existing_loans[bt_source][{{ $bi }}][tenor]"
                               value="{{ $btRow['tenor'] ?? '' }}" placeholder="Enter tenor" {{ $roBt }}>
                    </div>
                    <div class="cw-bt-emi-cell">
                        <label class="cw-label">EMI</label>
                        <div class="cw-bt-emi-row">
                            <div class="cw-input-group">
                                <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                                <input type="text" inputmode="decimal" data-decimals="2" class="cw-input js-decimal"
                                       name="existing_loans[bt_source][{{ $bi }}][emi]"
                                       value="{{ $btRow['emi'] ?? '' }}" placeholder="Enter EMI" {{ $roBt }}>
                            </div>
                            @if($canEditBt)
                                <button type="button" class="cw-row-remove" data-remove-bt title="Remove row"><i class="bi bi-trash3"></i></button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <template id="cwBtRowTpl">
            <div class="cw-reco-bt-grid" data-bt-row>
                <div>
                    <label class="cw-label">Loan Type</label>
                    <select class="cw-select" name="existing_loans[bt_source][__i__][loan_type]">
                        @foreach($loanTypeOpts as $val => $lab)
                            <option value="{{ $val }}">{{ $lab }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="cw-label">Loan Amt</label>
                    <div class="cw-input-group">
                        <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                        <input type="text" inputmode="decimal" data-decimals="2" class="cw-input js-decimal"
                               name="existing_loans[bt_source][__i__][loan_amt]" placeholder="Enter loan amt">
                    </div>
                </div>
                <div>
                    <label class="cw-label">ROI %</label>
                    <input class="cw-input" name="existing_loans[bt_source][__i__][roi]" placeholder="Enter ROI %">
                </div>
                <div>
                    <label class="cw-label">Tenor</label>
                    <input class="cw-input" name="existing_loans[bt_source][__i__][tenor]" placeholder="Enter tenor">
                </div>
                <div class="cw-bt-emi-cell">
                    <label class="cw-label">EMI</label>
                    <div class="cw-bt-emi-row">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                            <input type="text" inputmode="decimal" data-decimals="2" class="cw-input js-decimal"
                                   name="existing_loans[bt_source][__i__][emi]" placeholder="Enter EMI">
                        </div>
                        <button type="button" class="cw-row-remove" data-remove-bt title="Remove row"><i class="bi bi-trash3"></i></button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
