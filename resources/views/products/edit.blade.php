@extends('layouts.app')

@section('title', 'Edit Product')
@section('page-title', 'Edit Product')

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Edit Product</h1>
            <p class="text-secondary mb-0">Update product details, prices, stock levels, image, and status.</p>
        </div>

        <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data">
            @method('PUT')
            @include('products._form', ['submitLabel' => 'Update Product'])
        </form>
    </div>
@endsection
