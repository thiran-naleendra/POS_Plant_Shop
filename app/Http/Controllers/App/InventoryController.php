<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    private const MOVEMENT_TYPES = [
        'stock_in',
        'stock_out',
        'adjustment',
        'damaged',
        'sale',
        'purchase',
        'return',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $stockStatus = $request->query('stock_status');

        $products = Product::query()
            ->with('category')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('product_name', 'like', "%{$search}%")
                        ->orWhere('product_code', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->when($stockStatus === 'low', function ($query) {
                $query->whereColumn('stock_quantity', '<=', 'reorder_level');
            })
            ->when($stockStatus === 'available', function ($query) {
                $query->whereColumn('stock_quantity', '>', 'reorder_level');
            })
            ->orderBy('product_name')
            ->paginate(10)
            ->withQueryString();

        $lowStockCount = Product::query()
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->count();

        return view('inventory.index', compact('products', 'search', 'stockStatus', 'lowStockCount'));
    }

    public function history(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $movementType = $request->query('movement_type');

        $movements = StockMovement::query()
            ->with(['product.category', 'creator'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reference_no', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($query) use ($search) {
                            $query->where('product_name', 'like', "%{$search}%")
                                ->orWhere('product_code', 'like', "%{$search}%")
                                ->orWhere('barcode', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($movementType, self::MOVEMENT_TYPES, true), function ($query) use ($movementType) {
                $query->where('movement_type', $movementType);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('inventory.history', [
            'movements' => $movements,
            'movementTypes' => self::MOVEMENT_TYPES,
            'movementType' => $movementType,
            'search' => $search,
        ]);
    }

    public function stockIn(): View
    {
        return $this->movementForm('stock_in', 'Stock In', 'Add stock quantity to a product.');
    }

    public function stockOut(): View
    {
        return $this->movementForm('stock_out', 'Stock Out', 'Reduce stock quantity for manual stock out.');
    }

    public function adjustment(): View
    {
        return $this->movementForm('adjustment', 'Stock Adjustment', 'Increase or decrease stock after a stock count.');
    }

    public function damaged(): View
    {
        return $this->movementForm('damaged', 'Damaged Stock', 'Record damaged stock and reduce available quantity.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($data): void {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($data['product_id']);

            $quantityChange = $this->quantityChange($data['movement_type'], (int) $data['quantity'], $data['adjustment_action'] ?? null);
            $newQuantity = $product->stock_quantity + $quantityChange;

            if ($newQuantity < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stock quantity cannot go below zero.',
                ]);
            }

            $product->update([
                'stock_quantity' => $newQuantity,
            ]);

            StockMovement::create([
                'product_id' => $product->id,
                'movement_type' => $data['movement_type'],
                'quantity' => abs($quantityChange),
                'reason' => $data['reason'] ?? null,
                'reference_no' => $data['reference_no'] ?? null,
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('inventory.index')
            ->with('success', 'Stock updated successfully.');
    }

    private function movementForm(string $movementType, string $title, string $description): View
    {
        return view('inventory.form', [
            'movementType' => $movementType,
            'title' => $title,
            'description' => $description,
            'products' => Product::query()
                ->where('status', true)
                ->orderBy('product_name')
                ->get(['id', 'product_name', 'product_code', 'stock_quantity', 'unit']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'movement_type' => ['required', 'string', Rule::in(self::MOVEMENT_TYPES)],
            'quantity' => ['required', 'integer', 'min:1'],
            'adjustment_action' => [
                Rule::requiredIf($request->input('movement_type') === 'adjustment'),
                'nullable',
                Rule::in(['increase', 'decrease']),
            ],
            'reason' => ['nullable', 'string', 'max:1000'],
            'reference_no' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function quantityChange(string $movementType, int $quantity, ?string $adjustmentAction): int
    {
        return match ($movementType) {
            'stock_in', 'purchase', 'return' => $quantity,
            'stock_out', 'damaged', 'sale' => -$quantity,
            'adjustment' => $adjustmentAction === 'decrease' ? -$quantity : $quantity,
            default => 0,
        };
    }
}
