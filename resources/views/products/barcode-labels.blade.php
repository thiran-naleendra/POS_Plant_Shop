<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Barcode Labels - {{ $product->product_name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f8f3;
            color: #1f3428;
            font-family: Arial, sans-serif;
        }

        .label-actions {
            background: #ffffff;
            border-bottom: 1px solid #dfe9df;
            padding: 16px;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .label-sheet {
            display: grid;
            gap: 10px;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            padding: 18px;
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

            body {
                background: #ffffff;
            }

            .label-actions {
                display: none;
            }

            .label-sheet {
                gap: 4mm;
                grid-template-columns: repeat(auto-fill, 58mm);
                padding: 0;
            }

            .barcode-label {
                break-inside: avoid;
                box-shadow: none;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="label-actions">
        <div class="container-fluid d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3">
            <div>
                <h1 class="h5 fw-bold mb-1">Barcode Labels</h1>
                <div class="text-secondary small">{{ $product->product_name }} - {{ $product->barcode }}</div>
            </div>

            <form method="GET" action="{{ route('products.barcode-labels', $product) }}" class="d-flex flex-column flex-sm-row gap-2">
                <div>
                    <label for="quantity" class="form-label small mb-1">Label quantity</label>
                    <input id="quantity" type="number" name="quantity" value="{{ $quantity }}" min="1" max="100" class="form-control">
                </div>
                <div class="d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-success">Generate</button>
                    <button type="button" onclick="window.print()" class="btn btn-outline-success">Print</button>
                    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Back</a>
                </div>
            </form>
        </div>
    </div>

    <main class="label-sheet">
        @for ($label = 0; $label < $quantity; $label++)
            <section class="barcode-label">
                <div class="label-product">{{ $product->product_name }}</div>
                <div class="label-code">{{ $product->product_code }}</div>
                <div class="label-price">Rs. {{ number_format((float) $product->selling_price, 2) }}</div>
                <div class="barcode-svg">{!! $barcodeSvg !!}</div>
                <div class="label-barcode-text">{{ $product->barcode }}</div>
            </section>
        @endfor
    </main>
</body>
</html>
