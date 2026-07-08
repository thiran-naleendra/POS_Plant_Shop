<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $sale->invoice_no }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f5f1;
            color: #111;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
        }

        .receipt-actions {
            max-width: 420px;
            margin: 20px auto 12px;
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }

        .receipt-actions a,
        .receipt-actions button {
            border: 1px solid #2f7d4f;
            background: #2f7d4f;
            color: #fff;
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 13px;
            text-decoration: none;
            cursor: pointer;
        }

        .receipt-actions a {
            background: #fff;
            color: #2f7d4f;
        }

        .receipt {
            width: 80mm;
            max-width: 100%;
            margin: 0 auto 24px;
            padding: 12px;
            background: #fff;
        }

        .center {
            text-align: center;
        }

        .shop-name {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .muted {
            color: #333;
        }

        .divider {
            border-top: 1px dashed #111;
            margin: 10px 0;
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin: 3px 0;
        }

        .label {
            font-weight: 700;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 4px 0;
            vertical-align: top;
        }

        th {
            border-bottom: 1px dashed #111;
            text-align: left;
        }

        .text-end {
            text-align: right;
        }

        .product-name {
            font-weight: 700;
        }

        .total-row {
            font-weight: 800;
            font-size: 14px;
        }

        .footer-note {
            margin-top: 12px;
            text-align: center;
            font-weight: 700;
        }

        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }

            body {
                background: #fff;
            }

            .receipt-actions {
                display: none;
            }

            .receipt {
                width: 80mm;
                margin: 0;
                padding: 8px;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-actions">
        <a href="{{ route('pos.index') }}">Back to POS</a>
        <button type="button" onclick="window.print()">Print Receipt</button>
    </div>

    <main class="receipt">
        <header class="center">
            <div class="shop-name">{{ $shop['name'] }}</div>
            <div class="muted">{{ $shop['address'] }}</div>
            <div class="muted">{{ $shop['phone'] }}</div>
        </header>

        <div class="divider"></div>

        <section>
            <div class="row">
                <span class="label">Invoice</span>
                <span>{{ $sale->invoice_no }}</span>
            </div>
            <div class="row">
                <span class="label">Date</span>
                <span>{{ $sale->created_at?->format('Y-m-d H:i') }}</span>
            </div>
            <div class="row">
                <span class="label">Cashier</span>
                <span>{{ $sale->creator?->name ?? 'System' }}</span>
            </div>
            <div class="row">
                <span class="label">Customer</span>
                <span>{{ $sale->customer_name ?: 'Walk-in Customer' }}</span>
            </div>
            <div class="row">
                <span class="label">Phone</span>
                <span>{{ $sale->customer_phone ?: 'N/A' }}</span>
            </div>
        </section>

        <div class="divider"></div>

        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Price</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->saleItems as $item)
                    <tr>
                        <td>
                            <div class="product-name">{{ $item->product?->product_name ?? 'Deleted product' }}</div>
                            @if ((float) $item->discount > 0)
                                <div class="muted">Discount: {{ number_format((float) $item->discount, 2) }}</div>
                            @endif
                        </td>
                        <td class="text-end">{{ $item->quantity }}</td>
                        <td class="text-end">{{ number_format((float) $item->selling_price, 2) }}</td>
                        <td class="text-end">{{ number_format((float) $item->total_price, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="divider"></div>

        <section>
            <div class="row">
                <span>Subtotal</span>
                <span>{{ number_format((float) $sale->subtotal, 2) }}</span>
            </div>
            <div class="row">
                <span>Discount</span>
                <span>{{ number_format((float) $sale->discount, 2) }}</span>
            </div>
            <div class="row">
                <span>Tax</span>
                <span>{{ number_format((float) $sale->tax, 2) }}</span>
            </div>
            <div class="row total-row">
                <span>Grand Total</span>
                <span>{{ number_format((float) $sale->grand_total, 2) }}</span>
            </div>
            <div class="row">
                <span>Payment</span>
                <span>{{ str($sale->payment_method)->replace('_', ' ')->title() }}</span>
            </div>
        </section>

        <div class="divider"></div>

        <footer class="footer-note">
            {{ $shop['footer_note'] }}
        </footer>
    </main>
</body>
</html>
