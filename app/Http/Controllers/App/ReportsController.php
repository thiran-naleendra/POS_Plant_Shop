<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function index(): View
    {
        $sections = [
            'Sales Reports' => [
                ['title' => 'Daily Sales Report', 'route' => 'reports.daily-sales', 'description' => 'Invoices and totals for one selected date.', 'roles' => [User::ROLE_ADMIN, User::ROLE_MANAGER]],
                ['title' => 'Monthly Sales Report', 'route' => 'reports.monthly-sales', 'description' => 'Daily sales totals grouped inside one month.', 'roles' => [User::ROLE_ADMIN, User::ROLE_MANAGER]],
                ['title' => 'Date Range Sales Report', 'route' => 'reports.date-range-sales', 'description' => 'All invoices between selected start and end dates.', 'roles' => [User::ROLE_ADMIN, User::ROLE_MANAGER]],
                ['title' => 'Cashier Sales Report', 'route' => 'reports.cashier-sales', 'description' => 'Invoice count and total sales grouped by cashier.', 'roles' => [User::ROLE_ADMIN, User::ROLE_MANAGER]],
            ],
            'Inventory Reports' => [
                ['title' => 'Product Stock Report', 'route' => 'reports.product-stock', 'description' => 'Current stock, reorder levels, prices, and stock value.', 'roles' => [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_INVENTORY_STAFF]],
                ['title' => 'Low Stock Report', 'route' => 'reports.low-stock', 'description' => 'Products at or below reorder level.', 'roles' => [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_INVENTORY_STAFF]],
                ['title' => 'Best Selling Products Report', 'route' => 'reports.best-selling-products', 'description' => 'Products ranked by highest quantity sold.', 'roles' => [User::ROLE_ADMIN, User::ROLE_MANAGER]],
            ],
            'Purchase Reports' => [
                ['title' => 'Purchase Report', 'route' => 'reports.purchases', 'description' => 'Supplier purchase invoices inside a date range.', 'roles' => [User::ROLE_ADMIN, User::ROLE_MANAGER]],
            ],
            'Financial Reports' => [
                ['title' => 'Profit Report', 'route' => 'reports.profit', 'description' => 'Profit by product using sale item price and product cost.', 'roles' => [User::ROLE_ADMIN, User::ROLE_MANAGER]],
                ['title' => 'Expense Report', 'route' => 'reports.expenses', 'description' => 'Expense entries and total expenses by date range.', 'roles' => [User::ROLE_ADMIN, User::ROLE_MANAGER]],
            ],
        ];

        return view('reports.index', compact('sections'));
    }

    public function dailySales(Request $request): View
    {
        $selectedDate = $request->date('date') ?? today();

        $sales = Sale::query()
            ->with('creator')
            ->whereDate('sale_date', $selectedDate)
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $totals = Sale::query()
            ->whereDate('sale_date', $selectedDate)
            ->selectRaw('COUNT(*) as invoice_count, SUM(subtotal) as subtotal, SUM(tax) as tax, SUM(grand_total) as grand_total')
            ->first();

        return $this->reportView('Daily Sales Report', 'reports.daily-sales', [
            ['type' => 'date', 'name' => 'date', 'label' => 'Sales Date', 'value' => $selectedDate->toDateString()],
        ], [
            ['label' => 'Invoice Count', 'value' => (int) $totals->invoice_count],
            ['label' => 'Subtotal', 'value' => $this->money($totals->subtotal)],
            ['label' => 'Tax', 'value' => $this->money($totals->tax)],
            ['label' => 'Total Sales', 'value' => $this->money($totals->grand_total)],
        ], ['Invoice No', 'Customer', 'Cashier', 'Payment', 'Subtotal', 'Discount', 'Tax', 'Grand Total', 'Status'], $sales->through(fn (Sale $sale) => [
            $sale->invoice_no,
            $sale->customer_name ?: 'Walk-in Customer',
            $sale->creator?->name ?? 'System',
            str($sale->payment_method)->replace('_', ' ')->title(),
            $this->money($sale->subtotal),
            $this->money($sale->discount),
            $this->money($sale->tax),
            $this->money($sale->grand_total),
            str($sale->payment_status)->title(),
        ]));
    }

    public function monthlySales(Request $request): View
    {
        $month = (int) ($request->input('month') ?: now()->month);
        $year = (int) ($request->input('year') ?: now()->year);
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $rows = Sale::query()
            ->selectRaw('DATE(sale_date) as sale_day, COUNT(*) as invoice_count, SUM(grand_total) as daily_total')
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->groupBy('sale_day')
            ->orderBy('sale_day')
            ->paginate(15)
            ->withQueryString();
        $totals = Sale::query()
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->selectRaw('COUNT(*) as invoice_count, SUM(grand_total) as grand_total')
            ->first();

        return $this->reportView('Monthly Sales Report', 'reports.monthly-sales', [
            ['type' => 'number', 'name' => 'month', 'label' => 'Month', 'value' => $month, 'min' => 1, 'max' => 12],
            ['type' => 'number', 'name' => 'year', 'label' => 'Year', 'value' => $year, 'min' => 2020, 'max' => 2100],
        ], [
            ['label' => 'Days With Sales', 'value' => $rows->total()],
            ['label' => 'Invoice Count', 'value' => (int) $totals->invoice_count],
            ['label' => 'Month', 'value' => $startDate->format('F Y')],
            ['label' => 'Monthly Grand Total', 'value' => $this->money($totals->grand_total)],
        ], ['Date', 'Invoice Count', 'Daily Total'], $rows->through(fn ($row) => [
            $row->sale_day,
            $row->invoice_count,
            $this->money($row->daily_total),
        ]));
    }

    public function dateRangeSales(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);

        $sales = Sale::query()
            ->with('creator')
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $totals = Sale::query()
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->selectRaw('COUNT(*) as invoice_count, SUM(subtotal) as subtotal, SUM(discount) as discount, SUM(grand_total) as grand_total')
            ->first();

        return $this->reportView('Date Range Sales Report', 'reports.date-range-sales', $this->dateFilters($startDate, $endDate), [
            ['label' => 'Invoice Count', 'value' => (int) $totals->invoice_count],
            ['label' => 'Subtotal', 'value' => $this->money($totals->subtotal)],
            ['label' => 'Discount', 'value' => $this->money($totals->discount)],
            ['label' => 'Total Sales', 'value' => $this->money($totals->grand_total)],
        ], ['Invoice No', 'Date', 'Customer', 'Cashier', 'Payment', 'Subtotal', 'Discount', 'Tax', 'Grand Total'], $sales->through(fn (Sale $sale) => [
            $sale->invoice_no,
            $sale->sale_date?->format('Y-m-d'),
            $sale->customer_name ?: 'Walk-in Customer',
            $sale->creator?->name ?? 'System',
            str($sale->payment_method)->replace('_', ' ')->title(),
            $this->money($sale->subtotal),
            $this->money($sale->discount),
            $this->money($sale->tax),
            $this->money($sale->grand_total),
        ]));
    }

    public function productStock(): View
    {
        $products = Product::query()
            ->with('category')
            ->orderBy('product_name')
            ->paginate(15)
            ->withQueryString();
        $stockSummary = Product::query()
            ->selectRaw('COUNT(*) as product_count, SUM(stock_quantity) as stock_quantity, SUM(stock_quantity * selling_price) as stock_value')
            ->first();
        $lowStockTotal = Product::query()
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->count();

        return $this->reportView('Product Stock Report', 'reports.product-stock', [], [
            ['label' => 'Products', 'value' => (int) $stockSummary->product_count],
            ['label' => 'Current Stock', 'value' => (int) $stockSummary->stock_quantity],
            ['label' => 'Low Stock', 'value' => $lowStockTotal],
            ['label' => 'Stock Value', 'value' => $this->money($stockSummary->stock_value)],
        ], ['Product', 'Code', 'Barcode', 'Category', 'Current Stock', 'Reorder Level', 'Selling Price', 'Stock Value'], $products->through(fn (Product $product) => [
            $product->product_name,
            $product->product_code,
            $product->barcode ?: 'No barcode',
            $product->category?->name ?? 'No category',
            $product->stock_quantity.' '.$product->unit,
            $product->reorder_level.' '.$product->unit,
            $this->money($product->selling_price),
            $this->money($product->stock_quantity * (float) $product->selling_price),
        ]), 'Current inventory snapshot');
    }

    public function lowStock(): View
    {
        $products = Product::query()
            ->with('category')
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->orderBy('stock_quantity')
            ->paginate(15)
            ->withQueryString();
        $lowStockRows = Product::query()
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->get(['stock_quantity', 'reorder_level', 'category_id']);

        return $this->reportView('Low Stock Report', 'reports.low-stock', [], [
            ['label' => 'Low Stock Items', 'value' => $products->total()],
            ['label' => 'Current Stock', 'value' => $lowStockRows->sum('stock_quantity')],
            ['label' => 'Reorder Needed', 'value' => $lowStockRows->sum(fn (Product $product): int => max($product->reorder_level - $product->stock_quantity, 0))],
            ['label' => 'Categories', 'value' => $lowStockRows->pluck('category_id')->filter()->unique()->count()],
        ], ['Product', 'Code', 'Category', 'Current Stock', 'Reorder Level', 'Needed'], $products->through(fn (Product $product) => [
            $product->product_name,
            $product->product_code,
            $product->category?->name ?? 'No category',
            $product->stock_quantity.' '.$product->unit,
            $product->reorder_level.' '.$product->unit,
            max($product->reorder_level - $product->stock_quantity, 0).' '.$product->unit,
        ]), 'Products where current stock is at or below reorder level', 'table-warning');
    }

    public function purchases(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);

        $purchases = Purchase::query()
            ->with('supplier')
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $purchaseTotal = Purchase::query()
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->sum('total_amount');

        return $this->reportView('Purchase Report', 'reports.purchases', $this->dateFilters($startDate, $endDate), [
            ['label' => 'Purchase Count', 'value' => $purchases->total()],
            ['label' => 'Subtotal', 'value' => $this->money($purchaseTotal)],
            ['label' => 'Discount', 'value' => $this->money(0)],
            ['label' => 'Total Purchase Amount', 'value' => $this->money($purchaseTotal)],
        ], ['Purchase No', 'Supplier', 'Purchase Date', 'Subtotal', 'Discount', 'Tax', 'Grand Total', 'Payment Status'], $purchases->through(fn (Purchase $purchase) => [
            $purchase->purchase_no,
            $purchase->supplier?->supplier_name ?? 'Deleted supplier',
            $purchase->purchase_date?->format('Y-m-d'),
            $this->money($purchase->total_amount),
            $this->money(0),
            $this->money(0),
            $this->money($purchase->total_amount),
            str($purchase->payment_status)->title(),
        ]));
    }

    public function profit(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);

        $rows = SaleItem::query()
            ->with('product.category')
            ->whereHas('sale', fn ($query) => $query->whereBetween('sale_date', [$startDate, $endDate]))
            ->get()
            ->groupBy('product_id')
            ->map(function (Collection $items) {
                $product = $items->first()->product;
                $quantitySold = $items->sum('quantity');
                $sellingTotal = $items->sum(fn (SaleItem $item): float => (float) $item->selling_price * $item->quantity);
                $costTotal = $items->sum(fn (SaleItem $item): float => (float) ($item->product?->cost_price ?? 0) * $item->quantity);

                return [
                    $product?->product_name ?? 'Deleted product',
                    $quantitySold,
                    $this->money($sellingTotal),
                    $this->money($costTotal),
                    $this->money($sellingTotal - $costTotal),
                ];
            })
            ->values();

        $totalProfit = $rows->sum(fn (array $row): float => (float) str_replace(',', '', $row[4]));

        return $this->reportView('Profit Report', 'reports.profit', $this->dateFilters($startDate, $endDate), [
            ['label' => 'Products', 'value' => $rows->count()],
            ['label' => 'Quantity Sold', 'value' => $rows->sum(fn (array $row): int => (int) $row[1])],
            ['label' => 'Selling Total', 'value' => $this->money($rows->sum(fn (array $row): float => (float) str_replace(',', '', $row[2])))],
            ['label' => 'Total Profit', 'value' => $this->money($totalProfit)],
        ], ['Product', 'Quantity Sold', 'Selling Total', 'Cost Total', 'Profit Amount'], $this->paginateCollection($rows, $request));
    }

    public function bestSellingProducts(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);

        $rows = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->selectRaw('products.product_name, categories.name as category_name, SUM(sale_items.quantity) as sold_quantity, SUM(sale_items.total_price) as total_sales')
            ->groupBy('products.product_name', 'categories.name')
            ->orderByDesc('sold_quantity')
            ->paginate(15)
            ->withQueryString();
        $bestSellingSummary = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->selectRaw('SUM(sale_items.quantity) as sold_quantity, SUM(sale_items.total_price) as total_sales')
            ->first();

        return $this->reportView('Best Selling Products Report', 'reports.best-selling-products', $this->dateFilters($startDate, $endDate), [
            ['label' => 'Products', 'value' => $rows->total()],
            ['label' => 'Quantity Sold', 'value' => (int) $bestSellingSummary->sold_quantity],
            ['label' => 'Total Sales', 'value' => $this->money($bestSellingSummary->total_sales)],
            ['label' => 'Top Product', 'value' => $rows->first()?->product_name ?? 'N/A'],
        ], ['Product', 'Category', 'Total Quantity Sold', 'Total Sales Amount'], $rows->through(fn ($row) => [
            $row->product_name ?? 'Deleted product',
            $row->category_name ?? 'No category',
            $row->sold_quantity,
            $this->money($row->total_sales),
        ]));
    }

    public function expenses(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);

        $expenses = Expense::query()
            ->with('creator')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->latest('expense_date')
            ->paginate(15)
            ->withQueryString();
        $expenseSummary = Expense::query()
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->selectRaw('COUNT(*) as entry_count, SUM(amount) as total_amount')
            ->first();
        $topExpenseType = Expense::query()
            ->selectRaw('expense_type, SUM(amount) as type_total')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->groupBy('expense_type')
            ->orderByDesc('type_total')
            ->value('expense_type');

        return $this->reportView('Expense Report', 'reports.expenses', $this->dateFilters($startDate, $endDate), [
            ['label' => 'Entries', 'value' => (int) $expenseSummary->entry_count],
            ['label' => 'Expense Types', 'value' => Expense::query()->whereBetween('expense_date', [$startDate, $endDate])->distinct('expense_type')->count('expense_type')],
            ['label' => 'Total Expenses', 'value' => $this->money($expenseSummary->total_amount)],
            ['label' => 'Top Type', 'value' => $topExpenseType ?? 'N/A'],
        ], ['Expense Date', 'Expense Type', 'Amount', 'Description', 'Created By'], $expenses->through(fn (Expense $expense) => [
            $expense->expense_date?->format('Y-m-d'),
            $expense->expense_type,
            $this->money($expense->amount),
            $expense->description ?: 'No description',
            $expense->creator?->name ?? 'System',
        ]));
    }

    public function cashierSales(Request $request): View
    {
        [$startDate, $endDate] = $this->dateRange($request);
        $cashierId = $request->query('cashier_id');
        $cashiers = User::query()
            ->whereIn('role', [User::ROLE_CASHIER, User::ROLE_ADMIN])
            ->orderBy('name')
            ->get(['id', 'name']);

        $rows = Sale::query()
            ->with('creator')
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->when($cashierId, fn ($query) => $query->where('created_by', $cashierId))
            ->selectRaw('created_by, COUNT(*) as invoice_count, SUM(grand_total) as total_sales')
            ->groupBy('created_by')
            ->paginate(15)
            ->withQueryString();
        $cashierSummary = Sale::query()
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->when($cashierId, fn ($query) => $query->where('created_by', $cashierId))
            ->selectRaw('COUNT(*) as invoice_count, SUM(grand_total) as total_sales, COUNT(DISTINCT created_by) as cashier_count')
            ->first();

        return $this->reportView('Cashier Sales Report', 'reports.cashier-sales', array_merge($this->dateFilters($startDate, $endDate), [
            ['type' => 'select', 'name' => 'cashier_id', 'label' => 'Cashier', 'value' => $cashierId, 'options' => $cashiers->map(fn (User $user) => ['value' => $user->id, 'label' => $user->name])->all()],
        ]), [
            ['label' => 'Cashiers', 'value' => (int) $cashierSummary->cashier_count],
            ['label' => 'Invoice Count', 'value' => (int) $cashierSummary->invoice_count],
            ['label' => 'Total Sales Amount', 'value' => $this->money($cashierSummary->total_sales)],
            ['label' => 'Date Range', 'value' => $startDate->format('Y-m-d').' to '.$endDate->format('Y-m-d')],
        ], ['Cashier Name', 'Invoice Count', 'Total Sales Amount'], $rows->through(fn ($row) => [
            User::find($row->created_by)?->name ?? 'System',
            $row->invoice_count,
            $this->money($row->total_sales),
        ]));
    }

    private function reportView(string $title, string $routeName, array $filters, array $cards, array $headers, $rows, string $subtitle = '', string $rowClass = ''): View
    {
        return view('reports.show', compact('title', 'routeName', 'filters', 'cards', 'headers', 'rows', 'subtitle', 'rowClass'));
    }

    private function dateRange(Request $request): array
    {
        $startDate = $request->date('start_date') ?? today();
        $endDate = $request->date('end_date') ?? today();

        return [$startDate->startOfDay(), $endDate->endOfDay()];
    }

    private function dateFilters(Carbon $startDate, Carbon $endDate): array
    {
        return [
            ['type' => 'date', 'name' => 'start_date', 'label' => 'Start Date', 'value' => $startDate->toDateString()],
            ['type' => 'date', 'name' => 'end_date', 'label' => 'End Date', 'value' => $endDate->toDateString()],
        ];
    }

    private function paginateCollection(Collection $rows, Request $request): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2);
    }
}
