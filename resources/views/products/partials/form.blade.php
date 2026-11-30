@php
    /** @var \App\Models\Product|null $product */
    $isEdit = isset($product) && $product;
    $currentUser = $currentUser ?? auth()->user();
    $hasProjectDetail = filled(old('project_detail', $product->project_detail ?? ''));
@endphp

@if(session('success'))
    <div class="alert alert-success py-2 d-flex align-items-center gap-2 mb-2"><i class="bi bi-check-circle"></i> {{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger py-2 mb-2">
        <div class="d-flex align-items-center gap-2"><i class="bi bi-exclamation-triangle"></i> Please fix the highlighted fields.</div>
    </div>
@endif

<div class="row product-form-grid">
    <div class="col-md-6 col-lg-compact">
        <label class="form-label" for="product_name">Product name <span class="text-danger">*</span></label>
        <div class="field-icon">
            <i class="bi bi-box-seam"></i>
            <input type="text" class="form-control @error('product_name') is-invalid @enderror" id="product_name" name="product_name"
                   value="{{ old('product_name', $product->product_name ?? '') }}" maxlength="150" placeholder="e.g. Home Loan"
                   data-required="true" data-label="Product name">
        </div>
        <div class="field-error {{ $errors->has('product_name') ? 'show' : '' }}" data-error-for="product_name">{{ $errors->first('product_name') }}</div>
    </div>
    <div class="col-md-6 col-lg-compact">
        <label class="form-label" for="product_code">Product code <span class="text-danger">*</span></label>
        <div class="field-icon">
            <i class="bi bi-hash"></i>
            <input type="text" class="form-control @error('product_code') is-invalid @enderror" id="product_code" name="product_code"
                   value="{{ old('product_code', $product->product_code ?? '') }}" maxlength="150" placeholder="e.g. HL-001"
                   data-required="true" data-label="Product code">
        </div>
        <div class="field-error {{ $errors->has('product_code') ? 'show' : '' }}" data-error-for="product_code">{{ $errors->first('product_code') }}</div>
    </div>
    <div class="col-md-6 col-lg-compact">
        <label class="form-label" for="product_type">Type <span class="text-danger">*</span></label>
        <select class="form-select js-select2 @error('product_type') is-invalid @enderror" id="product_type" name="product_type"
                data-search="false" data-allow-clear="false" data-required="true" data-label="Type">
            <option value="default" @selected(old('product_type', $product->product_type ?? 'default') === 'default')>Default</option>
            <option value="product" @selected(old('product_type', $product->product_type ?? 'default') === 'product')>Product</option>
        </select>
        <div class="field-error {{ $errors->has('product_type') ? 'show' : '' }}" data-error-for="product_type">{{ $errors->first('product_type') }}</div>
    </div>

    <div class="col-md-6 col-lg-compact">
        <div class="field-manage">
            <label class="form-label" for="product_category_id">Category <span class="text-danger">*</span></label>
            <a href="{{ route('product_categories.index') }}" class="text-decoration-none" target="_blank" rel="noopener">Manage</a>
        </div>
        <select class="form-select js-select2 @error('product_category_id') is-invalid @enderror" id="product_category_id" name="product_category_id"
                data-placeholder="Select category" data-allow-clear="false" data-required="true" data-label="Category">
            <option value="">Select category</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('product_category_id', $product->product_category_id ?? '') === (string) $category->id)>
                    {{ $category->category_name }}
                </option>
            @endforeach
        </select>
        <div class="field-error {{ $errors->has('product_category_id') ? 'show' : '' }}" data-error-for="product_category_id">{{ $errors->first('product_category_id') }}</div>
    </div>
    <div class="col-md-6 col-lg-compact">
        <label class="form-label" for="product_owner_id">Product owner <span class="text-danger">*</span></label>
        <select class="form-select js-select2 @error('product_owner_id') is-invalid @enderror" id="product_owner_id" name="product_owner_id"
                data-placeholder="Select owner" data-allow-clear="false" data-required="true" data-label="Product owner">
            <option value="">Select owner</option>
            @foreach($users as $user)
                @php
                    $selectedOwner = old(
                        'product_owner_id',
                        $product->product_owner_id ?? ($currentUser->id ?? null)
                    );
                    $role = strtoupper((string) ($user->job_role ?: ''));
                @endphp
                <option value="{{ $user->id }}" @selected((string) $selectedOwner === (string) $user->id)>
                    {{ $user->name }}{{ $role ? ' ('.$role.')' : '' }}
                </option>
            @endforeach
        </select>
        <div class="field-error {{ $errors->has('product_owner_id') ? 'show' : '' }}" data-error-for="product_owner_id">{{ $errors->first('product_owner_id') }}</div>
    </div>
    <div class="col-md-6 col-lg-compact">
        <label class="form-label" for="unit_price">Unit price <span class="text-danger">*</span></label>
        <div class="field-icon">
            <i class="bi bi-currency-rupee"></i>
            <input type="number" step="0.01" min="0" class="form-control @error('unit_price') is-invalid @enderror" id="unit_price" name="unit_price"
                   value="{{ old('unit_price', $product->unit_price ?? '') }}" placeholder="0.00"
                   data-required="true" data-label="Unit price">
        </div>
        <div class="field-error {{ $errors->has('unit_price') ? 'show' : '' }}" data-error-for="unit_price">{{ $errors->first('unit_price') }}</div>
    </div>

    <div class="col-md-6 col-lg-compact">
        <label class="form-label" for="commission_rate">Commission (%)</label>
        <div class="field-icon">
            <i class="bi bi-percent"></i>
            <input type="number" step="0.01" min="0" max="100" class="form-control @error('commission_rate') is-invalid @enderror" id="commission_rate" name="commission_rate"
                   value="{{ old('commission_rate', $product->commission_rate ?? '') }}" placeholder="Optional">
        </div>
        <div class="field-error {{ $errors->has('commission_rate') ? 'show' : '' }}" data-error-for="commission_rate">{{ $errors->first('commission_rate') }}</div>
    </div>
    <div class="col-md-6 col-lg-compact js-tax-field">
        <div class="field-manage">
            <label class="form-label" for="tax_rate_id">Tax</label>
            <a href="{{ route('tax_rates.index') }}" class="text-decoration-none" target="_blank" rel="noopener">Manage</a>
        </div>
        <select class="form-select js-select2 @error('tax_rate_id') is-invalid @enderror" id="tax_rate_id" name="tax_rate_id" data-placeholder="Select tax" data-allow-clear="true">
            <option value="">Select tax</option>
            @foreach($taxRates as $tax)
                <option value="{{ $tax->id }}" @selected((string) old('tax_rate_id', $product->tax_rate_id ?? '') === (string) $tax->id)>
                    {{ $tax->name }} ({{ rtrim(rtrim(number_format((float) $tax->rate, 2, '.', ''), '0'), '.') }}{{ $tax->type === 'percentage' ? '%' : '' }})
                </option>
            @endforeach
        </select>
        <div class="field-error {{ $errors->has('tax_rate_id') ? 'show' : '' }}" data-error-for="tax_rate_id">{{ $errors->first('tax_rate_id') }}</div>
        <div class="form-text" id="tax_rate_hint">
            @if($taxRates->isEmpty())
                No taxes yet — <a href="{{ route('tax_rates.index') }}">add a tax rate</a>.
            @else
                Enable Taxable to choose a rate.
            @endif
        </div>
    </div>
    <div class="col-md-6 col-lg-compact">
        <label class="form-label">Status</label>
        <div class="status-row">
            <div class="form-check">
                <input type="hidden" name="product_status" value="0">
                <input class="form-check-input" type="checkbox" id="product_status" name="product_status" value="1"
                       @checked((string) old('product_status', $isEdit ? ($product->product_status ? '1' : '0') : '1') === '1')>
                <label class="form-check-label" for="product_status">Active</label>
            </div>
            <div class="form-check">
                <input type="hidden" name="tax_status" value="0">
                <input class="form-check-input" type="checkbox" id="tax_status" name="tax_status" value="1"
                       @checked((string) old('tax_status', $isEdit ? ($product->tax_status ? '1' : '0') : '0') === '1')>
                <label class="form-check-label" for="tax_status">Taxable</label>
            </div>
        </div>
    </div>

    <div class="col-12">
        <label class="form-label" for="product_description">Description</label>
        <textarea class="form-control @error('product_description') is-invalid @enderror" id="product_description" name="product_description" rows="2"
                  maxlength="5000" placeholder="Optional short description">{{ old('product_description', $product->product_description ?? '') }}</textarea>
        <div class="field-error {{ $errors->has('product_description') ? 'show' : '' }}" data-error-for="product_description">{{ $errors->first('product_description') }}</div>
    </div>

    <div class="col-12">
        <details class="optional-block" @if($hasProjectDetail || $errors->has('project_detail')) open @endif>
            <summary>
                <span class="opt-left"><i class="bi bi-file-richtext"></i> Project detail <span class="opt-hint">(optional)</span></span>
                <i class="bi bi-chevron-down opt-chevron"></i>
            </summary>
            <div class="optional-body">
                @include('products.partials.project_detail_editor', [
                    'projectDetailValue' => old('project_detail', $product->project_detail ?? ''),
                    'compact' => true,
                ])
                <div class="field-error {{ $errors->has('project_detail') ? 'show' : '' }}" data-error-for="project_detail">{{ $errors->first('project_detail') }}</div>
            </div>
        </details>
    </div>
</div>
