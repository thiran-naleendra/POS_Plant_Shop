@extends('layouts.app')

@section('title', 'Sales')
@section('page-title', 'Sales')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Sales</h1>
                <p class="text-secondary mb-0">Review sale transactions, receipts, and customer payments.</p>
            </div>
            @if (auth()->user()->hasRole(['Admin', 'Cashier']))
                <a href="{{ route('pos.index') }}" class="btn btn-success align-self-start">New Sale</a>
            @endif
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
                    <span>Invoices</span>
                    <strong class="metric-text">{{ number_format((int) $summary->invoice_count) }}</strong>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Subtotal</span>
                    <strong class="metric-text">{{ number_format((float) $summary->subtotal, 2) }}</strong>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Discount + Tax</span>
                    <strong class="metric-text">{{ number_format((float) $summary->discount + (float) $summary->tax, 2) }}</strong>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="metric-card">
                    <span>Grand Total</span>
                    <strong class="metric-text">{{ number_format((float) $summary->grand_total, 2) }}</strong>
                </div>
            </div>
        </div>

        <form method="GET" action="{{ route('sales.index') }}" class="row g-2 mb-4">
            <div class="col-12 col-xl-3">
                <label for="search" class="visually-hidden">Search sales</label>
                <input id="search" type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Invoice, customer, phone, cashier">
            </div>
            <div class="col-12 col-sm-6 col-xl-2">
                <label for="start_date" class="visually-hidden">Start date</label>
                <input id="start_date" type="date" name="start_date" value="{{ $startDate?->format('Y-m-d') }}" class="form-control">
            </div>
            <div class="col-12 col-sm-6 col-xl-2">
                <label for="end_date" class="visually-hidden">End date</label>
                <input id="end_date" type="date" name="end_date" value="{{ $endDate?->format('Y-m-d') }}" class="form-control">
            </div>
            <div class="col-12 col-sm-6 col-xl-2">
                <label for="payment_method" class="visually-hidden">Payment method</label>
                <select id="payment_method" name="payment_method" class="form-select">
                    <option value="">All Methods</option>
                    <option value="cash" @selected($paymentMethod === 'cash')>Cash</option>
                    <option value="card" @selected($paymentMethod === 'card')>Card</option>
                    <option value="bank_transfer" @selected($paymentMethod === 'bank_transfer')>Bank Transfer</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-xl-1">
                <label for="payment_status" class="visually-hidden">Payment status</label>
                <select id="payment_status" name="payment_status" class="form-select">
                    <option value="">Status</option>
                    <option value="paid" @selected($paymentStatus === 'paid')>Paid</option>
                    <option value="pending" @selected($paymentStatus === 'pending')>Pending</option>
                    <option value="partial" @selected($paymentStatus === 'partial')>Partial</option>
                </select>
            </div>
            <div class="col-12 col-xl-2 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill">Search</button>
                <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Cashier</th>
                        <th>Payment</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Tax</th>
                        <th class="text-end">Grand Total</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td class="fw-semibold">{{ $sale->invoice_no }}</td>
                            <td>{{ $sale->sale_date?->format('Y-m-d') }}</td>
                            <td>
                                <div>{{ $sale->customer_name ?: 'Walk-in Customer' }}</div>
                                <div class="text-secondary small">{{ $sale->customer_phone ?: 'No phone' }}</div>
                            </td>
                            <td>{{ $sale->creator?->name ?? 'System' }}</td>
                            <td>
                                <span class="badge text-bg-light border">{{ str($sale->payment_method)->replace('_', ' ')->title() }}</span>
                                <span class="badge {{ $sale->payment_status === 'paid' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ str($sale->payment_status)->title() }}</span>
                            </td>
                            <td class="text-end">{{ number_format((float) $sale->subtotal, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $sale->discount, 2) }}</td>
                            <td class="text-end">{{ number_format((float) $sale->tax, 2) }}</td>
                            <td class="text-end fw-semibold">{{ number_format((float) $sale->grand_total, 2) }}</td>
                            <td>
                                <div class="d-flex justify-content-end gap-2 action-buttons">
                                    <a href="{{ route('sales.show', $sale) }}" class="btn btn-outline-success btn-sm">View</a>
                                    <a href="{{ route('pos.sales.receipt', $sale) }}" class="btn btn-outline-secondary btn-sm">Receipt</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <div class="empty-state my-2">
                                    <h2 class="h5 fw-semibold">No sales found</h2>
                                    <p class="text-secondary mb-0">Complete a POS sale or adjust your filters.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $sales->links() }}
        </div>
    </div>
@endsection
