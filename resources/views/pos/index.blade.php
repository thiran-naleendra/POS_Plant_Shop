@extends('layouts.app')

@section('title', 'POS')
@section('page-title', 'POS')

@section('content')
    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <div class="content-panel h-100">
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
                    <div>
                        <h1 class="h4 fw-bold mb-1">Point of Sale</h1>
                        <p class="text-secondary mb-0">Search by barcode, product code, or product name.</p>
                    </div>
                    <span class="badge text-bg-light border align-self-start">{{ $invoiceNo }}</span>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="mb-3">
                    <label for="productSearch" class="form-label">Product Search</label>
                    <input id="productSearch" type="search" class="form-control form-control-lg" placeholder="Scan barcode or type product code/name" autocomplete="off" data-search-url="{{ route('pos.products.search') }}">
                </div>

                <div id="productResults" class="pos-results mb-4"></div>

                <div class="table-responsive">
                    <table class="table align-middle" id="posCartTable">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-end">Price</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Discount</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="cart-empty-row">
                                <td colspan="6">
                                    <div class="empty-state my-2">
                                        <h2 class="h5 fw-semibold">Cart is empty</h2>
                                        <p class="text-secondary mb-0">Search and add products to begin a sale.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="content-panel h-100">
                <h2 class="h5 fw-bold mb-4">Checkout</h2>

                <form method="POST" action="{{ route('pos.sales.store') }}" id="posSaleForm">
                    @csrf
                    <input type="hidden" name="invoice_no" value="{{ $invoiceNo }}">
                    <div id="cartHiddenInputs"></div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="customer_name" class="form-label">Customer Name</label>
                            <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name') }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="customer_phone" class="form-label">Customer Phone</label>
                            <input id="customer_phone" type="text" name="customer_phone" value="{{ old('customer_phone') }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="saleDiscount" class="form-label">Sale Discount</label>
                            <input id="saleDiscount" type="number" step="0.01" min="0" name="discount" value="{{ old('discount', 0) }}" class="form-control text-end">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="saleTax" class="form-label">Tax</label>
                            <input id="saleTax" type="number" step="0.01" min="0" name="tax" value="{{ old('tax', 0) }}" class="form-control text-end" data-tax-percentage="{{ $taxPercentage }}">
                            <div class="form-text">{{ number_format($taxPercentage, 2) }}% default tax from settings.</div>
                        </div>
                        <div class="col-12">
                            <label for="payment_method" class="form-label">Payment Method</label>
                            <select id="payment_method" name="payment_method" class="form-select" required>
                                <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Cash</option>
                                <option value="card" @selected(old('payment_method') === 'card')>Card</option>
                                <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Bank Transfer</option>
                            </select>
                        </div>
                    </div>

                    <div class="pos-summary my-4">
                        <div><span>Subtotal</span><strong id="posSubtotal">0.00</strong></div>
                        <div><span>Discount</span><strong id="posDiscount">0.00</strong></div>
                        <div><span>Tax</span><strong id="posTax">0.00</strong></div>
                        <div class="pos-summary-total"><span>Grand Total</span><strong id="posGrandTotal">0.00</strong></div>
                    </div>

                    <button type="submit" class="btn btn-success btn-lg w-100" id="completeSaleButton" disabled>Complete Sale</button>
                </form>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/pos.js') }}"></script>
@endsection
