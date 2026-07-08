@extends('layouts.app')

@section('title', 'Create Purchase')
@section('page-title', 'Create Purchase')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Create Purchase Invoice</h1>
                <p class="text-secondary mb-0">Receive stock from suppliers and update inventory in one save.</p>
            </div>
            <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary align-self-start">Purchase History</a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                Please check the purchase details and item rows.
            </div>
        @endif

        <form method="POST" action="{{ route('purchases.store') }}" id="purchaseForm">
            @csrf

            <div class="row g-3 mb-4">
                <div class="col-12 col-lg-4">
                    <label for="purchase_no" class="form-label">Purchase No</label>
                    <input id="purchase_no" type="text" name="purchase_no" value="{{ old('purchase_no', $purchaseNo) }}" class="form-control @error('purchase_no') is-invalid @enderror">
                    @error('purchase_no')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-lg-4">
                    <label for="supplier_id" class="form-label">Supplier</label>
                    <select id="supplier_id" name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror" required>
                        <option value="">Select Supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->supplier_name }}</option>
                        @endforeach
                    </select>
                    @error('supplier_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-lg-2">
                    <label for="purchase_date" class="form-label">Purchase Date</label>
                    <input id="purchase_date" type="date" name="purchase_date" value="{{ old('purchase_date', now()->toDateString()) }}" class="form-control @error('purchase_date') is-invalid @enderror" required>
                    @error('purchase_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-lg-2">
                    <label for="payment_status" class="form-label">Payment Status</label>
                    <select id="payment_status" name="payment_status" class="form-select @error('payment_status') is-invalid @enderror" required>
                        <option value="pending" @selected(old('payment_status', 'pending') === 'pending')>Pending</option>
                        <option value="partial" @selected(old('payment_status') === 'partial')>Partial</option>
                        <option value="paid" @selected(old('payment_status') === 'paid')>Paid</option>
                    </select>
                    @error('payment_status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="table-responsive mb-3">
                <table class="table align-middle" id="purchaseItemsTable">
                    <thead>
                        <tr>
                            <th style="min-width: 260px;">Product</th>
                            <th class="text-end" style="min-width: 140px;">Quantity</th>
                            <th class="text-end" style="min-width: 160px;">Cost Price</th>
                            <th class="text-end" style="min-width: 160px;">Item Total</th>
                            <th class="text-end" style="width: 80px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $oldItems = old('items', [['product_id' => '', 'quantity' => 1, 'cost_price' => '']]);
                        @endphp
                        @foreach ($oldItems as $index => $item)
                            @include('purchases.partials.item-row', ['index' => $index, 'item' => $item])
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                <button type="button" class="btn btn-outline-success align-self-start" id="addPurchaseItem">Add Product</button>
                <div class="purchase-total-box">
                    <span>Grand Total</span>
                    <strong id="grandTotal">0.00</strong>
                </div>
            </div>

            <div class="d-flex flex-column flex-sm-row gap-2 justify-content-end mt-4">
                <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-success">Save Purchase</button>
            </div>
        </form>
    </div>

    <template id="purchaseItemTemplate">
        @include('purchases.partials.item-row', ['index' => '__INDEX__', 'item' => ['product_id' => '', 'quantity' => 1, 'cost_price' => '']])
    </template>

    <script>
        const products = @json($products->mapWithKeys(fn ($product) => [$product->id => ['cost_price' => $product->cost_price]])->all());
        const tableBody = document.querySelector('#purchaseItemsTable tbody');
        const template = document.querySelector('#purchaseItemTemplate').innerHTML;
        const grandTotal = document.querySelector('#grandTotal');
        let rowIndex = tableBody.querySelectorAll('tr').length;

        function calculateTotals() {
            let total = 0;

            tableBody.querySelectorAll('tr').forEach((row) => {
                const quantity = Number(row.querySelector('.item-quantity').value || 0);
                const costPrice = Number(row.querySelector('.item-cost-price').value || 0);
                const itemTotal = quantity * costPrice;
                row.querySelector('.item-total').textContent = itemTotal.toFixed(2);
                total += itemTotal;
            });

            grandTotal.textContent = total.toFixed(2);
        }

        tableBody.addEventListener('input', calculateTotals);

        tableBody.addEventListener('change', (event) => {
            if (!event.target.classList.contains('item-product')) {
                calculateTotals();
                return;
            }

            const row = event.target.closest('tr');
            const product = products[event.target.value];
            const costInput = row.querySelector('.item-cost-price');

            if (product && !costInput.value) {
                costInput.value = Number(product.cost_price || 0).toFixed(2);
            }

            calculateTotals();
        });

        tableBody.addEventListener('click', (event) => {
            if (!event.target.classList.contains('remove-purchase-item')) {
                return;
            }

            if (tableBody.querySelectorAll('tr').length > 1) {
                event.target.closest('tr').remove();
                calculateTotals();
            }
        });

        document.querySelector('#addPurchaseItem').addEventListener('click', () => {
            tableBody.insertAdjacentHTML('beforeend', template.replaceAll('__INDEX__', rowIndex));
            rowIndex++;
            calculateTotals();
        });

        calculateTotals();
    </script>
@endsection
