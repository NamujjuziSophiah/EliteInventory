<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class DemoPosDataSeeder extends Seeder
{
    public function run()
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('POS demo data can only be seeded in local or testing environments.');
        }

        $businessName = trim((string) getenv('DEMO_POS_BUSINESS_NAME'));
        if ($businessName === '') {
            throw new RuntimeException('Set DEMO_POS_BUSINESS_NAME to an existing business workspace.');
        }

        if (! Schema::hasTable('businesses')) {
            throw new RuntimeException('The businesses table is missing. Run migrations first.');
        }

        foreach (['products', 'customers'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'business_id')) {
                throw new RuntimeException("The {$table} business workspace schema is missing. Run migrations first.");
            }
        }

        $business = DB::table('businesses')->where('name', $businessName)->first();
        if (! $business) {
            throw new RuntimeException("Business workspace '{$businessName}' was not found.");
        }

        $businessId = $business->id;
        $now = now();

        DB::transaction(function () use ($businessId, $now) {
            $products = [
                [
                    'name' => 'Demo Bottled Water 500ml',
                    'sku' => 'DEMO-WATER-500',
                    'barcode' => '2900000000013',
                    'description' => 'POS demo product',
                    'cost_price' => 700,
                    'selling_price' => 1000,
                    'stock' => 25,
                    'quantity' => 25,
                    'unit' => 'bottle',
                    'is_active' => true,
                ],
                [
                    'name' => 'Demo Orange Drink 500ml',
                    'sku' => 'DEMO-DRINK-500',
                    'barcode' => '2900000000020',
                    'description' => 'POS demo product',
                    'cost_price' => 1200,
                    'selling_price' => 1800,
                    'stock' => 16,
                    'quantity' => 16,
                    'unit' => 'bottle',
                    'is_active' => true,
                ],
                [
                    'name' => 'Demo Rice 1kg',
                    'sku' => 'DEMO-RICE-1KG',
                    'barcode' => '2900000000037',
                    'description' => 'POS demo product',
                    'cost_price' => 2800,
                    'selling_price' => 3500,
                    'stock' => 10,
                    'quantity' => 10,
                    'unit' => 'pack',
                    'is_active' => true,
                ],
                [
                    'name' => 'Demo Bread Loaf',
                    'sku' => 'DEMO-BREAD-LOAF',
                    'barcode' => '2900000000044',
                    'description' => 'POS demo product',
                    'cost_price' => 1800,
                    'selling_price' => 2500,
                    'stock' => 12,
                    'quantity' => 12,
                    'unit' => 'loaf',
                    'is_active' => true,
                ],
                [
                    'name' => 'Demo Soap Bar',
                    'sku' => 'DEMO-SOAP-BAR',
                    'barcode' => '2900000000051',
                    'description' => 'POS demo product',
                    'cost_price' => 900,
                    'selling_price' => 1300,
                    'stock' => 20,
                    'quantity' => 20,
                    'unit' => 'bar',
                    'is_active' => true,
                ],
            ];

            foreach ($products as $product) {
                $values = array_intersect_key(
                    array_merge($product, [
                        'business_id' => $businessId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]),
                    array_flip(Schema::getColumnListing('products'))
                );

                DB::table('products')->updateOrInsert(
                    ['business_id' => $businessId, 'sku' => $product['sku']],
                    $values
                );
            }

            $customers = [
                [
                    'name' => 'Amina Demo Customer',
                    'phone' => '+256700000101',
                    'email' => 'amina.demo@example.test',
                ],
                [
                    'name' => 'Robert Demo Customer',
                    'phone' => '+256700000102',
                    'email' => 'robert.demo@example.test',
                ],
                [
                    'name' => 'Grace Demo Customer',
                    'phone' => '+256700000103',
                    'email' => 'grace.demo@example.test',
                ],
            ];

            foreach ($customers as $customer) {
                $values = array_intersect_key(
                    array_merge($customer, [
                        'address' => 'POS demo address',
                        'credit_limit' => 100000,
                        'balance' => 0,
                        'notes' => 'Demo record for POS testing',
                        'business_id' => $businessId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]),
                    array_flip(Schema::getColumnListing('customers'))
                );

                DB::table('customers')->updateOrInsert(
                    ['business_id' => $businessId, 'phone' => $customer['phone']],
                    $values
                );
            }
        });
    }
}
