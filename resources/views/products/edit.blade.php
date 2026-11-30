@extends('layouts.app')

@push('styles')
@include('products.partials.form_page_styles')
@endpush

@section('content')
<div class="container-fluid p-3 ms-page product-form-page">
    <div class="page-hero">
        <div>
            <ol class="breadcrumb-ms">
                <li><a href="{{ route('dashboard') }}">Home</a></li>
                <li>/</li>
                <li><a href="{{ route('products.index') }}">Products</a></li>
                <li>/</li>
                <li>Edit</li>
            </ol>
            <h1 class="page-title">Edit Product</h1>
            <div class="page-sub">Update product details used across leads and quotations.</div>
        </div>
        <div class="hero-actions">
            <span class="product-chip"><i class="bi bi-hash"></i> {{ $product->product_code }}</span>
            <a href="{{ route('products.index') }}" class="btn-ms-ghost"><i class="bi bi-arrow-left"></i> Back to list</a>
        </div>
    </div>

    <form method="POST" action="{{ route('products.update', $product->id) }}" id="productForm" class="form-card" novalidate>
        @csrf
        @method('PUT')
        <div class="form-card-head">
            <div>
                <h5><i class="bi bi-pencil-square"></i> {{ $product->product_name }}</h5>
                <p class="head-sub">Required fields marked *</p>
            </div>
            <span class="status-pill {{ $product->product_status ? 'active' : 'inactive' }}">
                <i class="bi {{ $product->product_status ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                {{ $product->product_status ? 'Active' : 'Inactive' }}
            </span>
        </div>
        <div class="form-card-body">
            @include('products.partials.form', ['product' => $product, 'categories' => $categories, 'taxRates' => $taxRates, 'users' => $users])
        </div>
        <div class="form-card-foot">
            <a href="{{ route('products.index') }}" class="btn-ms-ghost"><i class="bi bi-x-lg"></i> Cancel</a>
            <button type="submit" class="btn-ms-primary"><i class="bi bi-check2"></i> Update Product</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
@include('products.partials.form_scripts')
@endpush
