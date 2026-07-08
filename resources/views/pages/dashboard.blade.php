@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div class="dashboard-hero mb-4">
        <div>
            <h1 class="h3 fw-bold mb-2">Plant POS Dashboard</h1>
            <p class="mb-0">Live stock, sales, and purchase overview for today.</p>
        </div>
        <div class="dashboard-actions">
            @if (auth()->user()->hasRole(['Admin', 'Cashier']))
                <a href="{{ route('pos.index') }}" class="btn btn-success">Open POS</a>
            @endif
            @if (auth()->user()->hasRole(['Admin', 'Manager', 'Inventory Staff']))
                <a href="{{ route('inventory.stock-in') }}" class="btn btn-outline-success">Stock In</a>
            @endif
            @if (auth()->user()->hasRole(['Admin', 'Manager', 'Inventory Staff']))
                <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Reports</a>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="metric-card dashboard-metric">
                <span>Total Products</span>
                <strong>{{ number_format($totalProducts) }}</strong>
                <small>{{ number_format($activeProducts) }} active products</small>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="metric-card dashboard-metric {{ $lowStockCount > 0 ? 'metric-warning' : '' }}">
                <span>Updated Stock</span>
                <strong>{{ number_format($totalStockQuantity) }}</strong>
                <small>{{ number_format((float) $stockValue, 2) }} stock value</small>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="metric-card dashboard-metric">
                <span>Today Sales</span>
                <strong>{{ number_format((float) $todaySales, 2) }}</strong>
                <small>Completed POS sales today</small>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="metric-card dashboard-metric">
                <span>Today Purchases</span>
                <strong>{{ number_format((float) $todayPurchases, 2) }}</strong>
                <small>{{ number_format($supplierCount) }} suppliers available</small>
            </div>
        </div>
    </div>

    @if ($lowStockCount > 0)
        <div class="alert alert-warning d-flex flex-column flex-md-row justify-content-between gap-2 align-items-md-center" role="alert">
            <span>{{ $lowStockCount }} product{{ $lowStockCount === 1 ? '' : 's' }} at or below reorder level.</span>
                    @if (auth()->user()->hasRole(['Admin', 'Manager', 'Inventory Staff']))
                        <a href="{{ route('inventory.index', ['stock_status' => 'low']) }}" class="btn btn-sm btn-outline-dark align-self-start">View Low Stock</a>
                    @endif
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <div class="content-panel h-100">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Low Stock Alert</h2>
                        <p class="text-secondary mb-0">Products that need attention before the next sale rush.</p>
                    </div>
                    @if (auth()->user()->hasRole(['Admin', 'Manager', 'Inventory Staff']))
                        <a href="{{ route('inventory.index') }}" class="btn btn-outline-success btn-sm">Inventory</a>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th class="text-end">Stock</th>
                                <th class="text-end">Reorder</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lowStockProducts as $product)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $product->product_name }}</div>
                                        <div class="text-secondary small">{{ $product->product_code }}</div>
                                    </td>
                                    <td>{{ $product->category?->name ?? 'No category' }}</td>
                                    <td class="text-end text-danger fw-semibold">{{ $product->stock_quantity }} {{ $product->unit }}</td>
                                    <td class="text-end">{{ $product->reorder_level }} {{ $product->unit }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state dashboard-empty">
                                            <h3 class="h6 fw-semibold">Stock levels look good</h3>
                                            <p class="text-secondary mb-0">No products are below reorder level.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="content-panel h-100">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Recent Stock Updates</h2>
                        <p class="text-secondary mb-0">Latest stock movement activity.</p>
                    </div>
                    @if (auth()->user()->hasRole(['Admin', 'Manager', 'Inventory Staff']))
                        <a href="{{ route('inventory.history') }}" class="btn btn-outline-success btn-sm">History</a>
                    @endif
                </div>

                <div class="dashboard-feed">
                    @forelse ($recentMovements as $movement)
                        <div class="dashboard-feed-item">
                            <div>
                                <strong>{{ $movement->product?->product_name ?? 'Deleted product' }}</strong>
                                <span>{{ str($movement->movement_type)->replace('_', ' ')->title() }} by {{ $movement->creator?->name ?? 'System' }}</span>
                            </div>
                            <div class="text-end">
                                <strong>{{ $movement->quantity }}</strong>
                                <span>{{ $movement->created_at?->format('M d, H:i') }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state dashboard-empty">
                            <h3 class="h6 fw-semibold">No stock movement yet</h3>
                            <p class="text-secondary mb-0">Stock updates will appear here.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="content-panel">
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Recent Sales</h2>
                        <p class="text-secondary mb-0">Latest completed sale invoices.</p>
                    </div>
                    @if (auth()->user()->hasRole(['Admin', 'Manager']))
                        <a href="{{ route('reports.daily-sales') }}" class="btn btn-outline-success align-self-start">Daily Sales Report</a>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Cashier</th>
                                <th>Payment</th>
                                <th class="text-end">Grand Total</th>
                                <th class="text-end">Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentSales as $sale)
                                <tr>
                                    <td class="fw-semibold">{{ $sale->invoice_no }}</td>
                                    <td>{{ $sale->customer_name ?: 'Walk-in Customer' }}</td>
                                    <td>{{ $sale->creator?->name ?? 'System' }}</td>
                                    <td>{{ str($sale->payment_method)->replace('_', ' ')->title() }}</td>
                                    <td class="text-end">{{ number_format((float) $sale->grand_total, 2) }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('pos.sales.receipt', $sale) }}" class="btn btn-outline-secondary btn-sm">View</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state dashboard-empty">
                                            <h3 class="h6 fw-semibold">No sales yet</h3>
                                            <p class="text-secondary mb-0">Completed POS sales will appear here.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
