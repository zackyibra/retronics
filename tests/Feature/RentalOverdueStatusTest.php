<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalOverdueStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_rental_due_today_is_not_marked_overdue_and_shows_due_today_alert(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Kamera', 'slug' => 'kamera']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Canon EOS 1500D',
            'slug' => 'canon-eos-1500d',
            'price_per_day' => 150000,
            'stock' => 2,
            'condition' => 'Mulus 99%',
            'is_active' => true,
        ]);

        $today = Carbon::today();
        $rental = Rental::create([
            'user_id' => $customer->id,
            'rental_code' => 'RET-DUE-TODAY',
            'start_date' => $today,
            'end_date' => $today,
            'duration_days' => 1,
            'total_price' => 150000,
            'status' => 'in_use',
        ]);

        RentalItem::create([
            'rental_id' => $rental->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price_per_day' => 150000,
            'subtotal' => 150000,
        ]);

        $this->assertFalse($rental->isOverdue());
        $this->assertTrue($rental->isDueToday());
        $this->assertSame(0, $rental->overdueDays());
        $this->assertSame(0.0, $rental->estimatedLateFine());

        // Customer sees "Jatuh Tempo Pengembalian Hari Ini" on order detail
        $this->actingAs($customer)
            ->get(route('rentals.show', $rental->id))
            ->assertOk()
            ->assertSee('Jatuh Tempo Pengembalian Hari Ini')
            ->assertDontSee('Pesanan Terlambat Dikembalikan');

        // Admin returns page shows "Jatuh Tempo Hari Ini", not "Terlambat"
        $this->actingAs($admin)
            ->get(route('admin.returns.index'))
            ->assertOk()
            ->assertSee('Jatuh Tempo Hari Ini')
            ->assertDontSee('Terlambat 1 hari');
    }

    public function test_rental_past_end_date_shows_overdue_warning_and_estimated_fine_for_customer_and_admin(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Kamera', 'slug' => 'kamera']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Canon EOS 1500D',
            'slug' => 'canon-eos-1500d',
            'price_per_day' => 150000,
            'stock' => 2,
            'condition' => 'Mulus 99%',
            'is_active' => true,
        ]);

        $twoDaysAgo = Carbon::today()->subDays(2);
        $yesterday = Carbon::today()->subDay();
        $rental = Rental::create([
            'user_id' => $customer->id,
            'rental_code' => 'RET-OVERDUE-1',
            'start_date' => $twoDaysAgo,
            'end_date' => $yesterday,
            'duration_days' => 2,
            'total_price' => 300000,
            'status' => 'in_use',
        ]);

        RentalItem::create([
            'rental_id' => $rental->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price_per_day' => 150000,
            'subtotal' => 600000,
        ]);

        $this->assertTrue($rental->isOverdue());
        $this->assertFalse($rental->isDueToday());
        $this->assertSame(1, $rental->overdueDays());
        $this->assertSame(100000.0, $rental->estimatedLateFine());

        // Customer sees red overdue banner & estimated fine on /sewa/{id} and /akun/riwayat
        $this->actingAs($customer)
            ->get(route('rentals.show', $rental->id))
            ->assertOk()
            ->assertSee('Pesanan Terlambat Dikembalikan (1 Hari)')
            ->assertSee('Rp100.000');

        $this->actingAs($customer)
            ->get(route('account.rentals'))
            ->assertOk()
            ->assertSee('terlambat 1 hari');

        // Admin returns page shows Terlambat 1 hari
        $this->actingAs($admin)
            ->get(route('admin.returns.index'))
            ->assertOk()
            ->assertSee('Terlambat 1 hari');
    }
}
