<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $reports = [
            ['title' => 'Daily Sales Report', 'route' => 'reports.daily-sales', 'description' => 'Sales grouped by sale date.'],
            ['title' => 'Monthly Sales Report', 'route' => 'reports.monthly-sales', 'description' => 'Sales grouped by month.'],
            ['title' => 'Product Stock Report', 'route' => 'reports.product-stock', 'description' => 'Current product stock and stock value.'],
            ['title' => 'Low Stock Report', 'route' => 'reports.low-stock', 'description' => 'Products at or below reorder level.'],
            ['title' => 'Purchase Report', 'route' => 'reports.purchases', 'description' => 'Supplier purchases for a date range.'],
            ['title' => 'Profit Report', 'route' => 'reports.profit', 'description' => 'Sales, cost estimate, expenses, and net profit.'],
            ['title' => 'Best-selling Products Report', 'route' => 'reports.best-selling-products', 'description' => 'Products ranked by sold quantity.'],
            ['title' => 'Expense Report', 'route' => 'reports.expenses', 'description' => 'Expenses grouped by type.'],
        ];

        return view('reports.index', compact('reports'));
    }

    public function dailySales(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);

        $rows = Sale::query()
            ->selectRaw('DATE(sale_date) as sale_day, COUNT(*) as invoices, SUM(subtotal) as subtotal, SUM(discount) as discount, SUM(tax) as tax, SUM(grand_total) as grand_total')
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->groupBy('sale_day')
            ->orderBy('sale_day')
            ->get();

        return $this->reportView('Daily Sales Report', 'reports.daily-sales', $startDate, $endDate, [
            ['label' => 'Invoices', 'value' => $rows->sum('invoices')],
            ['label' => 'Subtotal', 'value' => $this->money($rows->sum('subtotal'))],
            ['label' => 'Discount', 'value' => $this->money($rows->sum('discount'))],
            ['label' => 'Grand Total', 'value' => $this->money($rows->sum('grand_total'))],
        ], ['Date', 'Invoices', 'Subtotal', 'Discount', 'Tax', 'Grand Total'], $rows->map(fn ($row) => [
            $row->sale_day,
            $row->invoices,
            $this->money($row->subtotal),
            $this->money($row->discount),
            $this->money($row->tax),
            $this->money($row->grand_total),
        ]));
    }

    public function monthlySales(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request, now()->startOfYear(), now()->endOfYear());

        $monthExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', sale_date)"
            : "DATE_FORMAT(sale_date, '%Y-%m')";

        $rows = Sale::query()
            ->selectRaw("{$monthExpression} as sale_month, COUNT(*) as invoices, SUM(subtotal) as subtotal, SUM(discount) as discount, SUM(tax) as tax, SUM(grand_total) as grand_total")
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->groupBy('sale_month')
            ->orderBy('sale_month')
            ->get();

        return $this->reportView('Monthly Sales Report', 'reports.monthly-sales', $startDate, $endDate, [
            ['label' => 'Months', 'value' => $rows->count()],
            ['label' => 'Invoices', 'value' => $rows->sum('invoices')],
            ['label' => 'Tax', 'value' => $this->money($rows->sum('tax'))],
            ['label' => 'Grand Total', 'value' => $this->money($rows->sum('grand_total'))],
        ], ['Month', 'Invoices', 'Subtotal', 'Discount', 'Tax', 'Grand Total'], $rows->map(fn ($row) => [
            $row->sale_month,
            $row->invoices,
            $this->money($row->subtotal),
            $this->money($row->discount),
            $this->money($row->tax),
            $this->money($row->grand_total),
        ]));
    }

    public function productStock(Request $request): View
    {
        $rows = Product::query()
            ->with('category')
            ->orderBy('product_name')
            ->get();

        $stockValue = $rows->sum(fn (Product $product): float => (float) $product->cost_price * $product->stock_quantity);

        return $this->reportView('Product Stock Report', 'reports.product-stock', null, null, [
            ['label' => 'Products', 'value' => $rows->count()],
            ['label' => 'Total Quantity', 'value' => $rows->sum('stock_quantity')],
            ['label' => 'Low Stock', 'value' => $rows->filter(fn (Product $product): bool => $product->stock_quantity <= $product->reorder_level)->count()],
            ['label' => 'Stock Value', 'value' => $this->money($stockValue)],
        ], ['Product', 'Category', 'Code', 'Quantity', 'Reorder Level', 'Cost Price', 'Stock Value'], $rows->map(fn (Product $product) => [
            $product->product_name,
            $product->category?->name ?? 'No category',
            $product->product_code,
            $product->stock_quantity.' '.$product->unit,
            $product->reorder_level.' '.$product->unit,
            $this->money($product->cost_price),
            $this->money((float) $product->cost_price * $product->stock_quantity),
        ]), false);
    }

    public function lowStock(Request $request): View
    {
        $rows = Product::query()
            ->with('category')
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->orderBy('stock_quantity')
            ->get();

        return $this->reportView('Low Stock Report', 'reports.low-stock', null, null, [
            ['label' => 'Low Stock Items', 'value' => $rows->count()],
            ['label' => 'Total Quantity', 'value' => $rows->sum('stock_quantity')],
            ['label' => 'Reorder Needed', 'value' => $rows->sum(fn (Product $product): int => max($product->reorder_level - $product->stock_quantity, 0))],
            ['label' => 'Categories', 'value' => $rows->pluck('category_id')->filter()->unique()->count()],
        ], ['Product', 'Category', 'Code', 'Current Stock', 'Reorder Level', 'Needed'], $rows->map(fn (Product $product) => [
            $product->product_name,
            $product->category?->name ?? 'No category',
            $product->product_code,
            $product->stock_quantity.' '.$product->unit,
            $product->reorder_level.' '.$product->unit,
            max($product->reorder_level - $product->stock_quantity, 0).' '.$product->unit,
        ]), false);
    }

    public function purchases(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);

        $rows = Purchase::query()
            ->with('supplier')
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->orderByDesc('purchase_date')
            ->get();

        return $this->reportView('Purchase Report', 'reports.purchases', $startDate, $endDate, [
            ['label' => 'Purchases', 'value' => $rows->count()],
            ['label' => 'Total Amount', 'value' => $this->money($rows->sum('total_amount'))],
            ['label' => 'Paid', 'value' => $rows->where('payment_status', 'paid')->count()],
            ['label' => 'Pending', 'value' => $rows->where('payment_status', 'pending')->count()],
        ], ['Date', 'Purchase No', 'Supplier', 'Payment Status', 'Total Amount'], $rows->map(fn (Purchase $purchase) => [
            $purchase->purchase_date?->format('Y-m-d'),
            $purchase->purchase_no,
            $purchase->supplier?->supplier_name ?? 'Deleted supplier',
            str($purchase->payment_status)->title(),
            $this->money($purchase->total_amount),
        ]));
    }

    public function profit(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);

        $salesTotal = (float) Sale::query()->whereBetween('sale_date', [$startDate, $endDate])->sum('grand_total');
        $discountTotal = (float) Sale::query()->whereBetween('sale_date', [$startDate, $endDate])->sum('discount');
        $expenseTotal = (float) Expense::query()->whereBetween('expense_date', [$startDate, $endDate])->sum('amount');
        $costTotal = (float) SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->selectRaw('SUM(sale_items.quantity * COALESCE(products.cost_price, 0)) as total_cost')
            ->value('total_cost');
        $grossProfit = $salesTotal - $costTotal;
        $netProfit = $grossProfit - $expenseTotal;

        return $this->reportView('Profit Report', 'reports.profit', $startDate, $endDate, [
            ['label' => 'Sales', 'value' => $this->money($salesTotal)],
            ['label' => 'Cost Estimate', 'value' => $this->money($costTotal)],
            ['label' => 'Expenses', 'value' => $this->money($expenseTotal)],
            ['label' => 'Net Profit', 'value' => $this->money($netProfit)],
        ], ['Metric', 'Amount'], collect([
            ['Sales Total', $this->money($salesTotal)],
            ['Discount Total', $this->money($discountTotal)],
            ['Estimated Product Cost', $this->money($costTotal)],
            ['Gross Profit', $this->money($grossProfit)],
            ['Expenses', $this->money($expenseTotal)],
            ['Net Profit', $this->money($netProfit)],
        ]));
    }

    public function bestSellingProducts(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);

        $rows = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->selectRaw('products.product_name, products.product_code, SUM(sale_items.quantity) as sold_quantity, SUM(sale_items.total_price) as total_sales')
            ->groupBy('products.product_name', 'products.product_code')
            ->orderByDesc('sold_quantity')
            ->limit(50)
            ->get();

        return $this->reportView('Best-selling Products Report', 'reports.best-selling-products', $startDate, $endDate, [
            ['label' => 'Products Sold', 'value' => $rows->count()],
            ['label' => 'Total Quantity', 'value' => $rows->sum('sold_quantity')],
            ['label' => 'Total Sales', 'value' => $this->money($rows->sum('total_sales'))],
            ['label' => 'Top Product', 'value' => $rows->first()?->product_name ?? 'N/A'],
        ], ['Product', 'Code', 'Sold Quantity', 'Total Sales'], $rows->map(fn ($row) => [
            $row->product_name ?? 'Deleted product',
            $row->product_code ?? 'N/A',
            $row->sold_quantity,
            $this->money($row->total_sales),
        ]));
    }

    public function expenses(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);

        $rows = Expense::query()
            ->selectRaw('expense_type, COUNT(*) as expense_count, SUM(amount) as total_amount')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->groupBy('expense_type')
            ->orderByDesc('total_amount')
            ->get();

        return $this->reportView('Expense Report', 'reports.expenses', $startDate, $endDate, [
            ['label' => 'Expense Types', 'value' => $rows->count()],
            ['label' => 'Entries', 'value' => $rows->sum('expense_count')],
            ['label' => 'Total Expenses', 'value' => $this->money($rows->sum('total_amount'))],
            ['label' => 'Top Type', 'value' => $rows->first()?->expense_type ?? 'N/A'],
        ], ['Expense Type', 'Entries', 'Total Amount'], $rows->map(fn ($row) => [
            $row->expense_type,
            $row->expense_count,
            $this->money($row->total_amount),
        ]));
    }

    private function reportView(string $title, string $routeName, ?Carbon $startDate, ?Carbon $endDate, array $cards, array $headers, $rows, bool $showDateFilter = true): View
    {
        return view('reports.show', compact('title', 'routeName', 'startDate', 'endDate', 'cards', 'headers', 'rows', 'showDateFilter'));
    }

    private function dateRange(Request $request, ?Carbon $defaultStart = null, ?Carbon $defaultEnd = null): array
    {
        $startDate = $request->date('start_date') ?? $defaultStart ?? now()->startOfDay();
        $endDate = $request->date('end_date') ?? $defaultEnd ?? now()->endOfDay();

        return [$startDate->startOfDay(), $endDate->endOfDay()];
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2);
    }
}
