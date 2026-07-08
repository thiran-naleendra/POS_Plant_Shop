@extends('layouts.app')

@section('title', 'Inventory')
@section('page-title', 'Inventory')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Current Stock</h1>
                <p class="text-secondary mb-0">Track stock quantity, reorder levels, and low stock items.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 align-self-start">
                <a href="{{ route('inventory.stock-in') }}" class="btn btn-success">Stock In</a>
                <a href="{{ route('inventory.stock-out') }}" class="btn btn-outline-success">Stock Out</a>
                <a href="{{ route('inventory.adjustment') }}" class="btn btn-outline-secondary">Adjustment</a>
                <a href="{{ route('inventory.damaged') }}" class="btn btn-outline-danger">Damaged</a>
                <a href="{{ route('inventory.history') }}" class="btn btn-outline-dark">History</a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($lowStockCount > 0)
            <div class="alert alert-warning" role="alert">
                {{ $lowStockCount }} product{{ $lowStockCount === 1 ? '' : 's' }} at or below reorder level.
            </div>
        @endif

        <form method="GET" action="{{ route('inventory.index') }}" class="row g-2 mb-4">
            <div class="col-12 col-lg-6">
                <label for="search" class="visually-hidden">Search stock</label>
                <input id="search" type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search by product, code, or barcode">
            </div>
            <div class="col-12 col-lg-3">
                <label for="stock_status" class="visually-hidden">Stock status</label>
                <select id="stock_status" name="stock_status" class="form-select">
                    <option value="">All Stock</option>
                    <option value="low" @selected($stockStatus === 'low')>Low Stock</option>
                    <option value="available" @selected($stockStatus === 'available')>Available Stock</option>
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill">Search</button>
                <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Code</th>
                        <th class="text-end">Current Stock</th>
                        <th class="text-end">Reorder Level</th>
                        <th>Alert</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $product->product_name }}</div>
                                <div class="text-secondary small">{{ $product->barcode ?: 'No barcode' }}</div>
                            </td>
                            <td>{{ $product->category?->name ?? 'No category' }}</td>
                            <td><span class="badge text-bg-light border">{{ $product->product_code }}</span></td>
                            <td class="text-end fw-semibold">{{ $product->stock_quantity }} {{ $product->unit }}</td>
                            <td class="text-end">{{ $product->reorder_level }} {{ $product->unit }}</td>
                            <td>
                                @if ($product->stock_quantity <= $product->reorder_level)
                                    <span class="badge text-bg-warning">Low Stock</span>
                                @else
                                    <span class="badge text-bg-success">Available</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state my-2">
                                    <h2 class="h5 fw-semibold">No stock records found</h2>
                                    <p class="text-secondary mb-0">Add products or adjust your search filters.</p>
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
