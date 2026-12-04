<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CashierProductCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_view_only_active_in_stock_products_without_edit_controls()
    {
        $business = Business::create(['name' => 'Store']);
        /** @var User $cashier */
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'business_id' => $business->id,
        ]);

        Product::create([
            'name' => 'Available Item',
            'sku' => 'AVAILABLE-1',
            'stock' => 4,
            'selling_price' => 2500,
            'is_active' => true,
        ]);
        Product::create([
            'name' => 'Out of Stock Item',
            'stock' => 0,
            'is_active' => true,
        ]);
        Product::create([
            'name' => 'Inactive Item',
            'stock' => 5,
            'is_active' => false,
        ]);

        $otherBusiness = Business::create(['name' => 'Other Store']);
        /** @var User $otherUser */
        $otherUser = User::factory()->create([
            'role' => 'admin',
            'business_id' => $otherBusiness->id,
        ]);
        $this->actingAs($otherUser);
        Product::create([
            'name' => 'Other Store Item',
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($cashier)
            ->get(route('cashier.products.index'))
            ->assertOk()
            ->assertSee('Available Item')
            ->assertSee('AVAILABLE-1')
            ->assertDontSee('Out of Stock Item')
            ->assertDontSee('Inactive Item')
            ->assertDontSee('Other Store Item')
            ->assertDontSee('Edit');
    }

    public function test_manager_cannot_open_cashier_product_catalogue()
    {
        $business = Business::create(['name' => 'Store']);
        /** @var User $manager */
        $manager = User::factory()->create([
            'role' => 'manager',
            'business_id' => $business->id,
        ]);

        $this->actingAs($manager)
            ->get(route('cashier.products.index'))
            ->assertForbidden();
    }

    public function test_cashier_session_id_is_stable_across_authenticated_requests()
    {
        $business = Business::create(['name' => 'Store']);
        /** @var User $cashier */
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'business_id' => $business->id,
        ]);

        $this->actingAs($cashier);
        $this->get(route('cashier.products.index'))->assertOk();
        $sessionId = $this->app['session']->driver()->getId();

        $this->get(route('cashier.products.index'))->assertOk();

        $this->assertSame($sessionId, $this->app['session']->driver()->getId());
    }

    public function test_category_seeder_creates_ten_defaults_for_each_business()
    {
        $business = Business::create(['name' => 'Store']);

        $this->seed(CategorySeeder::class);

        $this->assertSame(
            10,
            DB::table('categories')->where('business_id', $business->id)->count()
        );
        $this->assertDatabaseHas('categories', [
            'business_id' => $business->id,
            'name' => 'Snacks & Confectionery',
        ]);
    }
}
