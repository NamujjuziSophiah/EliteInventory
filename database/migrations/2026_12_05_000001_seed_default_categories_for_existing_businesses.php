<?php

use App\Services\BusinessStarterCategories;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('businesses')
            || ! Schema::hasTable('categories')
            || ! Schema::hasColumn('categories', 'business_id')) {
            return;
        }

        $seeder = app(BusinessStarterCategories::class);

        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            $seeder->seedForBusiness((int) $businessId);
        }
    }

    public function down()
    {
        // Keep category data when rolling back this data migration.
    }
};
