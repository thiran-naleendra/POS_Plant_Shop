@extends('layouts.app')

@section('title', 'Purchases')
@section('page-title', 'Purchases')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Purchase History</h1>
                <p class="text-secondary mb-0">Review supplier purchase invoices and received stock totals.</p>
            </div>
            <a href="{{ route('purchases.create') }}" class="btn btn-success align-self-start">Create Purchase</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form method="GET" action="{{ route('purchases.index') }}" class="row g-2 mb-4">
            <div class="col-12 col-lg-6">
                <label for="search" class="visually-hidden">Search purchase</label>
                <input id="search" type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search by purchase no or supplier">
            </div>
            <div class="col-12 col-lg-3">
                <label for="payment_status" class="visually-hidden">Payment status</label>
                <select id="payment_status" name="payment_status" class="form-select">
                    <option value="">All Payment Status</option>
                    <option value="pending" @selected($paymentStatus === 'pending')>Pending</option>
                    <option value="partial" @selected($paymentStatus === 'partial')>Partial</option>
                    <option value="paid" @selected($paymentStatus === 'paid')>Paid</option>
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill">Search</button>
                <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Purchase No</th>
                        <th>Supplier</th>
                        <th>Date</th>
                        <th class="text-end">Total</th>
                        <th>Payment</th>
                        <th>Created By</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td class="fw-semibold">{{ $purchase->purchase_no }}</td>
                            <td>{{ $purchase->supplier?->supplier_name ?? 'Deleted supplier' }}</td>
                            <td>{{ $purchase->purchase_date?->format('Y-m-d') }}</td>
                            <td class="text-end">{{ number_format((float) $purchase->total_amount, 2) }}</td>
                            <td><span class="badge text-bg-light border">{{ str($purchase->payment_status)->title() }}</span></td>
                            <td>{{ $purchase->creator?->name ?? 'System' }}</td>
                            <td class="text-end">
                                <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-outline-success btn-sm">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state my-2">
                                    <h2 class="h5 fw-semibold">No purchases found</h2>
                                    <p class="text-secondary mb-0">Create a purchase invoice to receive stock.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $purchases->links() }}
        </div>
    </div>
@endsection
