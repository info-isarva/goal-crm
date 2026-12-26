@php
    $detail = $user->userDetail;
    $avatarUrl = $user->avatar
        ? asset('assets/employee_profile_image/' . $user->avatar)
        : asset('user-thumbnail.png');
    $savedCountry = old('country', optional($detail)->country ?: 'India');
    $savedState = old('state', optional($detail)->state);
    $needsVerify = $user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail();
    $roleLabel = method_exists($user, 'goalCrmRoleLabel') ? $user->goalCrmRoleLabel() : null;
@endphp

<form id="send-verification" method="post" action="{{ route('verification.send') }}">
    @csrf
</form>

@if (session('status') === 'profile-updated')
    <div class="pf-saved" role="status"><i class="bi bi-check-circle-fill"></i> Your profile has been saved.</div>
@endif

<form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" id="profileForm">
    @csrf
    @method('patch')

    <div class="pf-grid">
        {{-- Left: profile summary + photo --}}
        <aside class="pf-card pf-summary">
            <div class="pf-avatar-wrap">
                <img src="{{ $avatarUrl }}" alt="Profile picture" class="pf-avatar" id="pfAvatarPreview">
                <label for="avatar" class="pf-avatar-btn" title="Change photo" aria-label="Change profile photo">
                    <i class="bi bi-camera-fill"></i>
                </label>
                <input type="file" name="avatar" id="avatar" accept="image/*" hidden>
            </div>
            <p class="pf-name">{{ $user->name }}</p>
            <p class="pf-email">{{ $user->email }}</p>
            @if($roleLabel)
                <span class="pf-role"><i class="bi bi-person-badge"></i> {{ $roleLabel }}</span>
            @endif
            <div class="pf-photo-file" id="pfAvatarFile"></div>
            <div class="pf-photo-hint">Click the camera to change your photo. JPG or PNG.</div>
            @error('avatar')<div class="pf-error">{{ $message }}</div>@enderror

            @if($needsVerify)
                <div class="pf-verify">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>
                        Your email address is not verified.
                        <button type="submit" form="send-verification">Re-send verification email</button>
                        @if (session('status') === 'verification-link-sent')
                            <div class="text-success mt-1">A new verification link has been sent.</div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="pf-meta">
                @if($user->orgUnit)
                    <div class="pf-meta-row"><i class="bi bi-building"></i> {{ $user->orgUnit->name }}</div>
                @endif
                @if(optional($detail)->mobile)
                    <div class="pf-meta-row"><i class="bi bi-telephone"></i> {{ $detail->mobile }}</div>
                @endif
                @if($user->created_at)
                    <div class="pf-meta-row"><i class="bi bi-calendar3"></i> Member since {{ $user->created_at->format('M Y') }}</div>
                @endif
            </div>
        </aside>

        {{-- Right: editable details --}}
        <div class="pf-card">
            <section class="pf-section">
                <div class="pf-section-head">
                    <span class="pf-section-ico"><i class="bi bi-person"></i></span>
                    <div>
                        <h2 class="pf-section-title">Account details</h2>
                        <p class="pf-section-sub">Your name and login email.</p>
                    </div>
                </div>
                <div class="pf-fields">
                    <div class="pf-field">
                        <label for="name">Full name</label>
                        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $user->name) }}" autocomplete="name">
                        @error('name')<div class="pf-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="pf-field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $user->email) }}" autocomplete="username">
                        @error('email')<div class="pf-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>

            <section class="pf-section">
                <div class="pf-section-head">
                    <span class="pf-section-ico"><i class="bi bi-geo-alt"></i></span>
                    <div>
                        <h2 class="pf-section-title">Contact &amp; address</h2>
                        <p class="pf-section-sub">How the team can reach you.</p>
                    </div>
                </div>
                <div class="pf-fields">
                    <div class="pf-field">
                        <label for="mobile">Mobile <span class="req">*</span></label>
                        <input id="mobile" name="mobile" type="text" class="form-control" value="{{ old('mobile', optional($detail)->mobile) }}" autocomplete="tel" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" placeholder="10-digit mobile" required>
                        @error('mobile')<div class="pf-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="pf-field">
                        <label for="city">City</label>
                        <input id="city" name="city" type="text" class="form-control" value="{{ old('city', optional($detail)->city) }}" autocomplete="address-level2">
                        @error('city')<div class="pf-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="pf-field pf-full">
                        <label for="address">Address</label>
                        <input id="address" name="address" type="text" class="form-control" value="{{ old('address', optional($detail)->address) }}" autocomplete="street-address" placeholder="House / street / area">
                        @error('address')<div class="pf-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="pf-field">
                        <label for="country">Country</label>
                        <select class="form-select" id="country" name="country">
                            <option value="">Select country</option>
                            @foreach($countries as $country)
                                <option value="{{ $country }}" @selected($country === $savedCountry)>{{ $country }}</option>
                            @endforeach
                        </select>
                        @error('country')<div class="pf-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="pf-field">
                        <label for="state">State</label>
                        <select id="state" name="state" class="form-select">
                            <option value="">Select state</option>
                        </select>
                        @error('state')<div class="pf-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>

            <div class="pf-actions">
                <a href="{{ route('settings.index') }}" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-custom" style="padding: 8px 26px !important;">
                    <i class="bi bi-check-lg"></i> Save changes
                </button>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
    (function(){
        var statesByCountry = {
            'India': ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Delhi'],
            'United States': ['Alabama','Alaska','Arizona','Arkansas','California','Colorado','Connecticut','Delaware','Florida','Georgia','Hawaii','Idaho','Illinois','Indiana','Iowa','Kansas','Kentucky','Louisiana','Maine','Maryland','Massachusetts','Michigan','Minnesota','Mississippi','Missouri','Montana','Nebraska','Nevada','New Hampshire','New Jersey','New Mexico','New York','North Carolina','North Dakota','Ohio','Oklahoma','Oregon','Pennsylvania','Rhode Island','South Carolina','South Dakota','Tennessee','Texas','Utah','Vermont','Virginia','Washington','West Virginia','Wisconsin','Wyoming'],
            'Canada': ['Alberta','British Columbia','Manitoba','New Brunswick','Newfoundland and Labrador','Nova Scotia','Ontario','Prince Edward Island','Quebec','Saskatchewan'],
            'Australia': ['New South Wales','Queensland','South Australia','Tasmania','Victoria','Western Australia','Australian Capital Territory','Northern Territory'],
            'United Kingdom': ['England','Scotland','Wales','Northern Ireland']
        };

        function populateStates(country, selected) {
            var stateSelect = document.getElementById('state');
            stateSelect.innerHTML = '';
            var list = statesByCountry[country] || [];
            var placeholder = new Option(list.length || selected ? 'Select state' : 'No states available', '');
            stateSelect.appendChild(placeholder);
            if (list.length === 0 && selected) {
                list = [selected]; // keep a saved value for countries without a list
            }
            list.forEach(function (s) {
                stateSelect.appendChild(new Option(s, s, false, selected === s));
            });
            if (window.jQuery) { window.jQuery(stateSelect).trigger('change.select2'); }
        }

        document.addEventListener('DOMContentLoaded', function () {
            var countryEl = document.getElementById('country');
            populateStates(countryEl.value, @json($savedState));
            // Select2 fires jQuery change events, so listen through jQuery when it is present.
            var onCountry = function () { populateStates(countryEl.value, ''); };
            if (window.jQuery) { window.jQuery(countryEl).on('change', onCountry); }
            else { countryEl.addEventListener('change', onCountry); }

            // Live preview for a newly chosen photo.
            var fileInput = document.getElementById('avatar');
            fileInput.addEventListener('change', function () {
                var file = fileInput.files && fileInput.files[0];
                document.getElementById('pfAvatarFile').textContent = file ? file.name + ' — click Save to apply' : '';
                if (file && file.type.indexOf('image/') === 0) {
                    var reader = new FileReader();
                    reader.onload = function (e) { document.getElementById('pfAvatarPreview').src = e.target.result; };
                    reader.readAsDataURL(file);
                }
            });
        });
    })();
</script>
@endpush
