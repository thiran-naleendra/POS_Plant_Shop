@extends('layouts.app')

@section('title', 'Add Product')
@section('page-title', 'Add Product')

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Add Product</h1>
            <p class="text-secondary mb-0">Create a product with category-based code generation and optional barcode.</p>
        </div>

        <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data">
            @include('products._form', ['submitLabel' => 'Save Product'])
        </form>
    </div>
@endsection
