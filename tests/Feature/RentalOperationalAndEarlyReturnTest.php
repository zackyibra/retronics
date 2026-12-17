<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\RentalVerification;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DemoPresentationSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalOperationalAndEarlyReturnTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);

        $category = Category::create(['name' => 'Kamera', 'is_active' => true]);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Canon EOS R50',
            'slug' => 'canon-eos-r50',
            'price_per_day' => 200000,
            'stock' => 3,
            'condition' => 'sangat baik',
            'is_active' => true,
        ]);
    }

    public function test_admin_rentals_all_active_count_stays_accurate_when_filtering_tabs(): void
    {
        Rental::create([
            'user_id' => $this->customer->id,
            'rental_code' => 'RET-TAB-01',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'duration_days' => 2,
            'total_price' => 400000,
            'status' => 'in_use',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', [
            'status' => 'waiting_verification',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Semua aktif (1)');
        $response->assertSee('Butuh verifikasi (0)');
    }

    public function test_admin_cannot_double_click_or_revert_operational_status(): void
    {
        $rental = Rental::create([
            'user_id' => $this->customer->id,
            'rental_code' => 'RET-STEP-01',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'duration_days' => 2,
            'total_price' => 400000,
            'status' => 'ready_pickup',
        ]);

        RentalVerification::create([
            'rental_id' => $rental->id,
            'user_id' => $this->customer->id,
            'verification_status' => RentalVerification::STATUS_DISETUJUI,
        ]);

        // Clicking same status (double-click) is blocked
        $sameResponse = $this->actingAs($this->admin)->post(route('admin.rentals.update_status', $rental->id), [
            'status' => 'ready_pickup',
        ]);
        $sameResponse->assertSessionHas('error');
        $this->assertEquals('ready_pickup', $rental->fresh()->status);

        // Going backwards to preparing is blocked
        $backResponse = $this->actingAs($this->admin)->post(route('admin.rentals.update_status', $rental->id), [
            'status' => 'preparing',
        ]);
        $backResponse->assertSessionHas('error');
        $this->assertEquals('ready_pickup', $rental->fresh()->status);

        // Advancing to in_use succeeds
        $nextResponse = $this->actingAs($this->admin)->post(route('admin.rentals.update_status', $rental->id), [
            'status' => 'in_use',
        ]);
        $nextResponse->assertSessionHas('success');
        $this->assertEquals('in_use', $rental->fresh()->status);
    }

    public function test_customer_can_request_early_return_before_deadline_and_admin_can_complete(): void
    {
        $rental = Rental::create([
            'user_id' => $this->customer->id,
            'rental_code' => 'RET-EARLY-01',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'duration_days' => 4,
            'total_price' => 800000,
            'status' => 'in_use',
        ]);

        RentalItem::create([
            'rental_id' => $rental->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'price_per_day' => 200000,
            'subtotal' => 800000,
        ]);

        $returnRes = $this->actingAs($this->customer)->post(route('rentals.return', $rental->id), [
            'return_note' => 'Pemotretan selesai lebih awal.',
        ]);

        $returnRes->assertSessionHas('success');
        $this->assertEquals('returned', $rental->fresh()->status);

        $adminCompleteRes = $this->actingAs($this->admin)->post(route('admin.returns.process', $rental->id), [
            'item_condition_after' => 'layak_tersedia',
        ]);

        $adminCompleteRes->assertSessionHas('success');
        $this->assertEquals('completed', $rental->fresh()->status);
        $this->assertEquals(0.0, (float) $rental->fresh()->total_fines);
    }

    public function test_demo_presentation_seeder_populates_yusuf_account_and_scenarios(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);
        $this->seed(DemoPresentationSeeder::class);

        $yusuf = User::where('email', 'yusuf12@gmail.com')->first();
        $this->assertNotNull($yusuf);
        $this->assertGreaterThanOrEqual(9, $yusuf->rentals()->count());
        $this->assertTrue($yusuf->rentals()->where('status', 'pending_payment')->exists());
        $this->assertTrue($yusuf->rentals()->where('status', 'waiting_verification')->exists());
        $this->assertTrue($yusuf->rentals()->where('status', 'completed')->exists());
        $this->assertTrue($yusuf->rentals()->where('status', 'in_use')->get()->contains->isOverdue());
        $this->assertTrue($yusuf->rentals()->where('rental_code', 'RET-YSF-011')->where('status', 'in_use')->where('duration_days', 3)->exists());
    }
}
