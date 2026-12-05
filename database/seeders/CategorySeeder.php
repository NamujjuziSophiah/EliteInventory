<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\BusinessStarterCategories;

class CategorySeeder extends Seeder
{
    public function run()
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        $categorySeeder = app(BusinessStarterCategories::class);
        $hasBusinessWorkspaces = Schema::hasTable('businesses')
            && Schema::hasColumn('categories', 'business_id');

        if ($hasBusinessWorkspaces) {
            foreach (DB::table('businesses')->pluck('id') as $businessId) {
                $categorySeeder->seedForBusiness((int) $businessId);
            }

            return;
        }

        $categorySeeder->seedForBusiness(null);
    }
}
