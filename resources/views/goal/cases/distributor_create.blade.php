@extends('layouts.app')

@section('title', 'Create Distribution / Aggregator Case')

@section('content')
<style>
    .dist-wrap { max-width: 100%; width: 100%; }
    .dist-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .04);
        overflow: hidden;
        margin-bottom: 1rem;
    }
    .dist-card-hdr {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: .85rem 1.35rem;
        border-bottom: 1px solid #f1f5f9;
        background: #ffffff;
    }
    .dist-hdr-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .dist-icon-box {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .dist-step-pill {
        font-size: .72rem;
        font-weight: 700;
        padding: .22rem .6rem;
        border-radius: 999px;
        letter-spacing: .02em;
        white-space: nowrap;
    }
    .dist-subhdr {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #475569;
        margin-bottom: .75rem;
    }
    .dist-card .form-label {
        font-size: .78rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: .3rem;
    }
    .dist-card .form-control,
    .dist-card .form-select {
        border-color: #cbd5e1;
        border-radius: 9px;
        font-size: .86rem;
        padding: .48rem .75rem;
    }
    .dist-card .form-control:focus,
    .dist-card .form-select:focus {
        border-color: #059669;
        box-shadow: 0 0 0 3px rgba(5, 150, 105, .12);
    }
    .dist-summary-bar {
        background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%);
        border: 1px solid #bbf7d0;
        border-radius: 12px;
        padding: 1rem 1.25rem;
    }
</style>

