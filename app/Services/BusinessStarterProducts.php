<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BusinessStarterProducts
{
    public function seedForBusiness(int $businessId): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'business_id')) {
            throw new RuntimeException('Products are not configured for business workspaces.');
        }

        $columns = array_flip(Schema::getColumnListing('products'));
        $now = now();
        $products = [
            [
                'name' => 'Bottled Water 500ml',
                'sku' => 'WATER-500',
                'legacy_sku' => 'DEMO-WATER-500',
                'barcode' => '2900000000013',
                'description' => 'Bottled water',
                'cost_price' => 700,
                'selling_price' => 1000,
                'stock' => 25,
                'quantity' => 25,
                'unit' => 'bottle',
                'is_active' => true,
            ],
            [
                'name' => 'Orange Drink 500ml',
                'sku' => 'DRINK-500',
                'legacy_sku' => 'DEMO-DRINK-500',
                'barcode' => '2900000000020',
                'description' => 'Orange drink',
                'cost_price' => 1200,
                'selling_price' => 1800,
                'stock' => 16,
                'quantity' => 16,
                'unit' => 'bottle',
                'is_active' => true,
            ],
            [
                'name' => 'Rice 1kg',
                'sku' => 'RICE-1KG',
                'legacy_sku' => 'DEMO-RICE-1KG',
                'barcode' => '2900000000037',
                'description' => 'Rice',
                'cost_price' => 2800,
                'selling_price' => 3500,
                'stock' => 10,
                'quantity' => 10,
                'unit' => 'pack',
                'is_active' => true,
            ],
            [
                'name' => 'Bread Loaf',
                'sku' => 'BREAD-LOAF',
                'legacy_sku' => 'DEMO-BREAD-LOAF',
                'barcode' => '2900000000044',
                'description' => 'Bread',
                'cost_price' => 1800,
                'selling_price' => 2500,
                'stock' => 12,
                'quantity' => 12,
                'unit' => 'loaf',
                'is_active' => true,
            ],
            [
                'name' => 'Soap Bar',
                'sku' => 'SOAP-BAR',
                'legacy_sku' => 'DEMO-SOAP-BAR',
                'barcode' => '2900000000051',
                'description' => 'Soap',
                'cost_price' => 900,
                'selling_price' => 1300,
                'stock' => 20,
                'quantity' => 20,
                'unit' => 'bar',
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            $legacySku = $product['legacy_sku'];
            $sku = $product['sku'] . '-B' . $businessId;
            unset($product['legacy_sku']);
            $product['sku'] = $sku;

            $values = array_intersect_key(array_merge($product, [
                'business_id' => $businessId,
                'created_at' => $now,
                'updated_at' => $now,
            ]), $columns);

            $existing = DB::table('products')
                ->where('business_id', $businessId)
                ->whereIn('sku', [$sku, $legacySku])
                ->first();

            if ($existing) {
                unset($values['created_at']);
                DB::table('products')->where('id', $existing->id)->update($values);
                continue;
            }

            if (DB::table('products')->where('sku', $sku)->exists()) {
                throw new RuntimeException("Starter product SKU {$sku} is already in use.");
            }

            DB::table('products')->insert($values);
        }
    }
}
