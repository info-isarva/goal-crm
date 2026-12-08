@php
    /** @var \App\Models\Product|null $product */
    $isEdit = isset($product) && $product;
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
        <label class="form-label">Status</label>
        <div class="status-row">
            <div class="form-check">
                <input type="hidden" name="product_status" value="0">
                <input class="form-check-input" type="checkbox" id="product_status" name="product_status" value="1"
                       @checked((string) old('product_status', $isEdit ? ($product->product_status ? '1' : '0') : '1') === '1')>
                <label class="form-check-label" for="product_status">Active</label>
            </div>
        </div>
    </div>

    <div class="col-12">
        <label class="form-label" for="product_description">Description</label>
        <textarea class="form-control @error('product_description') is-invalid @enderror" id="product_description" name="product_description" rows="2"
                  maxlength="5000" placeholder="Optional short description">{{ old('product_description', $product->product_description ?? '') }}</textarea>
        <div class="field-error {{ $errors->has('product_description') ? 'show' : '' }}" data-error-for="product_description">{{ $errors->first('product_description') }}</div>
    </div>
</div>
