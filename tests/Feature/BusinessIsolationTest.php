<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\BusinessStarterProducts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BusinessIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_product_search_only_returns_the_current_business_products()
    {
        $businessA = Business::create(['name' => 'Business A']);
        $businessB = Business::create(['name' => 'Business B']);

        /** @var User $userA */
        $userA = User::factory()->create([
            'role' => 'admin',
            'business_id' => $businessA->getKey(),
        ]);
        /** @var User $userB */
        $userB = User::factory()->create([
            'role' => 'admin',
            'business_id' => $businessB->getKey(),
        ]);

        $this->actingAs($userA);
        Product::create(['name' => 'Shared Search Item', 'stock' => 5]);

        $this->actingAs($userB);
        $productB = Product::create(['name' => 'Shared Search Item', 'stock' => 7]);

        $response = $this->postJson('/cashier/search', ['q' => 'Shared Search Item']);

        $response->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.id', $productB->getKey());
    }

    public function test_checkout_rejects_a_product_owned_by_another_business()
    {
        $businessA = Business::create(['name' => 'Business A']);
        $businessB = Business::create(['name' => 'Business B']);
        /** @var User $userA */
        $userA = User::factory()->create([
            'role' => 'admin',
            'business_id' => $businessA->getKey(),
        ]);
        /** @var User $userB */
        $userB = User::factory()->create([
            'role' => 'admin',
            'business_id' => $businessB->getKey(),
        ]);

        $this->actingAs($userB);
        $foreignProduct = Product::create([
            'name' => 'Private Product',
            'stock' => 5,
            'selling_price' => 10,
        ]);

        $this->actingAs($userA)
            ->postJson('/cashier/checkout', [
                'cart' => [[
                    'product_id' => $foreignProduct->getKey(),
                    'qty' => 1,
                    'price' => 10,
                ]],
                'payment' => 'cash',
            ])
            ->assertStatus(422)
            ->assertJson(['error' => 'A product is unavailable in this business']);

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseHas('products', [
            'id' => $foreignProduct->getKey(),
            'stock' => 5,
        ]);
    }

    public function test_starter_products_are_business_scoped_and_legacy_rows_are_updated_in_place()
    {
        $business = Business::create(['name' => 'New Store']);
        $otherBusiness = Business::create(['name' => 'Other Store']);

        DB::table('products')->insert([
            'name' => 'Demo Bottled Water 500ml',
            'sku' => 'DEMO-WATER-500',
            'business_id' => $business->getKey(),
            'stock' => 25,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('products')->insert([
            'name' => 'Other Store Item',
            'sku' => 'OTHER-STORE-ITEM',
            'business_id' => $otherBusiness->getKey(),
            'stock' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $starterProducts = app(BusinessStarterProducts::class);
        $starterProducts->seedForBusiness((int) $business->getKey());
        $starterProducts->seedForBusiness((int) $business->getKey());

        $this->assertSame(5, DB::table('products')->where('business_id', $business->getKey())->count());
        $this->assertSame(1, DB::table('products')->where('business_id', $otherBusiness->getKey())->count());
        $this->assertDatabaseHas('products', [
            'business_id' => $business->getKey(),
            'name' => 'Bottled Water 500ml',
            'sku' => 'WATER-500-B' . $business->getKey(),
        ]);
        $this->assertDatabaseMissing('products', ['sku' => 'DEMO-WATER-500']);
    }

    public function test_registration_creates_a_business_owner_and_requires_matching_password_confirmation()
    {
        $existingBusiness = Business::firstOrFail();
        DB::table('products')->insert([
            'name' => 'Existing Business Stock',
            'sku' => 'EXISTING-BUSINESS-STOCK',
            'business_id' => $existingBusiness->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->from('/register')->post('/register', [
            'business_name' => 'New Business',
            'name' => 'Business Owner',
            'email' => 'owner@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'not-the-same',
        ])->assertRedirect('/register')->assertSessionHasErrors('password');

        $this->assertDatabaseCount('businesses', 1);

        $this->post('/register', [
            'business_name' => 'New Business',
            'business_phone' => '+256700123456',
            'name' => 'Business Owner',
            'email' => 'owner@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('login'))
            ->assertSessionMissing('_old_input');

        $business = Business::where('name', 'New Business')->firstOrFail();
        $this->assertDatabaseCount('businesses', 2);
        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.test',
            'role' => 'admin',
            'business_id' => $business->getKey(),
        ]);
        $this->assertDatabaseHas('businesses', [
            'id' => $business->getKey(),
            'phone' => '+256700123456',
        ]);
        $this->assertSame(
            5,
            DB::table('products')->where('business_id', $business->getKey())->count()
        );
        $this->assertDatabaseHas('products', [
            'business_id' => $business->getKey(),
            'name' => 'Bottled Water 500ml',
            'sku' => 'WATER-500-B' . $business->getKey(),
        ]);
        $this->assertSame(
            10,
            DB::table('categories')->where('business_id', $business->getKey())->count()
        );
        $this->assertDatabaseHas('categories', [
            'business_id' => $business->getKey(),
            'name' => 'Beverages',
        ]);

        $owner = User::where('email', 'owner@example.test')->firstOrFail();
        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Bottled Water 500ml')
            ->assertDontSee('Existing Business Stock');

        $this->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Beverages');

        $this->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Beverages');

        $sale = Sale::create([
            'user_id' => $owner->getKey(),
            'total' => 0,
        ]);

        $this->get(route('cashier.sales.show', ['id' => $sale->getKey()]))
            ->assertOk()
            ->assertSee('+256700123456');
    }

    public function test_admin_can_create_staff_but_cannot_create_another_admin()
    {
        $business = Business::create(['name' => 'Business']);
        /** @var User $admin */
        $admin = User::factory()->create([
            'role' => 'admin',
            'business_id' => $business->getKey(),
        ]);

        $this->actingAs($admin)
            ->from('/admin/users/create')
            ->post('/admin/users', [
                'name' => 'Another Admin',
                'email' => 'another-admin@example.test',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'admin',
            ])
            ->assertRedirect('/admin/users/create')
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'another-admin@example.test']);

        $this->post('/admin/users', [
            'name' => 'Cashier',
            'email' => 'cashier@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'cashier',
        ])->assertRedirect(route('admin.users.index'))
            ->assertSessionMissing('_old_input');

        $this->assertDatabaseHas('users', [
            'email' => 'cashier@example.test',
            'role' => 'cashier',
            'business_id' => $business->getKey(),
        ]);
    }

    public function test_admin_cannot_promote_staff_user_to_admin()
    {
        $business = Business::create(['name' => 'Business']);
        /** @var User $admin */
        $admin = User::factory()->create([
            'role' => 'admin',
            'business_id' => $business->getKey(),
        ]);
        /** @var User $cashier */
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'business_id' => $business->getKey(),
        ]);
        $cashierId = $cashier->getKey();

        $this->actingAs($admin)
            ->from('/admin/users/' . $cashierId . '/edit')
            ->put('/admin/users/' . $cashierId, [
                'name' => $cashier->name,
                'email' => $cashier->email,
                'role' => 'admin',
            ])
            ->assertRedirect('/admin/users/' . $cashierId . '/edit')
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', [
            'id' => $cashierId,
            'role' => 'cashier',
        ]);
    }

    public function test_cashier_dashboard_has_a_visible_point_of_sale_link()
    {
        $business = Business::create(['name' => 'Business']);
        /** @var User $cashier */
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'business_id' => $business->getKey(),
        ]);

        $this->actingAs($cashier)
            ->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('Open Point of Sale')
            ->assertSee(route('cashier.pos'));
    }
}
