<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'business_id' => $businessA->id,
        ]);
        /** @var User $userB */
        $userB = User::factory()->create([
            'role' => 'admin',
            'business_id' => $businessB->id,
        ]);

        $this->actingAs($userA);
        Product::create(['name' => 'Shared Search Item', 'stock' => 5]);

        $this->actingAs($userB);
        $productB = Product::create(['name' => 'Shared Search Item', 'stock' => 7]);

        $response = $this->postJson('/cashier/search', ['q' => 'Shared Search Item']);

        $response->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.id', $productB->id);
    }

    public function test_checkout_rejects_a_product_owned_by_another_business()
    {
        $businessA = Business::create(['name' => 'Business A']);
        $businessB = Business::create(['name' => 'Business B']);
        /** @var User $userA */
        $userA = User::factory()->create([
            'role' => 'admin',
            'business_id' => $businessA->id,
        ]);
        /** @var User $userB */
        $userB = User::factory()->create([
            'role' => 'admin',
            'business_id' => $businessB->id,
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
                    'product_id' => $foreignProduct->id,
                    'qty' => 1,
                    'price' => 10,
                ]],
                'payment' => 'cash',
            ])
            ->assertStatus(422)
            ->assertJson(['error' => 'A product is unavailable in this business']);

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseHas('products', [
            'id' => $foreignProduct->id,
            'stock' => 5,
        ]);
    }

    public function test_registration_creates_a_business_owner_and_requires_matching_password_confirmation()
    {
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
            'name' => 'Business Owner',
            'email' => 'owner@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('login'));
        $this->assertFalse(session()->has('_old_input'));

        $business = Business::where('name', 'New Business')->firstOrFail();
        $this->assertDatabaseCount('businesses', 2);
        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.test',
            'role' => 'admin',
            'business_id' => $business->id,
        ]);
    }

    public function test_admin_can_create_staff_but_cannot_create_another_admin()
    {
        $business = Business::create(['name' => 'Business']);
        /** @var User $admin */
        $admin = User::factory()->create([
            'role' => 'admin',
            'business_id' => $business->id,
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
        ])->assertRedirect(route('admin.users.index'));
        $this->assertFalse(session()->has('_old_input'));

        $this->assertDatabaseHas('users', [
            'email' => 'cashier@example.test',
            'role' => 'cashier',
            'business_id' => $business->id,
        ]);
    }

    public function test_admin_cannot_promote_staff_user_to_admin()
    {
        $business = Business::create(['name' => 'Business']);
        /** @var User $admin */
        $admin = User::factory()->create([
            'role' => 'admin',
            'business_id' => $business->id,
        ]);
        /** @var User $cashier */
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'business_id' => $business->id,
        ]);

        $this->actingAs($admin)
            ->from('/admin/users/' . $cashier->id . '/edit')
            ->put('/admin/users/' . $cashier->id, [
                'name' => $cashier->name,
                'email' => $cashier->email,
                'role' => 'admin',
            ])
            ->assertRedirect('/admin/users/' . $cashier->id . '/edit')
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', [
            'id' => $cashier->id,
            'role' => 'cashier',
        ]);
    }

    public function test_cashier_dashboard_has_a_visible_point_of_sale_link()
    {
        $business = Business::create(['name' => 'Business']);
        /** @var User $cashier */
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'business_id' => $business->id,
        ]);

        $this->actingAs($cashier)
            ->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('Open Point of Sale')
            ->assertSee(route('cashier.pos'));
    }
}
