<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BusinessStarterCategories
{
    private $defaults = [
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

    public function seedForBusiness(?int $businessId): void
    {
        if (! Schema::hasTable('categories')) {
            throw new RuntimeException('Categories are not configured.');
        }

        $columns = array_flip(Schema::getColumnListing('categories'));
        $now = now();

        foreach ($this->defaults as $name) {
            $key = ['name' => $name];
            $values = ['name' => $name, 'created_at' => $now, 'updated_at' => $now];

            if ($businessId !== null && isset($columns['business_id'])) {
                $key['business_id'] = $businessId;
                $values['business_id'] = $businessId;
            }

            DB::table('categories')->updateOrInsert(
                $key,
                array_intersect_key($values, $columns)
            );
        }
    }
}
