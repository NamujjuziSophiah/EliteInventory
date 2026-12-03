<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private $tables = [
        'users',
        'products',
        'categories',
        'customers',
        'customer_credits',
        'suppliers',
        'supplier_credits',
        'restock_logs',
        'attachments',
        'sales',
        'sale_items',
        'sale_payments',
        'purchases',
        'purchase_items',
        'settings',
        'activity_logs',
        'audit_logs',
        'user_logs',
    ];

    public function up()
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->timestamps();
        });

        $now = now();
        $businessId = DB::table('businesses')->insertGetId([
            'name' => 'Existing Business',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique('users_role_deleted_at_unique');
            });
        }

        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'business_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('business_id')->nullable()->index();
                });
            }

            DB::table($tableName)->whereNull('business_id')->update([
                'business_id' => $businessId,
            ]);
        }
    }

    public function down()
    {
        foreach (array_reverse($this->tables) as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'business_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('business_id');
                });
            }
        }

        Schema::dropIfExists('businesses');
    }
};
