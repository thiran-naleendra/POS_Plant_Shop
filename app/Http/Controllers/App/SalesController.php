<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $paymentMethod = $request->query('payment_method');
        $paymentStatus = $request->query('payment_status');
        $startDate = $request->date('start_date');
        $endDate = $request->date('end_date');

        $baseQuery = Sale::query()
            ->with('creator')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('invoice_no', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%")
                        ->orWhereHas('creator', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($paymentMethod, ['cash', 'card', 'bank_transfer'], true), fn ($query) => $query->where('payment_method', $paymentMethod))
            ->when(in_array($paymentStatus, ['paid', 'pending', 'partial'], true), fn ($query) => $query->where('payment_status', $paymentStatus))
            ->when($startDate, fn ($query) => $query->whereDate('sale_date', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('sale_date', '<=', $endDate));

        $summary = (clone $baseQuery)
            ->selectRaw('COUNT(*) as invoice_count, SUM(subtotal) as subtotal, SUM(discount) as discount, SUM(tax) as tax, SUM(grand_total) as grand_total')
            ->first();

        $sales = $baseQuery
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('sales.index', compact(
            'sales',
            'summary',
            'search',
            'paymentMethod',
            'paymentStatus',
            'startDate',
            'endDate',
        ));
    }

    public function show(Sale $sale): View
    {
        $sale->load(['creator', 'saleItems.product.category']);

        return view('sales.show', compact('sale'));
    }
}
