<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductMaintenanceStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_set_partial_maintenance_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Kamera', 'slug' => 'kamera']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Canon EOS R50',
            'slug' => 'canon-eos-r50',
            'price_per_day' => 200000,
            'stock' => 3,
            'maintenance_stock' => 0,
            'condition' => 'Mulus 99%',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.products.update', $product->id), [
            'category_id' => $category->id,
            'name' => 'Canon EOS R50',
            'price_per_day' => 200000,
            'stock' => 3,
            'maintenance_stock' => 1,
            'condition' => 'Mulus 99%',
            'is_active' => 1,
        ]);

        $response->assertRedirect();
        $product->refresh();

        $this->assertSame(3, $product->stock);
        $this->assertSame(1, $product->maintenance_stock);
        $this->assertSame(2, $product->rentableStock());
    }

    public function test_maintenance_stock_cannot_exceed_physical_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Kamera', 'slug' => 'kamera']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Canon EOS R50',
            'slug' => 'canon-eos-r50',
            'price_per_day' => 200000,
            'stock' => 3,
            'maintenance_stock' => 0,
            'condition' => 'Mulus 99%',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.products.update', $product->id), [
            'category_id' => $category->id,
            'name' => 'Canon EOS R50',
            'price_per_day' => 200000,
            'stock' => 3,
            'maintenance_stock' => 4,
            'condition' => 'Mulus 99%',
            'is_active' => 1,
        ]);

        $response->assertSessionHasErrors('maintenance_stock');
    }

    public function test_customer_can_rent_healthy_units_while_partial_units_are_in_maintenance(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Kamera', 'slug' => 'kamera']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Canon EOS R50',
            'slug' => 'canon-eos-r50',
            'price_per_day' => 200000,
            'stock' => 3,
            'maintenance_stock' => 1,
            'condition' => 'Mulus 99%',
            'is_active' => true,
        ]);

        // Product page shows 2 available units, not 3
        $this->actingAs($customer)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Unit Siap Sewa (2 Unit)');

        // Trying to add 3 units fails
        $this->actingAs($customer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 3,
            ])
            ->assertSessionHas('error');

        // Adding 2 healthy units succeeds
        $this->actingAs($customer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertSessionHas('success');
    }

    public function test_product_is_blocked_when_all_units_are_in_maintenance(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Kamera', 'slug' => 'kamera']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Canon EOS R50',
            'slug' => 'canon-eos-r50',
            'price_per_day' => 200000,
            'stock' => 3,
            'maintenance_stock' => 3,
            'condition' => 'Mulus 99%',
            'is_active' => true,
        ]);

        $this->assertSame(0, $product->rentableStock());

        $this->actingAs($customer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertSessionHas('error');
    }
}
