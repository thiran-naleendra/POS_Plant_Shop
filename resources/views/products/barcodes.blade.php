@extends('layouts.app')

@section('title', 'Barcodes')
@section('page-title', 'Barcodes')

@section('content')
    <style>
        .barcode-toolbar {
            background: #ffffff;
            border: 1px solid #dfe9df;
            border-radius: 8px;
            padding: 16px;
        }

        .barcode-print-sheet {
            display: grid;
            gap: 10px;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        }

        .barcode-label {
            align-items: center;
            background: #ffffff;
            border: 1px dashed #9db7a5;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 38mm;
            padding: 8px;
            text-align: center;
            width: 58mm;
        }

        .label-product {
            font-size: 12px;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 3px;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .label-code,
        .label-price,
        .label-barcode-text {
            font-size: 10px;
            line-height: 1.15;
        }

        .barcode-svg {
            height: 17mm;
            margin: 3px 0 2px;
            width: 50mm;
        }

        .barcode-svg svg {
            display: block;
            height: 100%;
            width: 100%;
        }

        @media print {
            @page {
                margin: 6mm;
            }

            body,
            .app-body,
            .app-main {
                background: #ffffff !important;
            }

            .app-sidebar,
            .app-topbar,
            .barcode-toolbar,
            .page-heading {
                display: none !important;
            }

            .app-main,
            main.container-fluid {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .content-panel {
                border: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
            }

            .barcode-print-sheet {
                gap: 4mm;
                grid-template-columns: repeat(auto-fill, 58mm);
            }

            .barcode-label {
                break-inside: avoid;
                box-shadow: none;
                page-break-inside: avoid;
            }
        }
    </style>

    <div class="content-panel">
        <div class="page-heading d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">All Barcodes</h1>
                <p class="text-secondary mb-0">View and print product barcode labels.</p>
            </div>
            <button type="button" onclick="window.print()" class="btn btn-success align-self-start">Print Labels</button>
        </div>

        <form method="GET" action="{{ route('products.barcodes') }}" class="barcode-toolbar row g-2 mb-4">
            <div class="col-12 col-lg-4">
                <label for="search" class="form-label small">Search product</label>
                <input id="search" type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Name, code, or barcode">
            </div>
            <div class="col-12 col-lg-3">
                <label for="category_id" class="form-label small">Category</label>
                <select id="category_id" name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-2">
                <label for="quantity" class="form-label small">Copies each</label>
                <input id="quantity" type="number" name="quantity" value="{{ $quantity }}" min="1" max="20" class="form-control">
            </div>
            <div class="col-12 col-lg-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-success flex-fill">Generate</button>
                <a href="{{ route('products.barcodes') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        @if ($products->isEmpty())
            <div class="empty-state my-2">
                <h2 class="h5 fw-semibold">No products found</h2>
                <p class="text-secondary mb-0">Add products or adjust your barcode filters.</p>
            </div>
        @else
            <div class="barcode-print-sheet">
                @foreach ($products as $product)
                    @for ($label = 0; $label < $quantity; $label++)
                        <section class="barcode-label">
                            <div class="label-product">{{ $product->product_name }}</div>
                            <div class="label-code">{{ $product->product_code }}</div>
                            <div class="label-price">Rs. {{ number_format((float) $product->selling_price, 2) }}</div>
                            <div class="barcode-svg">{!! $barcode->svg($product->barcode) !!}</div>
                            <div class="label-barcode-text">{{ $product->barcode }}</div>
                        </section>
                    @endfor
                @endforeach
            </div>
        @endif
    </div>
@endsection