<div class="container-fluid px-3 px-lg-4 py-3 dist-wrap">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div class="d-flex align-items-start gap-3">
            <div class="dist-icon-box" style="width:44px;height:44px;border-radius:12px;background:#ecfdf5;color:#059669;font-size:1.25rem;border:1px solid #bbf7d0;">
                <i class="bi bi-diagram-3-fill"></i>
            </div>
            <div>
                <div class="small text-muted mb-1">
                    <a href="{{ route('goal.cases.index') }}" class="text-decoration-none text-muted">Loan Cases</a>
                    <span class="mx-1">›</span>
                    <span class="text-success fw-semibold">Distribution / Aggregator Source</span>
                </div>
                <h4 class="fw-bold mb-1" style="color:#0f172a;">New Distribution / Aggregator Case</h4>
                <div class="text-muted small">Complete all Case Workspace details in one form — submits directly to <strong class="text-dark">PMS Review</strong>.</div>
            </div>
        </div>
        <a href="{{ route('goal.cases.index') }}" class="btn btn-sm btn-outline-secondary px-3 flex-shrink-0" style="border-radius:9px;font-weight:600;height:36px;display:inline-flex;align-items:center;width:auto;">
            <i class="bi bi-arrow-left me-1"></i> Back to Cases
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small py-2 mb-3" style="border-radius:10px;">
            <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('goal.cases.distributor.store') }}" id="formDistributorCase">
        @csrf

        {{-- 1. Aggregator / Distributor & Branch Details --}}
        <div class="dist-card" style="border-top:3px solid #059669;">
            <div class="dist-card-hdr">
                <div class="dist-hdr-left">
                    <span class="dist-icon-box" style="background:#ecfdf5;color:#059669;">
                        <i class="bi bi-people-fill"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold" style="color:#0f172a;">Aggregator / Distributor &amp; Branch Details</h6>
                        <div class="small text-muted" style="font-size:.76rem;">Partner identity and payout bank details</div>
                    </div>
                </div>
                <span class="dist-step-pill" style="background:#ecfdf5;color:#059669;">Step 1 of 6</span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Aggregator / Distributor Name <span class="text-danger">*</span></label>
                        <input type="text" name="distributor_name" class="form-control" required maxlength="150" value="{{ old('distributor_name') }}" placeholder="Partner / Aggregator name">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" name="distributor_phone" class="form-control" required inputmode="numeric" maxlength="10" value="{{ old('distributor_phone') }}" placeholder="10-digit mobile">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="distributor_email" class="form-control" maxlength="150" value="{{ old('distributor_email') }}" placeholder="partner@example.com">
                    </div>
                    @if($needsBranch)
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Branch <span class="text-danger">*</span></label>
                            <select name="goal_org_unit_id" class="form-select" required>
                                <option value="">Select branch</option>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" @selected((string) old('goal_org_unit_id', $preselectedBranchId) === (string) $b->id)>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Partner Bank Name</label>
                        <input type="text" name="distributor_bank_name" class="form-control" maxlength="150" value="{{ old('distributor_bank_name') }}" placeholder="e.g. HDFC Bank">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Account Number</label>
                        <input type="text" name="distributor_account_number" class="form-control" inputmode="numeric" maxlength="18" value="{{ old('distributor_account_number') }}" placeholder="Account number">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">IFSC Code</label>
                        <input type="text" name="distributor_ifsc" class="form-control text-uppercase" maxlength="11" value="{{ old('distributor_ifsc') }}" placeholder="SBIN0001234">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Bank Branch</label>
                        <input type="text" name="distributor_bank_branch" class="form-control" maxlength="150" value="{{ old('distributor_bank_branch') }}" placeholder="Branch name">
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Customer Details (Applicant + Co-Applicant + Loan Requirement) --}}
        <div class="dist-card" style="border-top:3px solid #2563eb;">
            <div class="dist-card-hdr">
                <div class="dist-hdr-left">
                    <span class="dist-icon-box" style="background:#eff6ff;color:#2563eb;">
                        <i class="bi bi-person-vcard-fill"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold" style="color:#0f172a;">Customer Details (Applicant &amp; Co-Applicant)</h6>
                        <div class="small text-muted" style="font-size:.76rem;">Applicant profile, KYC details, product &amp; requested loan</div>
                    </div>
                </div>
                <span class="dist-step-pill" style="background:#eff6ff;color:#2563eb;">Step 2 of 6</span>
            </div>
            <div class="card-body p-4">
                <div class="dist-subhdr" style="color:#1d4ed8;"><i class="bi bi-person-badge-fill text-primary"></i> Primary Applicant</div>
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Applicant Name <span class="text-danger">*</span></label>
                        <input type="text" name="customer_name" class="form-control" required maxlength="150" value="{{ old('customer_name') }}" placeholder="Full name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Father Name</label>
                        <input type="text" name="applicant[father_name]" class="form-control" maxlength="150" value="{{ old('applicant.father_name') }}" placeholder="Father name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Mother Name</label>
                        <input type="text" name="applicant[mother_name]" class="form-control" maxlength="150" value="{{ old('applicant.mother_name') }}" placeholder="Mother name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                        <input type="text" name="customer_mobile" class="form-control" required inputmode="numeric" maxlength="10" value="{{ old('customer_mobile') }}" placeholder="10-digit mobile">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Date of Birth</label>
                        <input type="date" name="applicant[dob]" id="distAppDob" class="form-control" value="{{ old('applicant.dob') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Age</label>
                        <input type="text" name="applicant[age]" id="distAppAge" class="form-control bg-light" readonly value="{{ old('applicant.age') }}" placeholder="Auto">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">PAN Number</label>
                        <input type="text" name="customer_pan" class="form-control text-uppercase" maxlength="10" value="{{ old('customer_pan') }}" placeholder="ABCDE1234F">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Marital Status</label>
                        <select name="applicant[marital_status]" class="form-select">
                            <option value="">Select</option>
                            @foreach(['Single', 'Married', 'Divorced', 'Widowed'] as $ms)
                                <option value="{{ $ms }}" @selected(old('applicant.marital_status') === $ms)>{{ $ms }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Marriage Date</label>
                        <input type="date" name="applicant[marriage_date]" class="form-control" value="{{ old('applicant.marriage_date') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Personal Email</label>
                        <input type="email" name="customer_email" class="form-control" maxlength="150" value="{{ old('customer_email') }}" placeholder="name@email.com">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Official Email</label>
                        <input type="email" name="applicant[official_email]" class="form-control" maxlength="150" value="{{ old('applicant.official_email') }}" placeholder="work@company.com">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Loan Product <span class="text-danger">*</span></label>
                        <select name="product" class="form-select" required>
                            <option value="">Select product</option>
                            @foreach($products as $p)
                                <option value="{{ $p }}" @selected(old('product') === $p)>{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Requested Loan Amount (₹) <span class="text-danger">*</span></label>
                        <input type="text" name="loan_amount" id="distReqAmt" class="form-control js-dist-num" required inputmode="decimal" autocomplete="off" value="{{ old('loan_amount') }}" placeholder="e.g. 5000000">
                    </div>
                </div>

                {{-- Co-Applicant (Optional) --}}
                <div class="mt-4 p-3 p-md-4" style="background:#f8faff;border:1px solid #dbeafe;border-left:4px solid #6366f1;border-radius:12px;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                        <div class="dist-subhdr mb-0" style="color:#4338ca;">
                            <i class="bi bi-people-fill" style="color:#6366f1;"></i> Co-Applicant Details
                        </div>
                        <span class="badge rounded-pill" style="background:#eef2ff;color:#4f46e5;border:1px solid #c7d2fe;font-size:.7rem;font-weight:600;padding:.3em .75em;">Optional</span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Co-Applicant Name</label>
                            <input type="text" name="co_applicant[name]" class="form-control" maxlength="150" value="{{ old('co_applicant.name') }}" placeholder="Full name">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Father Name</label>
                            <input type="text" name="co_applicant[father_name]" class="form-control" maxlength="150" value="{{ old('co_applicant.father_name') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Mother Name</label>
                            <input type="text" name="co_applicant[mother_name]" class="form-control" maxlength="150" value="{{ old('co_applicant.mother_name') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Mobile</label>
                            <input type="text" name="co_applicant[mobile]" class="form-control" inputmode="numeric" maxlength="10" value="{{ old('co_applicant.mobile') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">DOB</label>
                            <input type="date" name="co_applicant[dob]" class="form-control" value="{{ old('co_applicant.dob') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">PAN</label>
                            <input type="text" name="co_applicant[pan]" class="form-control text-uppercase" maxlength="10" value="{{ old('co_applicant.pan') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Relationship</label>
                            <select name="co_applicant[relationship]" class="form-select">
                                <option value="">Select</option>
                                @foreach(['Spouse', 'Father', 'Mother', 'Son', 'Daughter', 'Brother', 'Sister', 'Business Partner', 'Other'] as $rel)
                                    <option value="{{ $rel }}" @selected(old('co_applicant.relationship') === $rel)>{{ $rel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Personal Email</label>
                            <input type="email" name="co_applicant[email]" class="form-control" value="{{ old('co_applicant.email') }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Residence & Employment Details --}}
        <div class="dist-card" style="border-top:3px solid #7c3aed;">
            <div class="dist-card-hdr">
                <div class="dist-hdr-left">
                    <span class="dist-icon-box" style="background:#f3e8ff;color:#7c3aed;">
                        <i class="bi bi-house-door-fill"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold" style="color:#0f172a;">Residence &amp; Employment Details</h6>
                        <div class="small text-muted" style="font-size:.76rem;">Addresses, occupation, experience &amp; income profile</div>
                    </div>
                </div>
                <span class="dist-step-pill" style="background:#f3e8ff;color:#7c3aed;">Step 3 of 6</span>
            </div>
            <div class="card-body p-4">
                <div class="dist-subhdr"><i class="bi bi-geo-alt-fill" style="color:#7c3aed;"></i> Residence</div>
                <div class="row g-3 mb-4">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Present Address</label>
                        <input type="text" name="residence[present_address]" class="form-control" value="{{ old('residence.present_address') }}" placeholder="Enter present address">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Present Pincode</label>
                        <input type="text" name="residence[present_pincode]" class="form-control" maxlength="6" inputmode="numeric" value="{{ old('residence.present_pincode') }}" placeholder="Pincode">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Years at Residence</label>
                        <input type="text" name="residence[years_applicant]" class="form-control" value="{{ old('residence.years_applicant') }}" placeholder="Years">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Permanent Pincode</label>
                        <input type="text" name="residence[permanent_pincode]" class="form-control" maxlength="6" inputmode="numeric" value="{{ old('residence.permanent_pincode') }}" placeholder="Pincode">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Permanent Address</label>
                        <input type="text" name="residence[permanent_address]" class="form-control" value="{{ old('residence.permanent_address') }}" placeholder="Enter permanent address">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Residence Note</label>
                        <input type="text" name="residence[note_applicant]" class="form-control" value="{{ old('residence.note_applicant') }}" placeholder="Optional residence note">
                    </div>
                </div>

                <div class="dist-subhdr pt-3 border-top"><i class="bi bi-briefcase-fill" style="color:#7c3aed;"></i> Employment &amp; Income</div>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Employment Type</label>
                        <select name="employment[type_applicant]" class="form-select">
                            <option value="">Select</option>
                            @foreach(['Salaried', 'Self-Employed', 'Business', 'Professional'] as $et)
                                <option value="{{ $et }}" @selected(old('employment.type_applicant') === $et)>{{ $et }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Employer / Business Name</label>
                        <input type="text" name="employment[employer_applicant]" class="form-control" value="{{ old('employment.employer_applicant') }}" placeholder="Company / business name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Designation</label>
                        <input type="text" name="employment[designation_applicant]" class="form-control" value="{{ old('employment.designation_applicant') }}" placeholder="Designation">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Industry</label>
                        <input type="text" name="employment[industry_applicant]" class="form-control" value="{{ old('employment.industry_applicant') }}" placeholder="e.g. IT, Manufacturing">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Total Exp (Yrs)</label>
                        <input type="text" name="employment[total_exp_applicant]" class="form-control" value="{{ old('employment.total_exp_applicant') }}" placeholder="Years">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Present Exp (Yrs)</label>
                        <input type="text" name="employment[present_exp_applicant]" class="form-control" value="{{ old('employment.present_exp_applicant') }}" placeholder="Years">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Monthly Income (₹)</label>
                        <input type="text" name="employment[income_applicant]" class="form-control js-dist-num" inputmode="decimal" value="{{ old('employment.income_applicant') }}" placeholder="0.00">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Rental Income (₹)</label>
                        <input type="text" name="employment[rental_income_applicant]" class="form-control js-dist-num" inputmode="decimal" value="{{ old('employment.rental_income_applicant') }}" placeholder="0.00">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Office Address</label>
                        <input type="text" name="employment[office_address]" class="form-control" value="{{ old('employment.office_address') }}" placeholder="Office address">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Employment Note</label>
                        <input type="text" name="employment[note_applicant]" class="form-control" value="{{ old('employment.note_applicant') }}" placeholder="Optional employment note">
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Collateral & References --}}
        <div class="dist-card" style="border-top:3px solid #0284c7;">
            <div class="dist-card-hdr">
                <div class="dist-hdr-left">
                    <span class="dist-icon-box" style="background:#e0f2fe;color:#0284c7;">
                        <i class="bi bi-building-fill-check"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold" style="color:#0f172a;">Property / Collateral &amp; References</h6>
                        <div class="small text-muted" style="font-size:.76rem;">Collateral details and personal/business references</div>
                    </div>
                </div>
                <span class="dist-step-pill" style="background:#e0f2fe;color:#0284c7;">Step 4 of 6</span>
            </div>
            <div class="card-body p-4">
                <div class="dist-subhdr"><i class="bi bi-houses-fill" style="color:#0284c7;"></i> Property / Collateral</div>
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Collateral Type</label>
                        <select name="collateral[type]" class="form-select">
                            <option value="">Select</option>
                            @foreach(['Residential Plot', 'Independent House', 'Apartment / Flat', 'Commercial Property', 'Industrial Property', 'Unsecured / None'] as $ct)
                                <option value="{{ $ct }}" @selected(old('collateral.type') === $ct)>{{ $ct }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Khata</label>
                        <select name="collateral[khata]" class="form-select">
                            <option value="">Select</option>
                            @foreach(['A Khata', 'B Khata', 'E Khata', 'Panchayat', 'Other'] as $kh)
                                <option value="{{ $kh }}" @selected(old('collateral.khata') === $kh)>{{ $kh }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Property Address</label>
                        <input type="text" name="collateral[address]" class="form-control" value="{{ old('collateral.address') }}" placeholder="Property address">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Area (Sq.ft)</label>
                        <input type="text" name="collateral[area]" class="form-control" value="{{ old('collateral.area') }}" placeholder="e.g. 1200 sq.ft">
                    </div>
                </div>
                <div class="row g-3 pt-2 border-top">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Reference 1 Name</label>
                        <input type="text" name="references[ref1_name]" class="form-control" value="{{ old('references.ref1_name') }}" placeholder="Reference 1 name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Reference 1 Mobile</label>
                        <input type="text" name="references[ref1_mobile]" class="form-control" maxlength="10" inputmode="numeric" value="{{ old('references.ref1_mobile') }}">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Reference 1 Address</label>
                        <input type="text" name="references[ref1_address]" class="form-control" value="{{ old('references.ref1_address') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Reference 2 Name</label>
                        <input type="text" name="references[ref2_name]" class="form-control" value="{{ old('references.ref2_name') }}" placeholder="Reference 2 name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Reference 2 Mobile</label>
                        <input type="text" name="references[ref2_mobile]" class="form-control" maxlength="10" inputmode="numeric" value="{{ old('references.ref2_mobile') }}">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Reference 2 Address</label>
                        <input type="text" name="references[ref2_address]" class="form-control" value="{{ old('references.ref2_address') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Recommendation & Banking Details --}}
        <div class="dist-card" style="border-top:3px solid #d97706;">
            <div class="dist-card-hdr">
                <div class="dist-hdr-left">
                    <span class="dist-icon-box" style="background:#fef3c7;color:#d97706;">
                        <i class="bi bi-bank2"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold" style="color:#0f172a;">Recommendation &amp; Banking Details</h6>
                        <div class="small text-muted" style="font-size:.76rem;">Lender login, sanction details, credit score &amp; banker contact</div>
                    </div>
                </div>
                <span class="dist-step-pill" style="background:#fef3c7;color:#b45309;">Step 5 of 6</span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Lender / Bank <span class="text-danger">*</span></label>
                        <select name="lender_name" class="form-select" required>
                            <option value="">Select lender</option>
                            @foreach($lenders as $l)
                                <option value="{{ $l }}" @selected(old('lender_name') === $l)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Bank Branch</label>
                        <input type="text" name="bank_branch" class="form-control" maxlength="120" value="{{ old('bank_branch') }}" placeholder="Lender branch">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Bank Login ID / Application Ref <span class="text-danger">*</span></label>
                        <input type="text" name="bank_login_id" class="form-control" required maxlength="100" value="{{ old('bank_login_id') }}" placeholder="e.g. HDFC-2026-001">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Login Date</label>
                        <input type="date" name="login_date" class="form-control" value="{{ old('login_date', now()->toDateString()) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Sanctioned Amount (₹) <span class="text-danger">*</span></label>
                        <input type="text" name="sanction_amount" id="distSancAmt" class="form-control js-dist-num" required inputmode="decimal" autocomplete="off" value="{{ old('sanction_amount') }}" placeholder="e.g. 5000000">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Sanction Date</label>
                        <input type="date" name="sanction_date" class="form-control" value="{{ old('sanction_date', now()->toDateString()) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Credit Score (CIBIL / Equifax)</label>
                        <input type="text" name="credit_score" class="form-control" maxlength="10" inputmode="numeric" value="{{ old('credit_score') }}" placeholder="e.g. 765">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Banker Name</label>
                        <input type="text" name="banker_name" class="form-control" maxlength="120" value="{{ old('banker_name') }}" placeholder="Banker name">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Banker Contact</label>
                        <input type="text" name="banker_contact" class="form-control" maxlength="20" value="{{ old('banker_contact') }}" placeholder="Phone number">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Banker Mail</label>
                        <input type="email" name="banker_email" class="form-control" maxlength="150" value="{{ old('banker_email') }}" placeholder="banker@bank.com">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recommendation Remarks</label>
                        <textarea name="reco_remarks" class="form-control" rows="2" maxlength="2000" placeholder="Optional recommendation remarks">{{ old('reco_remarks') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- 6. Disbursement Details --}}
        <div class="dist-card mb-4" style="border-top:3px solid #059669;">
            <div class="dist-card-hdr">
                <div class="dist-hdr-left">
                    <span class="dist-icon-box" style="background:#dcfce7;color:#15803d;">
                        <i class="bi bi-cash-stack"></i>
                    </span>
                    <div>
                        <h6 class="mb-0 fw-bold" style="color:#0f172a;">Disbursement Details (Direct to PMS Review)</h6>
                        <div class="small text-muted" style="font-size:.76rem;">Disbursed amount, pay-in / payout terms &amp; instant revenue preview</div>
                    </div>
                </div>
                <span class="dist-step-pill" style="background:#dcfce7;color:#15803d;">Step 6 of 6</span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Disbursed Amount (₹) <span class="text-danger">*</span></label>
                        <input type="text" name="disbursed_amount" id="distDisbAmt" class="form-control js-dist-num js-dist-calc" required inputmode="decimal" autocomplete="off" value="{{ old('disbursed_amount') }}" placeholder="e.g. 5000000">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Disbursement Date <span class="text-danger">*</span></label>
                        <input type="date" name="disbursed_on" class="form-control" required value="{{ old('disbursed_on', now()->toDateString()) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">UTR / Bank Reference <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="text" name="bank_reference" class="form-control" maxlength="100" value="{{ old('bank_reference') }}" placeholder="Auto-generated if blank">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Pay-in % <span class="text-danger">*</span></label>
                        <input type="text" name="payin_pct" id="distPayinPct" class="form-control js-dist-num js-dist-calc" required inputmode="decimal" autocomplete="off" value="{{ old('payin_pct', $defaultPayin) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Payout % <span class="text-danger">*</span></label>
                        <input type="text" name="payout_pct" id="distPayoutPct" class="form-control js-dist-num js-dist-calc" required inputmode="decimal" autocomplete="off" value="{{ old('payout_pct', $defaultPayout) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Disbursement Note <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="text" name="note" class="form-control" maxlength="2000" value="{{ old('note') }}" placeholder="Optional disbursement remarks">
                    </div>
                </div>

                <div class="p-3 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                    <div>
                        <div class="small text-muted" style="font-size:.72rem;">Pay-in Amount</div>
                        <div class="fw-bold" id="distCalcPayin" style="color:#065f46;font-size:1rem;">₹ 0.00</div>
                    </div>
                    <div>
                        <div class="small text-muted" style="font-size:.72rem;">Payout Amount</div>
                        <div class="fw-bold" id="distCalcPayout" style="color:#c2410c;font-size:1rem;">₹ 0.00</div>
                    </div>
                    <div>
                        <div class="small text-muted" style="font-size:.72rem;">Net Revenue</div>
                        <div class="fw-bold" id="distCalcNet" style="color:#0f172a;font-size:1rem;">₹ 0.00</div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-3 px-4 border-top d-flex align-items-center justify-content-end gap-2">
                <a href="{{ route('goal.cases.index') }}" class="btn btn-outline-secondary px-3" style="border-radius:8px;font-weight:600;">Cancel</a>
                <button type="submit" class="btn px-4 text-white" style="background:#059669;border-color:#059669;border-radius:8px;font-weight:600;">
                    <i class="bi bi-send-check me-1"></i> Create &amp; Send to PMS Review
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const disbEl = document.getElementById('distDisbAmt');
    const payinEl = document.getElementById('distPayinPct');
    const payoutEl = document.getElementById('distPayoutPct');
    const dobEl = document.getElementById('distAppDob');
    const ageEl = document.getElementById('distAppAge');
    const fmt = (n) => '₹ ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function calcAge() {
        if (!dobEl || !ageEl || !dobEl.value) return;
        const d = new Date(dobEl.value);
        if (isNaN(d.getTime())) return;
        const today = new Date();
        let age = today.getFullYear() - d.getFullYear();
        const m = today.getMonth() - d.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < d.getDate())) age--;
        ageEl.value = age >= 0 ? String(age) : '';
    }
    if (dobEl) { dobEl.addEventListener('change', calcAge); calcAge(); }

    function recalc() {
        const d = parseFloat(String(disbEl?.value || '').replace(/,/g, '')) || 0;
        const pi = parseFloat(String(payinEl?.value || '')) || 0;
        const po = parseFloat(String(payoutEl?.value || '')) || 0;
        const piAmt = +(d * pi / 100).toFixed(2);
        const poAmt = +(d * po / 100).toFixed(2);
        document.getElementById('distCalcPayin').textContent = fmt(piAmt);
        document.getElementById('distCalcPayout').textContent = fmt(poAmt);
        document.getElementById('distCalcNet').textContent = fmt(piAmt - poAmt);
    }

    document.querySelectorAll('.js-dist-num').forEach(function (el) {
        el.addEventListener('input', function () {
            let v = String(el.value || '').replace(/[^0-9.]/g, '');
            const parts = v.split('.');
            if (parts.length > 2) v = parts[0] + '.' + parts.slice(1).join('');
            if (parts.length === 2 && parts[1].length > 2) v = parts[0] + '.' + parts[1].slice(0, 2);
            if (el.value !== v) el.value = v;
            if (el.classList.contains('js-dist-calc')) recalc();
        });
    });
    recalc();
});
</script>
@endsection
