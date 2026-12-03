<div class="cw-cust cw-reco">
    {{-- ========== BM RECO ========== --}}
    <div class="cw-extra-section" id="cwBmReco">
        @php
            $recoStatusUi = $recoStatus ?? (string) ($br['approval_status'] ?? $br['status'] ?? 'Draft');
            if ($recoStatusUi === '' || $recoStatusUi === 'Submitted') {
                $recoStatusUi = $recoStatusUi === 'Submitted' ? 'Pending BM' : 'Draft';
            }
            $recoStatusClass = match ($recoStatusUi) {
                'Pending BM', 'Pending Cluster', 'Submitted' => 'is-submitted',
                'Approved' => 'is-approved',
                'Rejected' => 'is-rejected',
                default => 'is-draft',
            };
            $authName = auth()->user()?->name ?? '';
            // Show who last selected/changed the bank — not whoever is merely viewing.
            $recommendedBy = trim((string) ($br['by'] ?? $br['recommended_by'] ?? ''));
            $fmtRecoAt = static function ($raw): ?string {
                if (! filled($raw)) {
                    return null;
                }
                try {
                    return \Illuminate\Support\Carbon::parse($raw)->timezone(config('app.timezone'))->format('d M Y, h:i a');
                } catch (\Throwable $e) {
                    return (string) $raw;
                }
            };
            $approvedAtUi = $fmtRecoAt($br['approved_at'] ?? null);
            $bmReviewedAtUi = $fmtRecoAt($br['bm_reviewed_at'] ?? null);
            $rejectedAtUi = $fmtRecoAt($br['rejected_at'] ?? null);
            $priorRejection = is_array($br['prior_rejection'] ?? null) ? $br['prior_rejection'] : null;
            $priorRejectedAtUi = $fmtRecoAt($priorRejection['at'] ?? null);
            $showPriorRejection = $priorRejection
                && in_array($recoStatusUi, ['Pending BM', 'Pending Cluster', 'Submitted'], true);
        @endphp
        <div class="cw-reco-banner {{ $recoStatusClass }}">
            <div class="min-w-0">
                <div class="cw-reco-banner-title">
                    @if($recoStatusUi === 'Rejected')
                        <i class="bi bi-x-octagon"></i>
                    @elseif($recoStatusUi === 'Approved')
                        <i class="bi bi-check2-circle"></i>
                    @elseif(in_array($recoStatusUi, ['Pending BM', 'Pending Cluster', 'Submitted'], true))
                        <i class="bi bi-hourglass-split"></i>
                    @else
                        <i class="bi bi-lightbulb"></i>
                    @endif
                    BM Recommendation — Goal Corporation
                    <span class="cw-reco-status {{ $recoStatusClass }}">{{ $recoStatusUi }}</span>
                </div>
                <div class="cw-reco-banner-sub">
                    Proposal brief for <strong>{{ strtoupper($case->customer_name) }}</strong>
                    @if($recoStatusUi === 'Pending BM' || $recoStatusUi === 'Submitted')
                        · Awaiting Branch Manager review
                        @if($showPriorRejection)
                            · Previously rejected — see details below
                        @endif
                    @elseif($recoStatusUi === 'Pending Cluster')
                        · BM approved{{ !empty($br['bm_reviewed_by']) ? ' by '.$br['bm_reviewed_by'] : '' }}
                        @if($bmReviewedAtUi) · {{ $bmReviewedAtUi }} @endif
                        · Awaiting Cluster final approval
                    @elseif($recoStatusUi === 'Approved')
                        · Approved by Cluster{{ !empty($br['approved_by']) ? ' ('.$br['approved_by'].')' : '' }}
                        @if($approvedAtUi) · {{ $approvedAtUi }} @endif
                        · Ready for Banking
                    @elseif($recoStatusUi === 'Rejected')
                        · Revise the recommendation, save, then resubmit for BM review
                    @endif
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('goal.cases.bm-reco.export', $case) }}" class="btn-ghost" style="height:34px;padding:0 12px">
                    <i class="bi bi-file-earmark-pdf"></i> Export PDF
                </a>
            </div>
        </div>

        @if($recoStatusUi === 'Rejected')
        <div class="cw-reco-reject-notice" role="status">
            <div class="cw-reco-reject-notice-icon" aria-hidden="true"><i class="bi bi-exclamation-octagon"></i></div>
            <div class="cw-reco-reject-notice-body">
                <div class="cw-reco-reject-notice-title">Recommendation rejected</div>
                <div class="cw-reco-reject-notice-meta">
                    @if(!empty($br['rejected_by']))
                        By <strong>{{ $br['rejected_by'] }}</strong>
                        @if(!empty($br['rejected_stage']))
                            ({{ $br['rejected_stage'] === 'bm' ? 'BM' : 'Cluster' }})
                        @endif
                    @else
                        By BM / Cluster
                    @endif
                    @if($rejectedAtUi)
                        · {{ $rejectedAtUi }}
                    @endif
                </div>
                @if(!empty($br['rejection_reason']))
                    <div class="cw-reco-reject-notice-reason">
                        <span class="k">Reason</span>
                        <span class="v">{{ $br['rejection_reason'] }}</span>
                    </div>
                @endif
            </div>
        </div>
        @elseif($showPriorRejection)
        <div class="cw-reco-reject-notice" role="status">
            <div class="cw-reco-reject-notice-icon" aria-hidden="true"><i class="bi bi-exclamation-octagon"></i></div>
            <div class="cw-reco-reject-notice-body">
                <div class="cw-reco-reject-notice-title">Previously rejected — resubmitted for review</div>
                <div class="cw-reco-reject-notice-meta">
                    @if(!empty($priorRejection['by']))
                        By <strong>{{ $priorRejection['by'] }}</strong>
                        @if(!empty($priorRejection['stage']))
                            ({{ $priorRejection['stage'] === 'bm' ? 'BM' : 'Cluster' }})
                        @endif
                    @else
                        By BM / Cluster
                    @endif
                    @if($priorRejectedAtUi)
                        · {{ $priorRejectedAtUi }}
                    @endif
                    @if(!empty($priorRejection['resubmitted_by']))
                        · Resubmitted by <strong>{{ $priorRejection['resubmitted_by'] }}</strong>
                    @endif
                </div>
                @if(!empty($priorRejection['reason']))
                    <div class="cw-reco-reject-notice-reason">
                        <span class="k">Reason</span>
                        <span class="v">{{ $priorRejection['reason'] }}</span>
                    </div>
                @endif
            </div>
        </div>
        @endif

        <div class="cw-reco-top">
            {{-- Borrower Profile --}}
            <div class="cw-card-tw cw-reco-profile">
                <div class="cw-card-head">
                    <span class="cw-ico cw-ico-amber"><i class="bi bi-people"></i></span>
                    <h6 class="cw-card-title">Borrower Profile</h6>
                </div>
                @php
                    $bpFilled = static function ($v): bool {
                        return $v !== null && !(is_string($v) && trim($v) === '');
                    };
                    // Customer Details is source of truth for identity; BM profile only fills gaps / extras.
                    $bpIdentityKeys = ['name', 'age', 'dob', 'pan', 'relationship'];
                    $bpVal = function (string $party, string $key, $fallback = '') use ($br, $bpFilled, $bpIdentityKeys) {
                        $stored = data_get($br, "profile.$party.$key");
                        $isIdentity = in_array($key, $bpIdentityKeys, true);
                        if ($isIdentity && $bpFilled($fallback)) {
                            return $fallback;
                        }
                        if ($bpFilled($stored)) {
                            return $stored;
                        }

                        return $fallback ?? '';
                    };
                    $bpAppDefaults = [
                        'name' => $app['name'] ?? $case->customer_name ?? '',
                        'age' => $app['age'] ?? '',
                        'dob' => $app['dob'] ?? '',
                        'relationship' => $app['relationship'] ?? 'Self',
                        'profession' => $emp['designation_applicant'] ?? ($emp['type_applicant'] ?? ($cd['employment_type'] ?? '')),
                        'gross_income' => $emp['gross_income_applicant'] ?? ($emp['income_applicant'] ?? ($cd['monthly_income'] ?? '')),
                        'net_income' => $emp['income_applicant'] ?? ($cd['monthly_income'] ?? ''),
                        'pan' => $app['pan'] ?? '',
                    ];
                    $bpCoDefaults = [
                        'name' => $co['name'] ?? '',
                        'age' => $co['age'] ?? '',
                        'dob' => $co['dob'] ?? '',
                        'relationship' => $co['relationship'] ?? '',
                        'profession' => $emp['designation_co'] ?? ($emp['type_co'] ?? ''),
                        'gross_income' => $emp['gross_income_co'] ?? ($emp['income_co'] ?? ''),
                        'net_income' => $emp['income_co'] ?? '',
                        'pan' => $co['pan'] ?? '',
                    ];
                @endphp
                <div class="cw-bp-table-wrap">
                    <table class="cw-bp-table">
                        <thead>
                            <tr>
                                <th>Field</th>
                                <th>Applicant</th>
                                <th>Co-Applicant</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach([
                                ['name', 'Name', 'text', 'Enter name'],
                                ['dob', 'DOB', 'date', 'dd-mm-yyyy'],
                                ['age', 'Age', 'age', 'Auto from DOB'],
                                ['relationship', 'Relationship', 'text', 'Relationship'],
                                ['profession', 'Profession', 'text', 'Profession'],
                                ['gross_income', 'Gross Income', 'money', '0.00'],
                                ['net_income', 'Net Income', 'money', '0.00'],
                                ['pan', 'PAN NO', 'text', 'ABCDE1234F'],
                            ] as [$key, $label, $type, $ph])
                                @php
                                    $appVal = $bpVal('applicant', $key, $bpAppDefaults[$key] ?? '');
                                    $coVal = $bpVal('co_applicant', $key, $bpCoDefaults[$key] ?? '');
                                @endphp
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td>
                                        @if($type === 'date')
                                            <div class="cw-input-group">
                                                <span class="cw-input-group-ico"><i class="bi bi-calendar3"></i></span>
                                                <input type="text" class="cw-input js-datepicker js-dob-input" name="bm_reco[profile][applicant][{{ $key }}]"
                                                       value="{{ $appVal }}"
                                                       placeholder="{{ $ph }}" autocomplete="off"
                                                       data-party="bm_applicant" data-min-age="18" {{ $ro }}>
                                            </div>
                                        @elseif($type === 'age')
                                            <input class="cw-input js-age-from-dob" name="bm_reco[profile][applicant][{{ $key }}]"
                                                   value="{{ $appVal }}"
                                                   placeholder="{{ $ph }}" data-party="bm_applicant" readonly tabindex="-1" {{ $ro }}>
                                        @elseif($type === 'money')
                                            <div class="cw-input-group">
                                                <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                                                <input type="text" inputmode="decimal" data-decimals="2" class="cw-input js-decimal"
                                                       name="bm_reco[profile][applicant][{{ $key }}]"
                                                       value="{{ $appVal }}"
                                                       placeholder="{{ $ph }}" {{ $ro }}>
                                            </div>
                                        @else
                                            <input class="cw-input" name="bm_reco[profile][applicant][{{ $key }}]"
                                                   value="{{ $appVal }}"
                                                   placeholder="{{ $ph }}" {{ $ro }}>
                                        @endif
                                    </td>
                                    <td>
                                        @if($type === 'date')
                                            <div class="cw-input-group">
                                                <span class="cw-input-group-ico"><i class="bi bi-calendar3"></i></span>
                                                <input type="text" class="cw-input js-datepicker js-dob-input" name="bm_reco[profile][co_applicant][{{ $key }}]"
                                                       value="{{ $coVal }}"
                                                       placeholder="{{ $ph }}" autocomplete="off"
                                                       data-party="bm_co_applicant" data-min-age="18" {{ $ro }}>
                                            </div>
                                        @elseif($type === 'age')
                                            <input class="cw-input js-age-from-dob" name="bm_reco[profile][co_applicant][{{ $key }}]"
                                                   value="{{ $coVal }}"
                                                   placeholder="{{ $ph }}" data-party="bm_co_applicant" readonly tabindex="-1" {{ $ro }}>
                                        @elseif($type === 'money')
                                            <div class="cw-input-group">
                                                <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                                                <input type="text" inputmode="decimal" data-decimals="2" class="cw-input js-decimal"
                                                       name="bm_reco[profile][co_applicant][{{ $key }}]"
                                                       value="{{ $coVal }}"
                                                       placeholder="{{ $ph }}" {{ $ro }}>
                                            </div>
                                        @else
                                            <input class="cw-input" name="bm_reco[profile][co_applicant][{{ $key }}]"
                                                   value="{{ $coVal }}"
                                                   placeholder="{{ $ph }}" {{ $ro }}>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Requirement --}}
            @php
                $sugBankName = (string) ($br['suggested_bank'] ?? '');
                $sugBankCode = (string) ($br['bank_code'] ?? '');
                $sugBankId = (string) ($br['bank_id'] ?? '');
                $sugBankBranch = (string) ($br['bank_branch'] ?? '');
                $sugBankLabel = $sugBankName !== ''
                    ? ($sugBankCode !== '' ? $sugBankName.' ('.$sugBankCode.')' : $sugBankName)
                    : '';
                $roCore = $roCore ?? $ro;
                $disCore = $disCore ?? $dis;
            @endphp
            <div class="cw-card-tw cw-reco-req">
                <div class="cw-card-head">
                    <span class="cw-ico cw-ico-blue"><i class="bi bi-clipboard-check"></i></span>
                    <h6 class="cw-card-title">Requirement</h6>
                </div>
                <div class="cw-reco-req-body">
                    <div class="cw-reco-bank-block">
                        <div class="cw-reco-bank-title">Bank information</div>
                        <div class="cw-reco-req-bank">
                            <div class="cw-reco-bank-search">
                                <label class="cw-label">Suggested Bank</label>
                                <select id="cwBmSuggestedBank"
                                        class="cw-select js-bank-master-select"
                                        data-select2-skip="1"
                                        data-placeholder="Type bank name or code"
                                        data-allow-clear="true"
                                        data-bank-search-url="{{ route('goal.masters.banks.search') }}"
                                        {{ $disBank ?? $disCore }}>
                                    <option value=""></option>
                                    @if($sugBankId !== '' || $sugBankName !== '')
                                        <option value="{{ $sugBankId !== '' ? $sugBankId : $sugBankName }}"
                                                data-name="{{ $sugBankName }}"
                                                data-code="{{ $sugBankCode }}"
                                                data-branch="{{ $sugBankBranch }}"
                                                selected>{{ $sugBankLabel !== '' ? $sugBankLabel : 'Selected bank' }}</option>
                                    @endif
                                </select>
                                <input type="hidden" name="bm_reco[bank_id]" id="cwBmBankId" value="{{ $sugBankId }}">
                                <input type="hidden" name="bm_reco[suggested_bank]" id="cwBmBankName" value="{{ $sugBankName }}">
                            </div>
                            <div>
                                <label class="cw-label">Bank Name</label>
                                <input class="cw-input" id="cwBmBankNameDisplay" value="{{ $sugBankName }}" placeholder="Fetched from master" readonly tabindex="-1">
                            </div>
                            <div>
                                <label class="cw-label">Bank Code</label>
                                <input class="cw-input" name="bm_reco[bank_code]" id="cwBmBankCode" value="{{ $sugBankCode }}" placeholder="Fetched from master" @if(empty($canEditRecoCore)) readonly tabindex="-1" @endif>
                            </div>
                            <div>
                                <label class="cw-label">Bank Branch</label>
                                <input class="cw-input" name="bm_reco[bank_branch]" id="cwBmBankBranch" value="{{ $sugBankBranch }}" placeholder="Bank branch" {{ $roCore }}>
                            </div>
                        </div>
                        <div class="cw-reco-req-banker">
                            <div>
                                <label class="cw-label">Banker Name</label>
                                <div class="cw-input-group">
                                    <span class="cw-input-group-ico"><i class="bi bi-person"></i></span>
                                    <input class="cw-input" name="bm_reco[banker_name]" id="cwBmBankerName" value="{{ $br['banker_name'] ?? '' }}" placeholder="Enter banker name" {{ $roCore }}>
                                </div>
                            </div>
                            <div>
                                <label class="cw-label">Banker Contact</label>
                                <div class="cw-input-group">
                                    <span class="cw-input-group-ico"><i class="bi bi-telephone"></i></span>
                                    <input class="cw-input js-mobile" name="bm_reco[banker_contact]" id="cwBmBankerContact" value="{{ $br['banker_contact'] ?? '' }}" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" placeholder="10-digit mobile" {{ $roCore }}>
                                </div>
                            </div>
                            <div>
                                <label class="cw-label">Banker Mail</label>
                                <div class="cw-input-group">
                                    <span class="cw-input-group-ico"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="cw-input" name="bm_reco[banker_mail]" id="cwBmBankerMail" value="{{ $br['banker_mail'] ?? '' }}" placeholder="name@bank.com" {{ $roCore }}>
                                </div>
                            </div>
                        </div>
                    </div>

                    @php
                        // Required = customer need (case/lead loan amount). Recommended = BM proposal (separate).
                        $requiredRaw = $br['amount'] ?? $br['required_amount'] ?? null;
                        $recommendedRaw = $br['recommended_amount'] ?? null;
                        // Legacy: older records stored the single amount only under recommended_amount.
                        if (($requiredRaw === null || $requiredRaw === '') && filled($recommendedRaw)
                            && ! array_key_exists('amount', $br) && ! array_key_exists('required_amount', $br)) {
                            $requiredRaw = $recommendedRaw;
                            $recommendedRaw = null;
                        }
                        $requiredNorm = is_string($requiredRaw)
                            ? str_replace([',', ' '], '', trim($requiredRaw))
                            : $requiredRaw;
                        $requiredEmpty = $requiredRaw === null
                            || $requiredRaw === ''
                            || (is_numeric($requiredNorm) && (float) $requiredNorm == 0.0);
                        $requiredAmountValue = ! $requiredEmpty
                            ? $requiredRaw
                            : ($case->loan_amount ?? ($case->lead->loan_amount ?? ''));
                        $recommendedAmountValue = $recommendedRaw ?? '';
                        $recoRequirementValue = filled($br['requirement'] ?? null)
                            ? (string) $br['requirement']
                            : (string) ($case->product ?? '');
                        $requirementOptions = collect($products ?? []);
                        $requirementInMaster = $recoRequirementValue !== ''
                            && $requirementOptions->contains(fn ($p) => $p->product_name === $recoRequirementValue);
                    @endphp
                    <div class="cw-reco-req-top">
                        <div>
                            <label class="cw-label">Required Amount</label>
                            <div class="cw-input-group">
                                <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                                <input type="text" inputmode="decimal" data-decimals="2" class="cw-input js-decimal" id="cwBmRequiredAmount"
                                       name="bm_reco[amount]" value="{{ $requiredAmountValue }}"
                                       placeholder="From lead / case loan amount" {{ $roCore }}>
                            </div>
                            <div class="cw-field-hint">Customer required amount (from lead / case).</div>
                        </div>
                        <div>
                            <label class="cw-label">Recommended Amount</label>
                            <div class="cw-input-group">
                                <span class="cw-input-group-ico font-semibold text-blue-900">₹</span>
                                <input type="text" inputmode="decimal" data-decimals="2" class="cw-input js-decimal" id="cwBmRecommendedAmount"
                                       name="bm_reco[recommended_amount]" value="{{ $recommendedAmountValue }}"
                                       placeholder="Recommended amount" {{ $roCore }}>
                            </div>
                            <div class="cw-field-hint">Optional. If filled, must be ≤ required amount.</div>
                        </div>
                        <div>
                            <label class="cw-label">Requirement</label>
                            <select class="cw-select js-select2" name="bm_reco[requirement]" id="cwBmRequirement"
                                    data-placeholder="Select requirement" data-allow-clear="false" data-search="true" {{ $disCore }}>
                                <option value="">Select requirement</option>
                                @if($recoRequirementValue !== '' && ! $requirementInMaster)
                                    <option value="{{ $recoRequirementValue }}" selected>{{ $recoRequirementValue }}</option>
                                @endif
                                @foreach($requirementOptions as $p)
                                    <option value="{{ $p->product_name }}" @selected($requirementInMaster && $recoRequirementValue === $p->product_name)>{{ $p->product_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="cw-label">Remarks</label>
                        <textarea class="cw-textarea" rows="3" name="bm_reco[remarks]" placeholder="Remarks" {{ $roCore }}>{{ $br['remarks'] ?? '' }}</textarea>
                    </div>

                    @php
                        // Keep saved date; do not invent "today" for every viewer.
                        $recoDatePrefill = filled($br['date'] ?? null) ? (string) $br['date'] : '';
                    @endphp
                    <div class="cw-reco-req-bottom">
                        <div>
                            <label class="cw-label">Bank Recommended by</label>
                            <div class="cw-input-group">
                                <span class="cw-input-group-ico"><i class="bi bi-person"></i></span>
                                <input class="cw-input" name="bm_reco[by]" id="cwBmRecoBy"
                                       value="{{ $recommendedBy }}"
                                       data-auth-name="{{ $authName }}"
                                       placeholder="User who selects the bank" readonly tabindex="-1">
                            </div>
                            <div class="cw-field-hint">Updates when Suggested Bank is selected or changed, then saved.</div>
                        </div>
                        <div>
                            <label class="cw-label">Recommendation Date</label>
                            <div class="cw-input-group">
                                <span class="cw-input-group-ico"><i class="bi bi-calendar3"></i></span>
                                <input type="text" class="cw-input js-datepicker" name="bm_reco[date]" id="cwBmRecoDate"
                                       value="{{ $recoDatePrefill }}" placeholder="dd-mm-yyyy" autocomplete="off" {{ $roCore }}
                                       data-date-locked="0"
                                       data-prev-bank-key="{{ strtolower(trim(($br['bank_id'] ?? '').'|'.($br['suggested_bank'] ?? '').'|'.($br['bank_code'] ?? ''))) }}">
                            </div>
                            <div class="cw-field-hint">Updates when Suggested Bank is selected or changed.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Recommendation Contacts (auto from case team; always readonly) --}}
        @php
            $recoContacts = $recoContacts ?? [
                'bm_name' => $branchManager?->name ?? '',
                'bm_mobile' => $branchManager?->mobile ?? '',
                'sm_name' => '',
                'sm_mobile' => '',
                'rsm_name' => '',
                'rsm_mobile' => '',
                'asm_name' => '',
                'asm_mobile' => '',
            ];
            $ownerRole = strtolower((string) ($case->owner?->job_role ?? ''));
            $ownerType = (int) ($case->owner?->crm_role_type ?? -1);
            if ($case->owner) {
                if ($ownerType === 11 || $ownerRole === 'sm') {
                    $recoContacts['sm_name'] = $recoContacts['sm_name'] ?: $case->owner->name;
                    $recoContacts['sm_mobile'] = $recoContacts['sm_mobile'] ?: preg_replace('/\D+/', '', (string) ($case->owner->mobile ?? ''));
                } elseif ($ownerType === 12 || $ownerRole === 'ssm') {
                    $recoContacts['rsm_name'] = $recoContacts['rsm_name'] ?: $case->owner->name;
                    $recoContacts['rsm_mobile'] = $recoContacts['rsm_mobile'] ?: preg_replace('/\D+/', '', (string) ($case->owner->mobile ?? ''));
                } elseif ($ownerType === 10 || $ownerRole === 'jsm') {
                    $recoContacts['asm_name'] = $recoContacts['asm_name'] ?: $case->owner->name;
                    $recoContacts['asm_mobile'] = $recoContacts['asm_mobile'] ?: preg_replace('/\D+/', '', (string) ($case->owner->mobile ?? ''));
                }
            }
        @endphp
        <div class="cw-card-tw">
            <div class="cw-card-head cw-card-head-soft">
                <span class="cw-ico cw-ico-green"><i class="bi bi-person-plus"></i></span>
                <div>
                    <h6 class="cw-card-title mb-0">Recommendation Contacts</h6>
                    <div class="cw-card-sub">Auto-filled from case team · read only</div>
                </div>
            </div>
            <div class="cw-reco-contacts">
                <div class="cw-reco-contact-col">
                    <div class="cw-field-row">
                        <label class="cw-label-inline">BM Name</label>
                        <input class="cw-input is-autofill" name="bm_reco[contacts][bm_name]" value="{{ $recoContacts['bm_name'] }}" placeholder="Not on this case" readonly>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">BM Contact Number</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-telephone"></i></span>
                            <input class="cw-input is-autofill" name="bm_reco[contacts][bm_mobile]" value="{{ $recoContacts['bm_mobile'] }}" maxlength="10" placeholder="Not on this case" readonly>
                        </div>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">SSM Name</label>
                        <input class="cw-input is-autofill" name="bm_reco[contacts][rsm_name]" value="{{ $recoContacts['rsm_name'] }}" placeholder="Not on this case" readonly>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">SSM Contact Number</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-telephone"></i></span>
                            <input class="cw-input is-autofill" name="bm_reco[contacts][rsm_mobile]" value="{{ $recoContacts['rsm_mobile'] }}" maxlength="10" placeholder="Not on this case" readonly>
                        </div>
                    </div>
                </div>
                <div class="cw-reco-contact-col">
                    <div class="cw-field-row">
                        <label class="cw-label-inline">SM Name</label>
                        <input class="cw-input is-autofill" name="bm_reco[contacts][sm_name]" value="{{ $recoContacts['sm_name'] }}" placeholder="Not on this case" readonly>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">SM Contact Number</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-telephone"></i></span>
                            <input class="cw-input is-autofill" name="bm_reco[contacts][sm_mobile]" value="{{ $recoContacts['sm_mobile'] }}" maxlength="10" placeholder="Not on this case" readonly>
                        </div>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">JSM Name</label>
                        <input class="cw-input is-autofill" name="bm_reco[contacts][asm_name]" value="{{ $recoContacts['asm_name'] }}" placeholder="Not on this case" readonly>
                    </div>
                    <div class="cw-field-row">
                        <label class="cw-label-inline">JSM Contact Number</label>
                        <div class="cw-input-group">
                            <span class="cw-input-group-ico"><i class="bi bi-telephone"></i></span>
                            <input class="cw-input is-autofill" name="bm_reco[contacts][asm_mobile]" value="{{ $recoContacts['asm_mobile'] }}" maxlength="10" placeholder="Not on this case" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Existing HL (BT Source) lives on Customer tab — see partials/existing_hl_bt.blade.php --}}

    {{-- ========== EQUIFAX ========== --}}
    @php
        $equifax = data_get($br, 'equifax', []) ?: [];
        $hasEquifaxFile = filled($equifax['path'] ?? null);
        $hasEquifaxData = filled($equifax['score'] ?? null) || filled($equifax['notes'] ?? null);
        $equifaxReceived = ! empty($equifax['received']) || filled($equifax['recorded_at'] ?? null) || $hasEquifaxFile || $hasEquifaxData;
        $equifaxWhen = $equifax['recorded_at'] ?? ($equifax['uploaded_at'] ?? null);
        $equifaxBy = $equifax['recorded_by'] ?? ($equifax['uploaded_by'] ?? null);
        $equifaxWhenFmt = null;
        if (! empty($equifaxWhen)) {
            try { $equifaxWhenFmt = \Carbon\Carbon::parse($equifaxWhen)->format('d M Y H:i'); } catch (\Throwable) { $equifaxWhenFmt = (string) $equifaxWhen; }
        }
    @endphp
    <div class="cw-extra-section" id="cwEquifax">
        <div class="cw-card-tw cw-card-soft">
            <div class="cw-card-head cw-card-head-soft cw-equifax-head">
                <div class="cw-equifax-head-left">
                    <span class="cw-ico cw-ico-amber"><i class="bi bi-file-earmark-lock"></i></span>
                    <h6 class="cw-card-title">Equifax / Credit Bureau</h6>
                    @if($equifaxReceived)
                        <span class="cw-equifax-pill is-saved"><i class="bi bi-check2-circle"></i> Saved</span>
                    @else
                        <span class="cw-equifax-pill">Not recorded</span>
                    @endif
                </div>
                <div class="cw-equifax-head-right">
                    @if($equifaxReceived && ($equifaxWhenFmt || $equifaxBy))
                        <span class="cw-equifax-meta">
                            {{ $equifaxWhenFmt }}
                            @if($equifaxBy) · {{ $equifaxBy }} @endif
                        </span>
                    @endif
                    @if($hasEquifaxFile)
                        <a href="{{ route('goal.cases.bm-reco.equifax.download', $case) }}" target="_blank" rel="noopener" class="btn-ghost cw-equifax-view">
                            <i class="bi bi-eye"></i>
                            <span class="cw-equifax-view-name">{{ $equifax['file_name'] ?? 'View report' }}</span>
                        </a>
                    @endif
                    @if($canEdit && $equifaxReceived)
                        <button type="submit" form="cwEquifaxRemoveForm" class="btn btn-outline-danger btn-sm js-cw-equifax-clear cw-equifax-clear"
                                data-swal-title="Clear Equifax?"
                                data-swal-text="This removes the uploaded file and any entered bureau data.">
                            <i class="bi bi-x-lg"></i> Clear
                        </button>
                    @endif
                </div>
            </div>

            @if($equifaxReceived && ($hasEquifaxData || $hasEquifaxFile) && ! $canEdit)
                <div class="cw-equifax-readonly">
                    @if(filled($equifax['score'] ?? null))
                        <div><span class="cw-equifax-ro-label">Score / Ref</span> {{ $equifax['score'] }}</div>
                    @endif
                    @if(filled($equifax['notes'] ?? null))
                        <div class="cw-equifax-ro-notes">{{ $equifax['notes'] }}</div>
                    @endif
                    @if(! $hasEquifaxData && $hasEquifaxFile)
                        <div class="cw-equifax-hint">Report file attached — open View to see it.</div>
                    @endif
                </div>
            @endif

            @if($canEdit)
                <div class="cw-reco-col-grid cw-equifax-fields">
                    <div>
                        <label class="cw-label" for="cwEquifaxScore">Score / Reference</label>
                        <input type="text" id="cwEquifaxScore" name="score" form="cwEquifaxUploadForm"
                               class="cw-input cw-input-soft" maxlength="80"
                               value="{{ old('score', $equifax['score'] ?? '') }}"
                               placeholder="e.g. 742 / EQX-12345">
                    </div>
                    <div>
                        <label class="cw-label" for="cwEquifaxFile">{{ $hasEquifaxFile ? 'Replace file' : 'Upload Equifax PDF / image' }}</label>
                        <label class="cw-file-pick" for="cwEquifaxFile">
                            <input type="file" id="cwEquifaxFile" name="file" form="cwEquifaxUploadForm"
                                   class="cw-file-pick-input js-cw-equifax-file"
                                   accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*">
                            <span class="cw-file-pick-btn"><i class="bi bi-upload"></i> Choose file</span>
                            <span class="cw-file-pick-name js-cw-equifax-file-name">{{ $hasEquifaxFile ? ($equifax['file_name'] ?? 'Current file kept') : 'No file chosen' }}</span>
                        </label>
                    </div>
                    <div class="cw-reco-col-span">
                        <label class="cw-label" for="cwEquifaxNotes">Bureau data / notes</label>
                        <textarea id="cwEquifaxNotes" name="notes" form="cwEquifaxUploadForm"
                                  class="cw-textarea cw-textarea-soft" rows="3" maxlength="2000"
                                  placeholder="Enter Equifax / bureau findings if you are not uploading a file">{{ old('notes', $equifax['notes'] ?? '') }}</textarea>
                    </div>
                    <div class="cw-reco-col-span cw-equifax-footer">
                        <p class="cw-equifax-hint">Upload a report, enter score / notes, or both — then save.</p>
                        <button type="submit" form="cwEquifaxUploadForm" class="btn-save">
                            <i class="bi bi-check2"></i> {{ $equifaxReceived ? 'Update Equifax' : 'Save Equifax' }}
                        </button>
                    </div>
                </div>
            @elseif(! $equifaxReceived)
                <div class="cw-equifax-empty">No Equifax report or bureau data yet.</div>
            @endif
        </div>
    </div>

    {{-- Collateral lives on Customer tab — see customer_fields.blade.php --}}
</div>
