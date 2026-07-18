@extends('layouts.app')

@section('title', 'Products')
@section('page-title', 'Products')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Products</h1>
                <p class="text-secondary mb-0">Manage product details, prices, stock quantities, and product images.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 align-self-start">
                <a href="{{ route('products.barcodes') }}" class="btn btn-outline-success">View Barcodes</a>
                <a href="{{ route('products.create') }}" class="btn btn-success">Add Product</a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form method="GET" action="{{ route('products.index') }}" class="row g-2 mb-4">
            <div class="col-12 col-lg-5">
                <label for="search" class="visually-hidden">Search product</label>
                <input id="search" type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name, code, barcode, or description">
            </div>
            <div class="col-12 col-lg-4">
                <label for="category_id" class="visually-hidden">Filter category</label>
                <select id="category_id" name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill">Search</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Code</th>
                        <th>Barcode</th>
                        <th class="text-end">Cost</th>
                        <th class="text-end">Selling</th>
                        <th class="text-end">Stock</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                @if ($product->image)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($product->image) }}" alt="{{ $product->product_name }}" class="product-thumb">
                                @else
                                    <span class="product-thumb product-thumb-empty">No Image</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $product->product_name }}</div>
                                <div class="text-secondary small table-description">{{ $product->description ?: 'No description' }}</div>
                            </td>
                            <td>{{ $product->category?->name ?? 'No category' }}</td>
                            <td><span class="badge text-bg-light border">{{ $product->product_code }}</span></td>
                            <td>{{ $product->barcode ?: 'No barcode' }}</td>
                            <td class="text-end">{{ number_format((float) $product->cost_price, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $product->selling_price, 2) }}</td>
                            <td class="text-end">
                                <span class="{{ $product->stock_quantity <= $product->reorder_level ? 'text-danger fw-semibold' : '' }}">
                                    {{ $product->stock_quantity }} {{ $product->unit }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $product->status ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $product->status ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex justify-content-end gap-2 action-buttons">
                                    <a href="{{ route('products.barcode-labels', $product) }}" class="btn btn-outline-secondary btn-sm">Labels</a>
                                    <a href="{{ route('products.edit', $product) }}" class="btn btn-outline-success btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Delete this product?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <div class="empty-state my-2">
                                    <h2 class="h5 fw-semibold">No products found</h2>
                                    <p class="text-secondary mb-0">Add a product or adjust your search filters.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $products->links() }}
        </div>
    </div>
@endsection
