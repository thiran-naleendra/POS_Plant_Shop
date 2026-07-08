@extends('layouts.app')

@section('title', 'Stock Movement History')
@section('page-title', 'Stock History')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Stock Movement History</h1>
                <p class="text-secondary mb-0">Review all stock updates recorded by the inventory system.</p>
            </div>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary align-self-start">Current Stock</a>
        </div>

        <form method="GET" action="{{ route('inventory.history') }}" class="row g-2 mb-4">
            <div class="col-12 col-lg-6">
                <label for="search" class="visually-hidden">Search movement</label>
                <input id="search" type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search product, code, barcode, reference, or reason">
            </div>
            <div class="col-12 col-lg-3">
                <label for="movement_type" class="visually-hidden">Movement type</label>
                <select id="movement_type" name="movement_type" class="form-select">
                    <option value="">All Movement Types</option>
                    @foreach ($movementTypes as $type)
                        <option value="{{ $type }}" @selected($movementType === $type)>{{ str($type)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill">Search</button>
                <a href="{{ route('inventory.history') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Type</th>
                        <th class="text-end">Quantity</th>
                        <th>Reference</th>
                        <th>Reason</th>
                        <th>Created By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td>{{ $movement->created_at?->format('Y-m-d H:i') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $movement->product?->product_name ?? 'Deleted product' }}</div>
                                <div class="text-secondary small">{{ $movement->product?->product_code }}</div>
                            </td>
                            <td><span class="badge text-bg-light border">{{ str($movement->movement_type)->replace('_', ' ')->title() }}</span></td>
                            <td class="text-end fw-semibold">{{ $movement->quantity }}</td>
                            <td>{{ $movement->reference_no ?: 'No reference' }}</td>
                            <td class="table-description text-secondary">{{ $movement->reason ?: 'No reason' }}</td>
                            <td>{{ $movement->creator?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state my-2">
                                    <h2 class="h5 fw-semibold">No stock movements found</h2>
                                    <p class="text-secondary mb-0">Stock updates will appear here after inventory activity.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $movements->links() }}
        </div>
    </div>
@endsection
