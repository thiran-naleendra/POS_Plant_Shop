<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(): View
    {
        $settings = Setting::query()->first();

        return view('pos.index', [
            'invoiceNo' => $this->generateInvoiceNo($settings?->invoice_prefix),
            'taxPercentage' => (float) ($settings?->tax_percentage ?? 0),
        ]);
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q'));

        if ($search === '') {
            return response()->json([]);
        }

        $products = Product::query()
            ->where('status', true)
            ->where(function ($query) use ($search) {
                $query->where('barcode', 'like', "%{$search}%")
                    ->orWhere('product_code', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%");
            })
            ->orderBy('product_name')
            ->limit(10)
            ->get(['id', 'product_name', 'product_code', 'barcode', 'selling_price', 'stock_quantity', 'unit']);

        return response()->json($products);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        $sale = DB::transaction(function () use ($data): Sale {
            $subtotal = 0;
            $items = [];

            foreach ($data['items'] as $item) {
                $product = Product::query()
                    ->lockForUpdate()
                    ->findOrFail($item['product_id']);

                $quantity = (int) $item['quantity'];

                if ($product->stock_quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->product_name} has only {$product->stock_quantity} {$product->unit} in stock.",
                    ]);
                }

                $sellingPrice = (float) $product->selling_price;
                $lineDiscount = (float) ($item['discount'] ?? 0);
                $lineTotal = max(($quantity * $sellingPrice) - $lineDiscount, 0);
                $subtotal += $lineTotal;

                $items[] = compact('product', 'quantity', 'sellingPrice', 'lineDiscount', 'lineTotal');
            }

            $saleDiscount = min((float) ($data['discount'] ?? 0), $subtotal);
            $tax = max((float) ($data['tax'] ?? 0), 0);
            $grandTotal = max($subtotal - $saleDiscount + $tax, 0);

            $sale = Sale::create([
                'invoice_no' => $data['invoice_no'] ?: $this->generateInvoiceNo(),
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'sale_date' => now()->toDateString(),
                'subtotal' => $subtotal,
                'discount' => $saleDiscount,
                'tax' => $tax,
                'grand_total' => $grandTotal,
                'payment_method' => $data['payment_method'],
                'payment_status' => 'paid',
                'created_by' => auth()->id(),
            ]);

            foreach ($items as $item) {
                $item['product']->update([
                    'stock_quantity' => $item['product']->stock_quantity - $item['quantity'],
                ]);

                $sale->saleItems()->create([
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'selling_price' => $item['sellingPrice'],
                    'discount' => $item['lineDiscount'],
                    'total_price' => $item['lineTotal'],
                ]);

                StockMovement::create([
                    'product_id' => $item['product']->id,
                    'movement_type' => 'sale',
                    'quantity' => $item['quantity'],
                    'reason' => 'POS sale completed.',
                    'reference_no' => $sale->invoice_no,
                    'created_by' => auth()->id(),
                ]);
            }

            return $sale;
        });

        return redirect()
            ->route('pos.sales.receipt', $sale)
            ->with('success', "Sale {$sale->invoice_no} completed successfully.");
    }

    public function receipt(Sale $sale): View
    {
        $sale->load(['saleItems.product', 'creator']);
        $settings = Setting::query()->first();

        return view('pos.receipt', [
            'sale' => $sale,
            'shop' => [
                'name' => $settings?->shop_name ?: 'Plant POS Inventory System',
                'address' => $settings?->shop_address ?: 'Shop address not configured',
                'phone' => $settings?->shop_phone ?: 'Shop phone not configured',
                'footer_note' => $settings?->receipt_footer_note ?: 'Thank you for your purchase.',
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'invoice_no' => ['nullable', 'string', 'max:100', Rule::unique('sales', 'invoice_no')],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', Rule::in(['cash', 'card', 'bank_transfer'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    private function generateInvoiceNo(?string $configuredPrefix = null): string
    {
        $invoicePrefix = $configuredPrefix ?: Setting::query()->value('invoice_prefix') ?: 'INV';
        $prefix = strtoupper($invoicePrefix).'-'.now()->format('Ymd').'-';
        $latest = Sale::query()
            ->where('invoice_no', 'like', "{$prefix}%")
            ->orderByDesc('invoice_no')
            ->value('invoice_no');

        $nextNumber = 1;

        if (is_string($latest) && preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $invoiceNo = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = Sale::query()->where('invoice_no', $invoiceNo)->exists();
            $nextNumber++;
        } while ($exists);

        return $invoiceNo;
    }
}
