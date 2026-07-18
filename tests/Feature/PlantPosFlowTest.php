<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantPosFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_plant_pos_workflows(): void
    {
        $user = User::factory()->create();
        $user->update([
            'role' => User::ROLE_ADMIN,
            'status' => true,
        ]);
        $this->actingAs($user);

        $this->put(route('settings.update'), [
            'shop_name' => 'Plant Test Shop',
            'shop_address' => 'Test Address',
            'shop_phone' => '123456789',
            'invoice_prefix' => 'TST',
            'product_code_prefix' => 'PRD',
            'tax_percentage' => 5,
            'receipt_footer_note' => 'Thanks',
        ])->assertRedirect(route('settings.index'));
        $this->assertDatabaseHas('settings', ['shop_name' => 'Plant Test Shop']);

        $this->post(route('categories.store'), [
            'name' => 'Flower Plants',
            'code' => 'FLOWER-TEST',
            'description' => 'Test category',
            'status' => true,
        ])->assertRedirect(route('categories.index'));
        $category = Category::query()->where('code', 'FLOWER-TEST')->firstOrFail();

        $this->put(route('categories.update', $category), [
            'name' => 'Flower Plants',
            'code' => 'FLOWER-TEST',
            'description' => 'Updated test category',
            'status' => true,
        ])->assertRedirect(route('categories.index'));

        $this->post(route('products.store'), [
            'category_id' => $category->id,
            'product_name' => 'Rose Plant',
            'product_code' => '',
            'barcode' => '',
            'description' => 'Red rose',
            'cost_price' => 100,
            'selling_price' => 150,
            'stock_quantity' => 2,
            'reorder_level' => 3,
            'unit' => 'pcs',
            'status' => true,
        ])->assertRedirect(route('products.index'));
        $product = Product::query()->where('product_name', 'Rose Plant')->firstOrFail();
        $this->assertStringStartsWith('FLW-', $product->product_code);
        $this->assertNotEmpty($product->barcode);
        $this->assertMatchesRegularExpression('/^100\d{9}$/', $product->barcode);
        $this->get(route('products.barcode-labels', [$product, 'quantity' => 3]))
            ->assertOk()
            ->assertSee('Barcode Labels')
            ->assertSee($product->barcode);
        $this->get(route('products.barcodes', ['quantity' => 2]))
            ->assertOk()
            ->assertSee('All Barcodes')
            ->assertSee($product->barcode);

        $this->getJson(route('pos.products.search', ['q' => $product->barcode]))
            ->assertOk()
            ->assertJsonFragment(['barcode' => $product->barcode]);

        $this->post(route('inventory.movements.store'), [
            'product_id' => $product->id,
            'movement_type' => 'stock_in',
            'quantity' => 5,
            'reference_no' => 'TEST-IN',
            'reason' => 'Test stock in',
        ])->assertRedirect(route('inventory.index'));
        $this->assertSame(7, $product->fresh()->stock_quantity);

        $this->post(route('inventory.movements.store'), [
            'product_id' => $product->id,
            'movement_type' => 'stock_out',
            'quantity' => 2,
            'reference_no' => 'TEST-OUT',
            'reason' => 'Test stock out',
        ])->assertRedirect(route('inventory.index'));
        $this->assertSame(5, $product->fresh()->stock_quantity);

        $supplier = Supplier::create([
            'supplier_name' => 'Test Supplier',
            'contact_no' => '123',
            'email' => 'supplier@example.test',
            'address' => 'Supplier address',
            'status' => true,
        ]);

        $this->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchase_no' => 'PUR-TEST-001',
            'purchase_date' => now()->toDateString(),
            'payment_status' => 'paid',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4, 'cost_price' => 90],
            ],
        ])->assertRedirect();
        $this->assertSame(9, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'movement_type' => 'purchase']);

        $this->post(route('pos.sales.store'), [
            'invoice_no' => 'TST-SALE-001',
            'customer_name' => 'Test Customer',
            'customer_phone' => '555',
            'discount' => 10,
            'tax' => 5,
            'payment_method' => 'cash',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3, 'discount' => 0],
            ],
        ])->assertRedirect();
        $this->assertSame(6, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('sales', ['invoice_no' => 'TST-SALE-001']);
        $this->assertDatabaseHas('sale_items', ['product_id' => $product->id, 'quantity' => 3]);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'movement_type' => 'sale']);

        $sale = \App\Models\Sale::query()->where('invoice_no', 'TST-SALE-001')->firstOrFail();
        $this->get(route('sales.index'))->assertOk()->assertSee('TST-SALE-001');
        $this->get(route('sales.show', $sale))->assertOk()->assertSee('Rose Plant');
        $this->get(route('pos.sales.receipt', $sale))->assertOk()->assertSee('Plant Test Shop');

        $this->get(route('reports.low-stock'))->assertOk();
        $this->get(route('reports.daily-sales'))->assertOk();
        $this->get(route('reports.monthly-sales'))->assertOk();
        $this->get(route('reports.date-range-sales'))->assertOk();
        $this->get(route('reports.product-stock'))->assertOk();
        $this->get(route('reports.purchases'))->assertOk();
        $this->get(route('reports.profit'))->assertOk();
        $this->get(route('reports.best-selling-products'))->assertOk();
        $this->get(route('reports.expenses'))->assertOk();
        $this->get(route('reports.cashier-sales'))->assertOk();

        $this->patch(route('categories.toggle-status', $category))->assertRedirect(route('categories.index'));
        $this->delete(route('categories.destroy', $category))->assertRedirect(route('categories.index'));

        $this->assertTrue(StockMovement::query()->where('product_id', $product->id)->exists());
        $this->assertTrue(Setting::query()->where('shop_name', 'Plant Test Shop')->exists());
    }
}
