<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('businesses') && ! Schema::hasColumn('businesses', 'phone')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->string('phone', 50)->nullable()->after('name');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('businesses') && Schema::hasColumn('businesses', 'phone')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->dropColumn('phone');
            });
        }
    }
};
