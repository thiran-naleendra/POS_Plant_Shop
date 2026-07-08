<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $categoryId = $request->query('category_id');

        $products = Product::query()
            ->with('category')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('product_name', 'like', "%{$search}%")
                        ->orWhere('product_code', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, function ($query) use ($categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => $this->categoryOptions(),
            'search' => $search,
            'categoryId' => $categoryId,
        ]);
    }

    public function create(): View
    {
        return view('products.create', [
            'product' => new Product([
                'stock_quantity' => 0,
                'reorder_level' => 0,
                'unit' => 'pcs',
                'status' => true,
            ]),
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['barcode'] = $data['barcode'] ?: null;
        $data['product_code'] = $this->resolveProductCode($data);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        Product::create($data);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validatedData($request, $product);
        $data['barcode'] = $data['barcode'] ?: null;
        $data['product_code'] = $this->resolveProductCode($data, $product);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', 'Product deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Product $product = null): array
    {
        $productId = $product?->id;

        return $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'product_name' => ['required', 'string', 'max:255'],
            'product_code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'product_code')->ignore($productId),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')->ignore($productId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:50'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', 'boolean'],
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function resolveProductCode(array $data, ?Product $product = null): string
    {
        $productCode = trim((string) ($data['product_code'] ?? ''));

        if ($product !== null && $productCode !== '') {
            return $productCode;
        }

        if ($productCode !== '' && ($data['barcode'] ?? null)) {
            return $productCode;
        }

        return $this->generateProductCode((int) $data['category_id'], $product);
    }

    private function generateProductCode(int $categoryId, ?Product $product = null): string
    {
        $category = Category::findOrFail($categoryId);
        $prefix = $this->prefixForCategory($category->name);
        $nextNumber = 1;

        $latestCode = Product::withTrashed()
            ->where('id', '!=', $product?->id)
            ->where('product_code', 'like', "{$prefix}-%")
            ->orderByDesc('product_code')
            ->value('product_code');

        if (is_string($latestCode) && preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', $latestCode, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $code = sprintf('%s-%04d', $prefix, $nextNumber);
            $exists = Product::withTrashed()
                ->where('product_code', $code)
                ->when($product, fn ($query) => $query->where('id', '!=', $product->id))
                ->exists();
            $nextNumber++;
        } while ($exists);

        return $code;
    }

    private function prefixForCategory(string $categoryName): string
    {
        return match ($categoryName) {
            'Flower Plants' => 'FLW',
            'Indoor Plants' => 'IND',
            'Outdoor Plants' => 'OUT',
            'Vegetable Plants' => 'VEG',
            'Fertilizer' => 'FRT',
            'Pots' => 'POT',
            'Soil / Compost' => 'SOL',
            'Seeds' => 'SED',
            'Gardening Tools' => 'TOL',
            'Other Items' => 'OTH',
            default => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $categoryName) ?: (Setting::query()->value('product_code_prefix') ?: 'PRD'), 0, 3)),
        };
    }

    private function categoryOptions()
    {
        return Category::query()
            ->where('status', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
