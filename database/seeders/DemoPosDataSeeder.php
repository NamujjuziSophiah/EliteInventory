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
            app(\App\Services\BusinessStarterProducts::class)->seedForBusiness((int) $businessId);

            $customers = [
                [
                    'name' => 'Amina Customer',
                    'phone' => '+256700000101',
                    'email' => 'amina@example.test',
                ],
                [
                    'name' => 'Robert Customer',
                    'phone' => '+256700000102',
                    'email' => 'robert@example.test',
                ],
                [
                    'name' => 'Grace Customer',
                    'phone' => '+256700000103',
                    'email' => 'grace@example.test',
                ],
            ];

            foreach ($customers as $customer) {
                $values = array_intersect_key(
                    array_merge($customer, [
                        'address' => 'POS sample address',
                        'credit_limit' => 100000,
                        'balance' => 0,
                        'notes' => 'Sample customer for POS testing',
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
