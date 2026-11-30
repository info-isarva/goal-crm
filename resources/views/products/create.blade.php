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
                <li>Add</li>
            </ol>
            <h1 class="page-title">Add Product</h1>
            <div class="page-sub">Create a product for leads, quotations and loan cases.</div>
        </div>
        <div class="hero-actions">
            <a href="{{ route('products.index') }}" class="btn-ms-ghost"><i class="bi bi-arrow-left"></i> Back to list</a>
        </div>
    </div>

    <form method="POST" action="{{ route('products.store') }}" id="productForm" class="form-card" novalidate>
        @csrf
        <div class="form-card-head">
            <div>
                <h5><i class="bi bi-plus-circle"></i> Product details</h5>
                <p class="head-sub">Required fields marked *</p>
            </div>
        </div>
        <div class="form-card-body">
            @include('products.partials.form', ['product' => null, 'categories' => $categories, 'taxRates' => $taxRates, 'users' => $users, 'currentUser' => $currentUser])
        </div>
        <div class="form-card-foot">
            <a href="{{ route('products.index') }}" class="btn-ms-ghost"><i class="bi bi-x-lg"></i> Cancel</a>
            <button type="submit" class="btn-ms-primary"><i class="bi bi-check2"></i> Create Product</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
@include('products.partials.form_scripts')
@endpush
