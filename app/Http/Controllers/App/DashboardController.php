<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $totalProducts = Product::query()->count();
        $activeProducts = Product::query()->where('status', true)->count();
        $totalStockQuantity = Product::query()->sum('stock_quantity');
        $stockValue = Product::query()
            ->selectRaw('SUM(stock_quantity * cost_price) as stock_value')
            ->value('stock_value') ?? 0;
        $lowStockCount = Product::query()
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->count();
        $todaySales = Sale::query()
            ->whereDate('sale_date', today())
            ->sum('grand_total');
        $todayPurchases = Purchase::query()
            ->whereDate('purchase_date', today())
            ->sum('total_amount');
        $supplierCount = Supplier::query()->count();

        $lowStockProducts = Product::query()
            ->with('category')
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->orderBy('stock_quantity')
            ->limit(6)
            ->get();

        $recentMovements = StockMovement::query()
            ->with(['product', 'creator'])
            ->latest()
            ->limit(8)
            ->get();

        $recentSales = Sale::query()
            ->with('creator')
            ->latest()
            ->limit(5)
            ->get();

        return view('pages.dashboard', compact(
            'totalProducts',
            'activeProducts',
            'totalStockQuantity',
            'stockValue',
            'lowStockCount',
            'todaySales',
            'todayPurchases',
            'supplierCount',
            'lowStockProducts',
            'recentMovements',
            'recentSales',
        ));
    }
}
