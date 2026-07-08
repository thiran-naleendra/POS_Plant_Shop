@extends('layouts.app')

@section('title', $title)
@section('page-title', $title)

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">{{ $title }}</h1>
            <p class="text-secondary mb-0">{{ $description }}</p>
        </div>

        <form method="POST" action="{{ route('inventory.movements.store') }}">
            @csrf
            <input type="hidden" name="movement_type" value="{{ $movementType }}">

            <div class="row g-3">
                <div class="col-12 col-lg-6">
                    <label for="product_search" class="form-label">Product</label>
                    @php
                        $selectedProduct = $products->firstWhere('id', (int) old('product_id'));
                    @endphp
                    <div class="searchable-select" data-searchable-product>
                        <input
                            id="product_search"
                            type="search"
                            class="form-control @error('product_id') is-invalid @enderror"
                            value="{{ $selectedProduct ? $selectedProduct->product_name.' - '.$selectedProduct->product_code : '' }}"
                            placeholder="Search product by name or code"
                            autocomplete="off"
                            data-product-search
                        >
                        <input type="hidden" id="product_id" name="product_id" value="{{ old('product_id') }}" data-product-id required>
                        <div class="searchable-options" data-product-options>
                            @foreach ($products as $product)
                                <button
                                    type="button"
                                    class="searchable-option"
                                    data-product-option
                                    data-id="{{ $product->id }}"
                                    data-label="{{ $product->product_name }} - {{ $product->product_code }}"
                                    data-stock="{{ $product->stock_quantity }} {{ $product->unit }}"
                                    data-keywords="{{ strtolower($product->product_name.' '.$product->product_code.' '.$product->stock_quantity.' '.$product->unit) }}"
                                >
                                    <span>
                                        <strong>{{ $product->product_name }}</strong>
                                        <small>{{ $product->product_code }}</small>
                                    </span>
                                    <span class="text-end">
                                        <strong>{{ $product->stock_quantity }}</strong>
                                        <small>{{ $product->unit }}</small>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="form-text" data-product-stock>
                        @if ($selectedProduct)
                            Current stock: {{ $selectedProduct->stock_quantity }} {{ $selectedProduct->unit }}
                        @else
                            Type to search and select a product.
                        @endif
                    </div>
                    @error('product_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-lg-3">
                    <label for="quantity" class="form-label">Quantity</label>
                    <input id="quantity" type="number" min="1" name="quantity" value="{{ old('quantity') }}" class="form-control @error('quantity') is-invalid @enderror" required>
                    @error('quantity')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                @if ($movementType === 'adjustment')
                    <div class="col-12 col-lg-3">
                        <label for="adjustment_action" class="form-label">Adjustment Type</label>
                        <select id="adjustment_action" name="adjustment_action" class="form-select @error('adjustment_action') is-invalid @enderror" required>
                            <option value="increase" @selected(old('adjustment_action') === 'increase')>Increase</option>
                            <option value="decrease" @selected(old('adjustment_action') === 'decrease')>Decrease</option>
                        </select>
                        @error('adjustment_action')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @endif

                <div class="col-12 col-lg-6">
                    <label for="reference_no" class="form-label">Reference No</label>
                    <input id="reference_no" type="text" name="reference_no" value="{{ old('reference_no') }}" class="form-control @error('reference_no') is-invalid @enderror" placeholder="Optional reference number">
                    @error('reference_no')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="reason" class="form-label">Reason</label>
                    <textarea id="reason" name="reason" rows="4" class="form-control @error('reason') is-invalid @enderror" placeholder="Optional note for stock movement">{{ old('reason') }}</textarea>
                    @error('reason')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex flex-column flex-sm-row gap-2 justify-content-end mt-4">
                <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-success">Save Stock Movement</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const wrapper = document.querySelector('[data-searchable-product]');
            const searchInput = wrapper?.querySelector('[data-product-search]');
            const productIdInput = wrapper?.querySelector('[data-product-id]');
            const optionsBox = wrapper?.querySelector('[data-product-options]');
            const stockText = document.querySelector('[data-product-stock]');

            if (!wrapper || !searchInput || !productIdInput || !optionsBox) {
                return;
            }

            const options = Array.from(optionsBox.querySelectorAll('[data-product-option]'));

            function openOptions() {
                optionsBox.classList.add('show');
            }

            function closeOptions() {
                optionsBox.classList.remove('show');
            }

            function filterOptions() {
                const term = searchInput.value.trim().toLowerCase();
                let visibleCount = 0;

                options.forEach((option) => {
                    const isVisible = option.dataset.keywords.includes(term);
                    option.hidden = !isVisible;
                    visibleCount += isVisible ? 1 : 0;
                });

                optionsBox.classList.toggle('is-empty', visibleCount === 0);
                openOptions();
            }

            searchInput.addEventListener('focus', filterOptions);
            searchInput.addEventListener('input', () => {
                productIdInput.value = '';
                if (stockText) {
                    stockText.textContent = 'Select a product from the list.';
                }
                filterOptions();
            });

            options.forEach((option) => {
                option.addEventListener('click', () => {
                    productIdInput.value = option.dataset.id;
                    searchInput.value = option.dataset.label;
                    if (stockText) {
                        stockText.textContent = `Current stock: ${option.dataset.stock}`;
                    }
                    closeOptions();
                });
            });

            document.addEventListener('click', (event) => {
                if (!wrapper.contains(event.target)) {
                    closeOptions();
                }
            });
        });
    </script>
@endsection
