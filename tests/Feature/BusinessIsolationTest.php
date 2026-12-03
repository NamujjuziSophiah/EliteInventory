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

        $userA = User::factory()->create([
            'role' => 'admin',
            'business_id' => $businessA->id,
        ]);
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
        $userA = User::factory()->create([
            'role' => 'admin',
            'business_id' => $businessA->id,
        ]);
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

        $business = Business::where('name', 'New Business')->firstOrFail();
        $this->assertDatabaseCount('businesses', 2);
        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.test',
            'role' => 'admin',
            'business_id' => $business->id,
        ]);
    }
}
