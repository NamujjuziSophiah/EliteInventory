<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $defaults = [
            'Beverages',
            'Groceries',
            'Electronics',
            'Household',
            'Stationery',
            'Fresh Produce',
            'Meat & Seafood',
            'Personal Care',
            'Cleaning Supplies',
            'Snacks & Confectionery',
        ];

        $businessIds = Schema::hasTable('businesses') && Schema::hasColumn('categories', 'business_id')
            ? DB::table('businesses')->pluck('id')
            : collect([null]);

        foreach ($businessIds as $businessId) {
            foreach ($defaults as $name) {
                $key = ['name' => $name];
                $values = ['name' => $name, 'created_at' => now(), 'updated_at' => now()];

                if ($businessId !== null) {
                    $key['business_id'] = $businessId;
                    $values['business_id'] = $businessId;
                }

                DB::table('categories')->updateOrInsert($key, $values);
            }
        }
    }
}
