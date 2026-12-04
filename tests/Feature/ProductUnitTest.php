<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_product_with_bottle_unit()
    {
        $business = Business::create(['name' => 'Test Business']);
        $admin = User::factory()->create([
            'role' => 'admin',
            'business_id' => $business->id,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Bottled Water',
            'sku' => 'WATER-BOTTLE-01',
            'unit' => 'bottle',
            'cost_price' => 1,
            'selling_price' => 2,
            'stock' => 5,
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'Bottled Water',
            'unit' => 'bottle',
            'business_id' => $business->id,
        ]);
    }

    public function test_admin_can_update_product_unit_to_bottle()
    {
        $business = Business::create(['name' => 'Test Business']);
        $admin = User::factory()->create([
            'role' => 'admin',
            'business_id' => $business->id,
        ]);

        $this->actingAs($admin);
        $product = Product::create([
            'name' => 'Orange Juice',
            'sku' => 'JUICE-01',
            'unit' => 'litres',
            'cost_price' => 1,
            'selling_price' => 2,
            'stock' => 5,
        ]);

        $response = $this->put(route('admin.products.update', $product), [
            'name' => 'Orange Juice',
            'sku' => 'JUICE-01',
            'unit' => 'bottle',
            'cost_price' => 1,
            'selling_price' => 2,
            'stock' => 5,
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'unit' => 'bottle',
        ]);
    }
}
