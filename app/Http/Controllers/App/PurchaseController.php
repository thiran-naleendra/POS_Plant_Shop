<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $paymentStatus = $request->query('payment_status');

        $purchases = Purchase::query()
            ->with(['supplier', 'creator'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('purchase_no', 'like', "%{$search}%")
                        ->orWhereHas('supplier', function ($query) use ($search) {
                            $query->where('supplier_name', 'like', "%{$search}%")
                                ->orWhere('contact_no', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($paymentStatus, ['pending', 'partial', 'paid'], true), function ($query) use ($paymentStatus) {
                $query->where('payment_status', $paymentStatus);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('purchases.index', compact('purchases', 'search', 'paymentStatus'));
    }

    public function create(): View
    {
        return view('purchases.create', [
            'purchaseNo' => $this->generatePurchaseNo(),
            'suppliers' => Supplier::query()
                ->where('status', true)
                ->orderBy('supplier_name')
                ->get(['id', 'supplier_name']),
            'products' => Product::query()
                ->where('status', true)
                ->orderBy('product_name')
                ->get(['id', 'product_name', 'product_code', 'cost_price', 'stock_quantity', 'unit']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        $purchase = DB::transaction(function () use ($data): Purchase {
            $totalAmount = collect($data['items'])
                ->sum(fn (array $item): float => (int) $item['quantity'] * (float) $item['cost_price']);

            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'],
                'purchase_no' => $data['purchase_no'] ?: $this->generatePurchaseNo(),
                'purchase_date' => $data['purchase_date'],
                'total_amount' => $totalAmount,
                'payment_status' => $data['payment_status'],
                'created_by' => auth()->id(),
            ]);

            foreach ($data['items'] as $item) {
                $product = Product::query()
                    ->lockForUpdate()
                    ->findOrFail($item['product_id']);

                $quantity = (int) $item['quantity'];
                $costPrice = (float) $item['cost_price'];
                $lineTotal = $quantity * $costPrice;

                $purchase->purchaseItems()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'cost_price' => $costPrice,
                    'total_price' => $lineTotal,
                ]);

                $product->update([
                    'stock_quantity' => $product->stock_quantity + $quantity,
                    'cost_price' => $costPrice,
                ]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'movement_type' => 'purchase',
                    'quantity' => $quantity,
                    'reason' => 'Purchase invoice received.',
                    'reference_no' => $purchase->purchase_no,
                    'created_by' => auth()->id(),
                ]);
            }

            return $purchase;
        });

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Purchase saved successfully.');
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['supplier', 'creator', 'purchaseItems.product']);

        return view('purchases.show', compact('purchase'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'purchase_no' => ['nullable', 'string', 'max:100', Rule::unique('purchases', 'purchase_no')],
            'purchase_date' => ['required', 'date'],
            'payment_status' => ['required', 'string', Rule::in(['pending', 'partial', 'paid'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.cost_price' => ['required', 'numeric', 'min:0'],
        ]);
    }

    private function generatePurchaseNo(): string
    {
        $prefix = 'PUR-'.now()->format('Ymd').'-';
        $latest = Purchase::query()
            ->where('purchase_no', 'like', "{$prefix}%")
            ->orderByDesc('purchase_no')
            ->value('purchase_no');

        $nextNumber = 1;

        if (is_string($latest) && preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $purchaseNo = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = Purchase::query()->where('purchase_no', $purchaseNo)->exists();
            $nextNumber++;
        } while ($exists);

        return $purchaseNo;
    }
}
