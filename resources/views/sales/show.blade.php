@extends('layouts.app')

@section('title', 'Sale Details')
@section('page-title', 'Sale Details')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">{{ $sale->invoice_no }}</h1>
                <p class="text-secondary mb-0">Sale invoice details, products, totals, and receipt access.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 align-self-start">
                <a href="{{ route('pos.sales.receipt', $sale) }}" class="btn btn-success">Print Receipt</a>
                <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Sales History</a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Customer</span>
                    <strong class="metric-text">{{ $sale->customer_name ?: 'Walk-in Customer' }}</strong>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Sale Date</span>
                    <strong class="metric-text">{{ $sale->sale_date?->format('Y-m-d') }}</strong>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Cashier</span>
                    <strong class="metric-text">{{ $sale->creator?->name ?? 'System' }}</strong>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Grand Total</span>
                    <strong class="metric-text">{{ number_format((float) $sale->grand_total, 2) }}</strong>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Code</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Selling Price</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->saleItems as $item)
                        <tr>
                            <td class="fw-semibold">{{ $item->product?->product_name ?? 'Deleted product' }}</td>
                            <td>{{ $item->product?->category?->name ?? 'No category' }}</td>
                            <td><span class="badge text-bg-light border">{{ $item->product?->product_code ?? 'N/A' }}</span></td>
                            <td class="text-end">{{ $item->quantity }}</td>
                            <td class="text-end">{{ number_format((float) $item->selling_price, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $item->discount, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $item->total_price, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="6" class="text-end">Subtotal</th>
                        <th class="text-end">{{ number_format((float) $sale->subtotal, 2) }}</th>
                    </tr>
                    <tr>
                        <th colspan="6" class="text-end">Discount</th>
                        <th class="text-end">{{ number_format((float) $sale->discount, 2) }}</th>
                    </tr>
                    <tr>
                        <th colspan="6" class="text-end">Tax</th>
                        <th class="text-end">{{ number_format((float) $sale->tax, 2) }}</th>
                    </tr>
                    <tr>
                        <th colspan="6" class="text-end">Grand Total</th>
                        <th class="text-end">{{ number_format((float) $sale->grand_total, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
