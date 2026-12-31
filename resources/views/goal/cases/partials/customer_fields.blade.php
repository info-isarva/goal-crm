@php
    // Always show consent checkbox; default checked like direct case create.
    $consentChecked = old('consent_recorded') !== null
        ? (bool) old('consent_recorded')
        : true;
    $reqMap = \App\Services\Goal\GoalCaseRequiredFields::map();
    $isReq = fn (string $key) => ! empty($reqMap[$key]);
    $reqMark = fn (string $key) => $isReq($key) ? ' <span class="text-red-500">*</span>' : '';
    $reqAttr = fn (string $key) => $isReq($key) ? 'required' : '';

    $relOptsBase = [
        'Self' => 'Self',
        'Spouse' => 'Spouse',
        'Father' => 'Father',
        'Mother' => 'Mother',
        'Son' => 'Son',
        'Daughter' => 'Daughter',
        'Brother' => 'Brother',
        'Sister' => 'Sister',
        'Other' => 'Other',
    ];
    $relCo = $co['relationship'] ?? '';
    $relCoOpts = ['' => 'Select'] + $relOptsBase;
    unset($relCoOpts['Self']);
    if ($relCo !== '' && ! array_key_exists($relCo, $relCoOpts)) {
        $relCoOpts[$relCo] = $relCo;
    }
    unset($relCoOpts['Other']);
    $relCoOpts['Other'] = 'Other';
    $maritalOpts = ['' => 'Select', 'Married' => 'Married', 'Single' => 'Single'];

    $empTypeOpts = ['' => 'Select', 'Salaried' => 'Salaried', 'Self Employed' => 'Self Employed', 'Business' => 'Business', 'Professional' => 'Professional', 'Other' => 'Other'];
    $empTypeApp = $emp['type_applicant'] ?? ($cd['employment_type'] ?? '');
    if ($empTypeApp !== '' && !array_key_exists($empTypeApp, $empTypeOpts)) {
        $empTypeOpts[$empTypeApp] = $empTypeApp;
    }
    $empTypeCo = $emp['type_co'] ?? '';
    $industryOpts = ['' => 'Select', 'IT / Software' => 'IT / Software', 'Banking / Finance' => 'Banking / Finance', 'Manufacturing' => 'Manufacturing', 'Healthcare' => 'Healthcare', 'Education' => 'Education', 'Retail' => 'Retail', 'Real Estate' => 'Real Estate', 'Government' => 'Government', 'Other' => 'Other'];
    $indApp = $emp['industry_applicant'] ?? '';
    $indCo = $emp['industry_co'] ?? '';
    if ($indApp !== '' && !array_key_exists($indApp, $industryOpts)) {
        $industryOpts[$indApp] = $indApp;
    }
    if ($indCo !== '' && !array_key_exists($indCo, $industryOpts)) {
        $industryOpts[$indCo] = $indCo;
    }
@endphp

