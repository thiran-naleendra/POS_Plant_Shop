@extends('layouts.app')

@section('title', 'Purchase Details')
@section('page-title', 'Purchase Details')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">{{ $purchase->purchase_no }}</h1>
                <p class="text-secondary mb-0">Purchase invoice details and received product lines.</p>
            </div>
            <div class="d-flex gap-2 align-self-start">
                <a href="{{ route('purchases.create') }}" class="btn btn-success">Create Purchase</a>
                <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">History</a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Supplier</span>
                    <strong class="metric-text">{{ $purchase->supplier?->supplier_name ?? 'Deleted supplier' }}</strong>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Purchase Date</span>
                    <strong class="metric-text">{{ $purchase->purchase_date?->format('Y-m-d') }}</strong>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Payment Status</span>
                    <strong class="metric-text">{{ str($purchase->payment_status)->title() }}</strong>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Total Amount</span>
                    <strong class="metric-text">{{ number_format((float) $purchase->total_amount, 2) }}</strong>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Code</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Cost Price</th>
                        <th class="text-end">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchase->purchaseItems as $item)
                        <tr>
                            <td class="fw-semibold">{{ $item->product?->product_name ?? 'Deleted product' }}</td>
                            <td><span class="badge text-bg-light border">{{ $item->product?->product_code ?? 'N/A' }}</span></td>
                            <td class="text-end">{{ $item->quantity }}</td>
                            <td class="text-end">{{ number_format((float) $item->cost_price, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $item->total_price, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Grand Total</th>
                        <th class="text-end">{{ number_format((float) $purchase->total_amount, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