<div class="cw-cust" id="cwCustomerLayout" data-party="applicant">
    {{-- Customer Details header --}}
    <div class="cw-card-tw">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="flex items-center gap-3">
                <span class="cw-ico cw-ico-blue"><i class="bi bi-grid-1x2"></i></span>
                        <div>
                    <h6 class="cw-card-title">Customer Details</h6>
                    <div class="mt-1 text-xs text-slate-500">Applicant · Co-Applicant · Collateral · References</div>
                </div>
            </div>
            @if($case->lead)
                <a href="{{ route('goal.leads.show', $case->lead) }}" class="cw-profile-btn">
                    <i class="bi bi-person"></i> View Customer Profile
                </a>
            @else
                <button type="button" class="cw-profile-btn" disabled>
                    <i class="bi bi-person"></i> View Customer Profile
                </button>
            @endif
        </div>
    </div>

    {{-- Identity & Contact --}}
    <div class="cw-card-tw">
        <div class="cw-card-head">
            <span class="cw-ico"><i class="bi bi-person"></i></span>
            <h6 class="cw-card-title">Identity &amp; Contact</h6>
        </div>
        <div class="cw-identity-split">
            {{-- Applicant --}}
            <div class="cw-party-col">
                <div class="cw-party-head cw-party-head-app">
                    <i class="bi bi-person-fill"></i><span>Applicant</span>
                </div>
                <div class="cw-party-body">
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Name{!! $reqMark('applicant.name') !!}</label>
                        <input class="cw-input" name="customer_details[applicant][name]" value="{{ old('customer_details.applicant.name', $case->enteredCustomerName()) }}" placeholder="Enter name" {{ $ro }} {{ $reqAttr('applicant.name') }}>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Father Name{!! $reqMark('applicant.father_name') !!}</label>
                        <input class="cw-input" name="customer_details[applicant][father_name]" value="{{ $app['father_name'] ?? '' }}" placeholder="Enter father name" {{ $ro }} {{ $reqAttr('applicant.father_name') }}>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Mother Name{!! $reqMark('applicant.mother_name') !!}</label>
                        <input class="cw-input" name="customer_details[applicant][mother_name]" value="{{ $app['mother_name'] ?? '' }}" placeholder="Enter mother name" {{ $ro }} {{ $reqAttr('applicant.mother_name') }}>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Mobile Number{!! $reqMark('applicant.mobile') !!}</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-telephone"></i></span>
                            <input class="cw-input js-mobile" name="customer_details[applicant][mobile]" value="{{ $app['mobile'] ?? $case->mobile }}" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" placeholder="10-digit mobile" {{ $ro }} {{ $reqAttr('applicant.mobile') }}>
                        </div>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Date of Birth{!! $reqMark('applicant.dob') !!}</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-calendar3"></i></span>
                            <input type="text" class="cw-input js-datepicker js-dob-input" name="customer_details[applicant][dob]"
                                   value="{{ $app['dob'] ?? '' }}" placeholder="dd-mm-yyyy" autocomplete="off"
                                   data-party="applicant" data-min-age="18" {{ $ro }} {{ $reqAttr('applicant.dob') }}>
                        </div>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Age{!! $reqMark('applicant.age') !!}</label>
                        <input class="cw-input js-age-from-dob" name="customer_details[applicant][age]" value="{{ $app['age'] ?? '' }}" placeholder="Auto from DOB" data-party="applicant" readonly tabindex="-1" {{ $ro }} {{ $reqAttr('applicant.age') }}>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">PAN{!! $reqMark('applicant.pan') !!}</label>
                        <input class="cw-input js-pan-input" name="customer_details[applicant][pan]" value="{{ $app['pan'] ?? '' }}"
                               placeholder="ABCDE1234F" maxlength="10" style="text-transform:uppercase" {{ $ro }} {{ $reqAttr('applicant.pan') }}>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Marital Status{!! $reqMark('applicant.marital_status') !!}</label>
                        <select class="cw-select js-select2 js-marital-status" name="customer_details[applicant][marital_status]" data-search="false" data-allow-clear="false" data-marriage-target="applicant_marriage_date" {{ $dis }} {{ $reqAttr('applicant.marital_status') }}>
                            @foreach($maritalOpts as $val => $label)
                                <option value="{{ $val }}" @selected(($app['marital_status'] ?? '') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="cw-field-row js-marriage-date-row" id="applicant_marriage_date" @if(($app['marital_status'] ?? '') !== 'Married') style="display:none" @endif>
                        <label class="cw-label-inline">Marriage Date{!! $reqMark('applicant.marriage_date') !!}</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-calendar-heart"></i></span>
                            <input type="text" class="cw-input js-datepicker" name="customer_details[applicant][marriage_date]"
                                   value="{{ $app['marriage_date'] ?? '' }}" placeholder="dd-mm-yyyy" autocomplete="off"
                                   data-max-date="today" {{ $ro }} {{ $reqAttr('applicant.marriage_date') }}>
                        </div>
                    </div>
                    <input type="hidden" name="customer_details[applicant][relationship]" value="Self">
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Personal Mail ID{!! $reqMark('applicant.email') !!}</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="cw-input" name="customer_details[applicant][email]" value="{{ ($app['email'] ?? '') !== '' ? $app['email'] : (($cd['email'] ?? '') !== '' ? $cd['email'] : ($case->lead?->email ?? '')) }}" placeholder="name@email.com" {{ $ro }} {{ $reqAttr('applicant.email') }}>
                        </div>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Official Mail ID{!! $reqMark('applicant.official_email') !!}</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-envelope-at"></i></span>
                            <input type="email" class="cw-input" name="customer_details[applicant][official_email]" value="{{ $app['official_email'] ?? '' }}" placeholder="work@company.com" {{ $ro }} {{ $reqAttr('applicant.official_email') }}>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Co-Applicant --}}
            <div class="cw-party-col">
                <div class="cw-party-head cw-party-head-co">
                    <i class="bi bi-people-fill"></i><span>Co-Applicant</span>
                </div>
                <div class="cw-party-body">
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Name{!! $reqMark('co_applicant.name') !!}</label>
                        <input class="cw-input" name="customer_details[co_applicant][name]" value="{{ $co['name'] ?? '' }}" placeholder="Enter name" {{ $ro }} {{ $reqAttr('co_applicant.name') }}>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Father Name{!! $reqMark('co_applicant.father_name') !!}</label>
                        <input class="cw-input" name="customer_details[co_applicant][father_name]" value="{{ $co['father_name'] ?? '' }}" placeholder="Enter father name" {{ $ro }} {{ $reqAttr('co_applicant.father_name') }}>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Mother Name{!! $reqMark('co_applicant.mother_name') !!}</label>
                        <input class="cw-input" name="customer_details[co_applicant][mother_name]" value="{{ $co['mother_name'] ?? '' }}" placeholder="Enter mother name" {{ $ro }} {{ $reqAttr('co_applicant.mother_name') }}>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Mobile Number{!! $reqMark('co_applicant.mobile') !!}</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-telephone"></i></span>
                            <input class="cw-input js-mobile" name="customer_details[co_applicant][mobile]" value="{{ $co['mobile'] ?? '' }}" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" placeholder="10-digit mobile" {{ $ro }} {{ $reqAttr('co_applicant.mobile') }}>
                        </div>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Date of Birth{!! $reqMark('co_applicant.dob') !!}</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-calendar3"></i></span>
                            <input type="text" class="cw-input js-datepicker js-dob-input" name="customer_details[co_applicant][dob]"
                                   value="{{ $co['dob'] ?? '' }}" placeholder="dd-mm-yyyy" autocomplete="off"
                                   data-party="co_applicant" data-min-age="18" {{ $ro }} {{ $reqAttr('co_applicant.dob') }}>
                        </div>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Age{!! $reqMark('co_applicant.age') !!}</label>
                        <input class="cw-input js-age-from-dob" name="customer_details[co_applicant][age]" value="{{ $co['age'] ?? '' }}" placeholder="Auto from DOB" data-party="co_applicant" readonly tabindex="-1" {{ $ro }} {{ $reqAttr('co_applicant.age') }}>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">PAN{!! $reqMark('co_applicant.pan') !!}</label>
                        <input class="cw-input js-pan-input" name="customer_details[co_applicant][pan]" value="{{ $co['pan'] ?? '' }}"
                               placeholder="ABCDE1234F" maxlength="10" style="text-transform:uppercase" {{ $ro }} {{ $reqAttr('co_applicant.pan') }}>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Marital Status{!! $reqMark('co_applicant.marital_status') !!}</label>
                        <select class="cw-select js-select2 js-marital-status" name="customer_details[co_applicant][marital_status]" data-search="false" data-allow-clear="false" data-marriage-target="co_applicant_marriage_date" {{ $dis }} {{ $reqAttr('co_applicant.marital_status') }}>
                            @foreach($maritalOpts as $val => $label)
                                <option value="{{ $val }}" @selected(($co['marital_status'] ?? '') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="cw-field-row js-marriage-date-row" id="co_applicant_marriage_date" @if(($co['marital_status'] ?? '') !== 'Married') style="display:none" @endif>
                        <label class="cw-label-inline">Marriage Date{!! $reqMark('co_applicant.marriage_date') !!}</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-calendar-heart"></i></span>
                            <input type="text" class="cw-input js-datepicker" name="customer_details[co_applicant][marriage_date]"
                                   value="{{ $co['marriage_date'] ?? '' }}" placeholder="dd-mm-yyyy" autocomplete="off"
                                   data-max-date="today" {{ $ro }} {{ $reqAttr('co_applicant.marriage_date') }}>
                        </div>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Relationship with applicant{!! $reqMark('co_applicant.relationship') !!}</label>
                        <select class="cw-select js-select2" name="customer_details[co_applicant][relationship]"
                                data-search="true" data-allow-clear="false" data-placeholder="Select relationship" {{ $dis }} {{ $reqAttr('co_applicant.relationship') }}>
                            @foreach($relCoOpts as $val => $label)
                                <option value="{{ $val }}" @selected($relCo === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Personal Mail ID{!! $reqMark('co_applicant.email') !!}</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="cw-input" name="customer_details[co_applicant][email]" value="{{ $co['email'] ?? '' }}" placeholder="name@email.com" {{ $ro }} {{ $reqAttr('co_applicant.email') }}>
                        </div>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">Official Mail ID{!! $reqMark('co_applicant.official_email') !!}</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-envelope-at"></i></span>
                            <input type="email" class="cw-input" name="customer_details[co_applicant][official_email]" value="{{ $co['official_email'] ?? '' }}" placeholder="work@company.com" {{ $ro }} {{ $reqAttr('co_applicant.official_email') }}>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Case Information (Product · Amount · Contact · Consent) --}}
    <div class="cw-card-tw">
        <div class="cw-card-head border-b border-slate-100">
            <span class="cw-ico"><i class="bi bi-layers"></i></span>
            <h6 class="cw-card-title">Case Information</h6>
        </div>
        <div class="cw-case-info-grid">
            <div>
                <label class="cw-label">Product <span class="text-red-500">*</span></label>
                @php
                    $productOptions = collect($products ?? []);
                    $selectedProduct = old('product', $case->product);
                    $selectedInMaster = $selectedProduct
                        && $productOptions->contains(fn ($p) => $p->product_name === $selectedProduct);
                @endphp
                <select class="cw-select cw-product-input js-select2" name="product" data-search="false" data-allow-clear="false" required {{ $dis }}>
                    <option value="">Select product</option>
                    @foreach($productOptions as $p)
                        <option value="{{ $p->product_name }}" @selected($selectedInMaster && $selectedProduct === $p->product_name)>{{ $p->product_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="cw-label">Requested Amount <span class="text-red-500">*</span></label>
                @php
                    $caseAmt = \App\Helpers\MoneyFormatter::parseAmount(old('loan_amount', $case->loan_amount));
                    $leadAmt = \App\Helpers\MoneyFormatter::parseAmount($case->lead->loan_amount ?? null);
                    if ($caseAmt === null || $caseAmt <= 0) {
                        $caseAmt = ($leadAmt !== null && $leadAmt > 0) ? $leadAmt : null;
                    }
                    $requestedAmount = $caseAmt !== null
                        ? \App\Helpers\MoneyFormatter::formatIndian($caseAmt, 2)
                        : '';
                    $leadAmountAttr = ($leadAmt !== null && $leadAmt > 0)
                        ? \App\Helpers\MoneyFormatter::formatIndian($leadAmt, 2)
                        : '';
                @endphp
                <div class="cw-input-group">
                    <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                    <input type="text" inputmode="decimal" data-decimals="2"
                           class="cw-input js-decimal" name="loan_amount" id="cwRequestedAmount"
                           value="{{ $requestedAmount }}"
                           data-lead-amount="{{ $leadAmountAttr }}"
                           placeholder="Enter requested amount" required {{ $ro }}>
                </div>
            </div>
            <div>
                <label class="cw-label">Preferred Contact Time</label>
                @php
                    $pctVal = old('customer_details.preferred_contact_time', $cd['preferred_contact_time'] ?? '');
                    $pctFrom = old('customer_details.preferred_contact_from', '');
                    $pctTo = old('customer_details.preferred_contact_to', '');
                    if ($pctVal && str_contains((string) $pctVal, ' - ') && ($pctFrom === '' || $pctTo === '')) {
                        [$pctFrom, $pctTo] = array_map('trim', explode(' - ', (string) $pctVal, 2));
                    } elseif ($pctVal && $pctFrom === '' && $pctTo === '') {
                        $pctFrom = (string) $pctVal;
                    }
                @endphp
                <input type="hidden" name="customer_details[preferred_contact_time]" id="cw_preferred_contact_time" value="{{ $pctVal }}">
                <div class="cw-pct-row">
                    <div class="cw-input-group">
                        <span class="cw-input-group-ico"><i class="bi bi-clock"></i></span>
                        <input type="text" class="cw-input js-timepicker" id="cw_preferred_contact_from"
                               value="{{ $pctFrom }}" placeholder="From" autocomplete="off"
                               data-minute-increment="15" {{ $ro }}>
                    </div>
                    <span class="cw-pct-sep">–</span>
                    <div class="cw-input-group">
                        <span class="cw-input-group-ico"><i class="bi bi-clock"></i></span>
                        <input type="text" class="cw-input js-timepicker" id="cw_preferred_contact_to"
                               value="{{ $pctTo }}" placeholder="To" autocomplete="off"
                               data-minute-increment="15" {{ $ro }}>
                    </div>
                </div>
            </div>
            <div>
                <label class="cw-label">Consent <span class="text-red-500">*</span></label>
                <label class="cw-consent cw-consent-check {{ $consentChecked ? 'cw-consent-ok' : 'cw-consent-warn' }}" for="cwConsentRecorded">
                    <input type="checkbox" name="consent_recorded" id="cwConsentRecorded" value="1" @checked($consentChecked) {{ $dis }} required>
                    <span>{{ $consentChecked ? 'Consent recorded' : 'Not recorded' }}</span>
                </label>
            </div>
        </div>
    </div>

    {{-- Residence --}}
    <div class="cw-card-tw" id="cwResidenceCard">
        <div class="cw-card-head">
            <span class="cw-ico"><i class="bi bi-house-door"></i></span>
            <h6 class="cw-card-title">Residence</h6>
        </div>
        <div class="px-4 pb-4">
            <div class="cw-emp-grid">
                <div class="cw-emp-row cw-emp-party-heads">
                    <div class="cw-emp-party-spacer" aria-hidden="true"></div>
                    <button type="button" class="cw-party-head cw-party-head-app mb-0 cust-party-btn active" data-party="applicant">
                        <i class="bi bi-person-fill"></i><span>Applicant</span>
                    </button>
                    @php $resSameAsApp = (string) ($res['co_same_as_applicant'] ?? '') === '1'; @endphp
                    <div class="cw-res-co-head">
                        <button type="button" class="cw-party-head cw-party-head-co mb-0 cust-party-btn" data-party="co_applicant">
                            <i class="bi bi-people-fill"></i><span>Co-Applicant</span>
                        </button>
                        <input type="hidden" name="customer_details[residence][co_same_as_applicant]" value="0">
                        <label class="cw-res-same" for="cwResSameAsApplicant">
                            <input type="checkbox" id="cwResSameAsApplicant" name="customer_details[residence][co_same_as_applicant]" value="1" @checked($resSameAsApp) {{ $dis }}>
                            <span>Same as applicant</span>
                        </label>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Present Residence Address</label>
                    <div data-party-field="applicant">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-geo-alt"></i></span>
                            <input class="cw-input" name="customer_details[residence][present_address]" value="{{ $res['present_address'] ?? '' }}" placeholder="Enter present address" {{ $ro }} {{ $reqAttr('residence.present_address') }}>
                        </div>
                    </div>
                    <div data-party-field="co_applicant">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-geo-alt"></i></span>
                            <input class="cw-input" name="customer_details[residence][present_address_co]" value="{{ $res['present_address_co'] ?? '' }}" placeholder="Enter present address" {{ $ro }} {{ $reqAttr('residence.present_address_co') }}>
                        </div>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Pincode</label>
                    <div data-party-field="applicant">
                        <input class="cw-input" name="customer_details[residence][present_pincode]" value="{{ $res['present_pincode'] ?? '' }}" placeholder="Pincode" maxlength="6" {{ $ro }} {{ $reqAttr('residence.present_pincode') }}>
                    </div>
                    <div data-party-field="co_applicant">
                        <input class="cw-input" name="customer_details[residence][present_pincode_co]" value="{{ $res['present_pincode_co'] ?? '' }}" placeholder="Pincode" maxlength="6" {{ $ro }} {{ $reqAttr('residence.present_pincode_co') }}>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">No. of Years at above Residence</label>
                    <div data-party-field="applicant">
                        <input class="cw-input" name="customer_details[residence][years_applicant]" value="{{ $res['years_applicant'] ?? '' }}" placeholder="Enter years" {{ $ro }} {{ $reqAttr('residence.years_applicant') }}>
                    </div>
                    <div data-party-field="co_applicant">
                        <input class="cw-input" name="customer_details[residence][years_co]" value="{{ $res['years_co'] ?? '' }}" placeholder="Enter years" {{ $ro }} {{ $reqAttr('residence.years_co') }}>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Permanent Address</label>
                    <div data-party-field="applicant">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-geo-alt"></i></span>
                            <input class="cw-input" name="customer_details[residence][permanent_address]" value="{{ $res['permanent_address'] ?? '' }}" placeholder="Enter permanent address" {{ $ro }} {{ $reqAttr('residence.permanent_address') }}>
                        </div>
                    </div>
                    <div data-party-field="co_applicant">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-geo-alt"></i></span>
                            <input class="cw-input" name="customer_details[residence][permanent_address_co]" value="{{ $res['permanent_address_co'] ?? '' }}" placeholder="Enter permanent address" {{ $ro }} {{ $reqAttr('residence.permanent_address_co') }}>
                        </div>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Permanent Pincode</label>
                    <div data-party-field="applicant">
                        <input class="cw-input" name="customer_details[residence][permanent_pincode]" value="{{ $res['permanent_pincode'] ?? '' }}" placeholder="Pincode" maxlength="6" {{ $ro }} {{ $reqAttr('residence.permanent_pincode') }}>
                    </div>
                    <div data-party-field="co_applicant">
                        <input class="cw-input" name="customer_details[residence][permanent_pincode_co]" value="{{ $res['permanent_pincode_co'] ?? '' }}" placeholder="Pincode" maxlength="6" {{ $ro }} {{ $reqAttr('residence.permanent_pincode_co') }}>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Note</label>
                    <div data-party-field="applicant">
                        <textarea class="cw-textarea" name="customer_details[residence][note_applicant]" rows="2" maxlength="2000" placeholder="Enter note" {{ $ro }}>{{ $res['note_applicant'] ?? '' }}</textarea>
                    </div>
                    <div data-party-field="co_applicant">
                        <textarea class="cw-textarea" name="customer_details[residence][note_co]" rows="2" maxlength="2000" placeholder="Enter note" {{ $ro }}>{{ $res['note_co'] ?? '' }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Employment --}}
    <div class="cw-card-tw">
        <div class="cw-card-head">
            <span class="cw-ico"><i class="bi bi-briefcase"></i></span>
            <h6 class="cw-card-title">Employment</h6>
        </div>
        <div class="px-4 pb-4">
            <div class="cw-emp-grid">
                <div class="cw-emp-row cw-emp-party-heads">
                    <div class="cw-emp-party-spacer" aria-hidden="true"></div>
                    <button type="button" class="cw-party-head cw-party-head-app mb-0 cust-party-btn active" data-party="applicant">
                        <i class="bi bi-person-fill"></i><span>Applicant</span>
                    </button>
                    <button type="button" class="cw-party-head cw-party-head-co mb-0 cust-party-btn" data-party="co_applicant">
                        <i class="bi bi-people-fill"></i><span>Co-Applicant</span>
                    </button>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Office Address</label>
                    <div data-party-field="applicant">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-geo-alt"></i></span>
                            <input class="cw-input" name="customer_details[employment][office_address]" value="{{ $emp['office_address'] ?? '' }}" placeholder="Enter office address" {{ $ro }}>
                        </div>
                    </div>
                    <div data-party-field="co_applicant">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-geo-alt"></i></span>
                            <input class="cw-input" name="customer_details[employment][office_address_co]" value="{{ $emp['office_address_co'] ?? '' }}" placeholder="Enter office address" {{ $ro }}>
                        </div>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Employment Type</label>
                    <div data-party-field="applicant">
                        <select class="cw-select js-select2" name="customer_details[employment][type_applicant]" data-search="false" data-allow-clear="false" {{ $dis }} {{ $reqAttr('employment.type_applicant') }}>
                            @foreach($empTypeOpts as $val => $label)
                                <option value="{{ $val }}" @selected($empTypeApp === $val)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                    </div>
                    <div data-party-field="co_applicant">
                        <select class="cw-select js-select2" name="customer_details[employment][type_co]" data-search="false" data-allow-clear="false" {{ $dis }} {{ $reqAttr('employment.type_co') }}>
                            @foreach(['' => 'Select', 'Salaried' => 'Salaried', 'Self Employed' => 'Self Employed', 'Business' => 'Business', 'Professional' => 'Professional', 'Other' => 'Other'] as $val => $label)
                                <option value="{{ $val }}" @selected($empTypeCo === $val)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Total job experience</label>
                    <div data-party-field="applicant"><input class="cw-input" name="customer_details[employment][total_exp_applicant]" value="{{ $emp['total_exp_applicant'] ?? ($cd['work_experience_years'] ?? '') }}" placeholder="Enter years" {{ $ro }}></div>
                    <div data-party-field="co_applicant"><input class="cw-input" name="customer_details[employment][total_exp_co]" value="{{ $emp['total_exp_co'] ?? '' }}" placeholder="Enter years" {{ $ro }}></div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Present company job experience</label>
                    <div data-party-field="applicant"><input class="cw-input" name="customer_details[employment][present_exp_applicant]" value="{{ $emp['present_exp_applicant'] ?? '' }}" placeholder="Enter years" {{ $ro }}></div>
                    <div data-party-field="co_applicant"><input class="cw-input" name="customer_details[employment][present_exp_co]" value="{{ $emp['present_exp_co'] ?? '' }}" placeholder="Enter years" {{ $ro }}></div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Designation</label>
                    <div data-party-field="applicant"><input class="cw-input" name="customer_details[employment][designation_applicant]" value="{{ $emp['designation_applicant'] ?? '' }}" placeholder="Enter designation" {{ $ro }}></div>
                    <div data-party-field="co_applicant"><input class="cw-input" name="customer_details[employment][designation_co]" value="{{ $emp['designation_co'] ?? '' }}" placeholder="Enter designation" {{ $ro }}></div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Industry Type</label>
                    <div data-party-field="applicant">
                        <select class="cw-select js-select2" name="customer_details[employment][industry_applicant]" data-search="false" data-allow-clear="false" {{ $dis }}>
                            @foreach($industryOpts as $val => $label)
                                <option value="{{ $val }}" @selected($indApp === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-party-field="co_applicant">
                        <select class="cw-select js-select2" name="customer_details[employment][industry_co]" data-search="false" data-allow-clear="false" {{ $dis }}>
                            @foreach($industryOpts as $val => $label)
                                <option value="{{ $val }}" @selected($indCo === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Employer / Business Name</label>
                    <div data-party-field="applicant"><input class="cw-input" name="customer_details[employment][employer_applicant]" value="{{ $emp['employer_applicant'] ?? ($cd['employer_name'] ?? '') }}" placeholder="Enter employer / business name" {{ $ro }} {{ $reqAttr('employment.employer_applicant') }}></div>
                    <div data-party-field="co_applicant"><input class="cw-input" name="customer_details[employment][employer_co]" value="{{ $emp['employer_co'] ?? '' }}" placeholder="Enter employer / business name" {{ $ro }} {{ $reqAttr('employment.employer_co') }}></div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Monthly / Net Income</label>
                    <div data-party-field="applicant">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                            <input class="cw-input js-decimal" data-decimals="2" name="customer_details[employment][income_applicant]" value="{{ $emp['income_applicant'] ?? ($cd['monthly_income'] ?? '') }}" placeholder="Enter amount" {{ $ro }} {{ $reqAttr('employment.income_applicant') }}>
                        </div>
                    </div>
                    <div data-party-field="co_applicant">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                            <input class="cw-input js-decimal" data-decimals="2" name="customer_details[employment][income_co]" value="{{ $emp['income_co'] ?? '' }}" placeholder="Enter amount" {{ $ro }} {{ $reqAttr('employment.income_co') }}>
                        </div>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Rental Income</label>
                    <div data-party-field="applicant">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                            <input class="cw-input js-decimal" data-decimals="2" name="customer_details[employment][rental_income_applicant]" value="{{ $emp['rental_income_applicant'] ?? '' }}" placeholder="Enter amount" {{ $ro }}>
                        </div>
                    </div>
                    <div data-party-field="co_applicant">
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                            <input class="cw-input js-decimal" data-decimals="2" name="customer_details[employment][rental_income_co]" value="{{ $emp['rental_income_co'] ?? '' }}" placeholder="Enter amount" {{ $ro }}>
                        </div>
                    </div>
                </div>

                <div class="cw-emp-row">
                    <label class="cw-label-inline">Note</label>
                    <div data-party-field="applicant">
                        <textarea class="cw-textarea" name="customer_details[employment][note_applicant]" rows="2" maxlength="2000" placeholder="Enter note" {{ $ro }}>{{ $emp['note_applicant'] ?? '' }}</textarea>
                    </div>
                    <div data-party-field="co_applicant">
                        <textarea class="cw-textarea" name="customer_details[employment][note_co]" rows="2" maxlength="2000" placeholder="Enter note" {{ $ro }}>{{ $emp['note_co'] ?? '' }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Collateral | References --}}
    @php
        $collateralTypeOpts = [
            '' => 'Select type of collateral',
            'Residential Property' => 'Residential Property',
            'Commercial Property' => 'Commercial Property',
            'Plot / Land' => 'Plot / Land',
            'Mixed Use' => 'Mixed Use',
            'Other' => 'Other',
        ];
        $khataOpts = [
            '' => 'Select type of khata',
            'BBMP A Khatha' => 'BBMP A Khatha',
            'BBMP B Khatha' => 'BBMP B Khatha',
            'Gramathana' => 'Gramathana',
            'DC Conversion' => 'DC Conversion',
            'Other' => 'Other',
        ];
        $stageOpts = [
            '' => 'Select construction stage',
            'Not Started' => 'Not Started',
            'Foundation' => 'Foundation',
            'Under Construction' => 'Under Construction',
            'Completed' => 'Completed',
            'Done (Ready to Occupy)' => 'Done (Ready to Occupy)',
        ];
        $colType = $col['type'] ?? '';
        $colKhata = $col['khata'] ?? '';
        $colStage = $col['stage'] ?? '';
        if ($colType !== '' && ! array_key_exists($colType, $collateralTypeOpts)) {
            $collateralTypeOpts[$colType] = $colType;
        }
        if ($colKhata !== '' && ! array_key_exists($colKhata, $khataOpts)) {
            $khataOpts[$colKhata] = $colKhata;
        }
        if ($colStage !== '' && ! array_key_exists($colStage, $stageOpts)) {
            $stageOpts[$colStage] = $colStage;
        }
    @endphp
    <div class="mb-3 grid grid-cols-1 gap-3 xl:grid-cols-[minmax(0,0.95fr)_minmax(0,1.15fr)]">
        <div class="cw-card-tw mb-0 h-full" id="cwCollateral">
            <div class="cw-card-head border-b border-slate-100">
                <span class="cw-ico cw-ico-green"><i class="bi bi-shield-check"></i></span>
                <h6 class="cw-card-title">Collateral</h6>
            </div>
            <div class="space-y-3 px-4 py-3.5">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="cw-label">Type of Collateral</label>
                        <select class="cw-select" name="collateral[type]" {{ $dis }}>
                            @foreach($collateralTypeOpts as $val => $lab)
                                <option value="{{ $val }}" @selected($colType === $val)>{{ $lab }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="cw-label">Type of Khata</label>
                        <select class="cw-select" name="collateral[khata]" {{ $dis }}>
                            @foreach($khataOpts as $val => $lab)
                                <option value="{{ $val }}" @selected($colKhata === $val)>{{ $lab }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="cw-label">Property Address</label>
                    <div class="cw-input-group">
                        <span class="cw-input-group-ico"><i class="bi bi-geo-alt"></i></span>
                        <input class="cw-input" name="collateral[address]"
                               value="{{ $col['address'] ?? ($prop['address'] ?? '') }}"
                               placeholder="Enter property address" {{ $ro }}>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="cw-label">LA/BU Area</label>
                        <input class="cw-input" name="collateral[area]" value="{{ $col['area'] ?? '' }}"
                               placeholder="Enter LA/BU area" {{ $ro }}>
                    </div>
                    <div>
                        <label class="cw-label">Construction Stage</label>
                        <select class="cw-select" name="collateral[stage]" {{ $dis }}>
                            @foreach($stageOpts as $val => $lab)
                                <option value="{{ $val }}" @selected($colStage === $val)>{{ $lab }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="cw-label">Note</label>
                    <textarea class="cw-textarea" name="collateral[notes]" rows="2"
                              maxlength="2000" placeholder="Enter collateral notes"
                              {{ $ro }}>{{ $col['notes'] ?? '' }}</textarea>
                </div>
            </div>
        </div>

        <div class="cw-card-tw mb-0 h-full">
            <div class="cw-card-head border-b border-slate-100">
                <span class="cw-ico cw-ico-blue"><i class="bi bi-people"></i></span>
                <h6 class="cw-card-title">References</h6>
            </div>
            <div class="cw-ref-split">
                <div class="cw-ref-col">
                    <div class="cw-ref-head cw-ref-head-1"><i class="bi bi-person"></i> Reference 1</div>
                    <div class="cw-ref-fields">
                        <div class="cw-field-row">
                            <label class="cw-label-inline">Name</label>
                            <input class="cw-input" name="customer_details[references][ref1_name]" value="{{ $refs['ref1_name'] ?? '' }}" placeholder="Enter name" {{ $ro }}>
                        </div>
                        <div class="cw-field-row">
                            <label class="cw-label-inline">Mobile Number</label>
                            <div class="cw-input-group">
                                <span class="cw-input-group-ico"><i class="bi bi-telephone"></i></span>
                                <input class="cw-input js-mobile" name="customer_details[references][ref1_mobile]" value="{{ $refs['ref1_mobile'] ?? '' }}" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" placeholder="10-digit mobile" {{ $ro }}>
                            </div>
                        </div>
                        <div class="cw-field-row">
                            <label class="cw-label-inline">Address</label>
                            <div class="cw-input-group">
                                <span class="cw-input-group-ico"><i class="bi bi-geo-alt"></i></span>
                                <input class="cw-input" name="customer_details[references][ref1_address]" value="{{ $refs['ref1_address'] ?? '' }}" placeholder="Enter address" {{ $ro }}>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="cw-ref-col">
                    <div class="cw-ref-head cw-ref-head-2"><i class="bi bi-person"></i> Reference 2</div>
                    <div class="cw-ref-fields">
                        <div class="cw-field-row">
                            <label class="cw-label-inline">Name</label>
                            <input class="cw-input" name="customer_details[references][ref2_name]" value="{{ $refs['ref2_name'] ?? '' }}" placeholder="Enter name" {{ $ro }}>
                        </div>
                        <div class="cw-field-row">
                            <label class="cw-label-inline">Mobile Number</label>
                            <div class="cw-input-group">
                                <span class="cw-input-group-ico"><i class="bi bi-telephone"></i></span>
                                <input class="cw-input js-mobile" name="customer_details[references][ref2_mobile]" value="{{ $refs['ref2_mobile'] ?? '' }}" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" placeholder="10-digit mobile" {{ $ro }}>
                            </div>
                        </div>
                        <div class="cw-field-row">
                            <label class="cw-label-inline">Address</label>
                            <div class="cw-input-group">
                                <span class="cw-input-group-ico"><i class="bi bi-geo-alt"></i></span>
                                <input class="cw-input" name="customer_details[references][ref2_address]" value="{{ $refs['ref2_address'] ?? '' }}" placeholder="Enter address" {{ $ro }}>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" name="customer_name" id="cw_customer_name" value="{{ old('customer_name', $case->enteredCustomerName()) }}">
    <input type="hidden" name="mobile" id="cw_mobile" value="{{ old('mobile', $case->mobile) }}">

@once
@push('styles')
<style>
.cw-res-co-head{position:relative}
.cw-res-co-head .cw-party-head{padding-right:10.5rem}
.cw-res-same{position:absolute;right:.75rem;top:50%;transform:translateY(-50%);display:inline-flex;align-items:center;gap:.45rem;font-size:.84rem;font-weight:600;color:#6d28d9;cursor:pointer;user-select:none}
.cw-res-same input{width:15px;height:15px;accent-color:#7c3aed;cursor:pointer}
.cw-res-same input:disabled{cursor:default}
#cwResidenceCard.cw-res-synced [data-party-field="co_applicant"] .cw-input{background:#f8fafc;color:#475569}
</style>
@endpush
@push('scripts')
<script>
(function () {
    function init() {
        var card = document.getElementById('cwResidenceCard');
        var box = document.getElementById('cwResSameAsApplicant');
        if (!card || !box) return;

        // Pair each applicant field with the co-applicant field in the same row.
        var pairs = [];
        card.querySelectorAll('.cw-emp-row').forEach(function (row) {
            var app = row.querySelector('[data-party-field="applicant"]');
            var co = row.querySelector('[data-party-field="co_applicant"]');
            if (!app || !co) return;
            var a = app.querySelectorAll('input:not([type=hidden]):not([type=checkbox]), textarea, select');
            var c = co.querySelectorAll('input:not([type=hidden]):not([type=checkbox]), textarea, select');
            for (var i = 0; i < Math.min(a.length, c.length); i++) {
                // Notes stay separate for each party — never copied.
                if (/\[note_/.test(c[i].name || '')) continue;
                pairs.push({ app: a[i], co: c[i], wasRo: c[i].readOnly });
            }
        });

        function fire(el) {
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
        function copyAll() {
            pairs.forEach(function (p) {
                if (p.co.value !== p.app.value) { p.co.value = p.app.value; fire(p.co); }
            });
        }
        function apply() {
            var on = box.checked;
            card.classList.toggle('cw-res-synced', on);
            pairs.forEach(function (p) { p.co.readOnly = on ? true : p.wasRo; });
            if (on) copyAll();
        }

        pairs.forEach(function (p) {
            ['input', 'change'].forEach(function (ev) {
                p.app.addEventListener(ev, function () {
                    if (box.checked && p.co.value !== p.app.value) { p.co.value = p.app.value; fire(p.co); }
                });
            });
        });
        box.addEventListener('change', apply);
        if (box.checked) {
            card.classList.add('cw-res-synced');
            pairs.forEach(function (p) { p.co.readOnly = true; });
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
</script>
@endpush
@endonce
