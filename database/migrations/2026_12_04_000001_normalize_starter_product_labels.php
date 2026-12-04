<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private $products = [
        'DEMO-WATER-500' => [
            'sku' => 'WATER-500',
            'name' => 'Bottled Water 500ml',
            'description' => 'Bottled water',
            'old_name' => 'Demo Bottled Water 500ml',
        ],
        'DEMO-DRINK-500' => [
            'sku' => 'DRINK-500',
            'name' => 'Orange Drink 500ml',
            'description' => 'Orange drink',
            'old_name' => 'Demo Orange Drink 500ml',
        ],
        'DEMO-RICE-1KG' => [
            'sku' => 'RICE-1KG',
            'name' => 'Rice 1kg',
            'description' => 'Rice',
            'old_name' => 'Demo Rice 1kg',
        ],
        'DEMO-BREAD-LOAF' => [
            'sku' => 'BREAD-LOAF',
            'name' => 'Bread Loaf',
            'description' => 'Bread',
            'old_name' => 'Demo Bread Loaf',
        ],
        'DEMO-SOAP-BAR' => [
            'sku' => 'SOAP-BAR',
            'name' => 'Soap Bar',
            'description' => 'Soap',
            'old_name' => 'Demo Soap Bar',
        ],
    ];

    public function up()
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'business_id')) {
            return;
        }

        DB::transaction(function () {
            foreach ($this->products as $legacySku => $product) {
                $rows = DB::table('products')->where('sku', $legacySku)->get(['id', 'business_id']);

                foreach ($rows as $row) {
                    if (! $row->business_id) {
                        throw new \RuntimeException("Starter product {$legacySku} has no business workspace.");
                    }

                    $sku = $product['sku'] . '-B' . $row->business_id;
                    $conflict = DB::table('products')
                        ->where('sku', $sku)
                        ->where('id', '!=', $row->id)
                        ->exists();

                    if ($conflict) {
                        throw new \RuntimeException("Starter product SKU {$sku} is already in use.");
                    }

                    DB::table('products')->where('id', $row->id)->update([
                        'name' => $product['name'],
                        'sku' => $sku,
                        'description' => $product['description'],
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down()
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'business_id')) {
            return;
        }

        DB::transaction(function () {
            foreach ($this->products as $legacySku => $product) {
                $rows = DB::table('products')
                    ->where('sku', 'like', $product['sku'] . '-B%')
                    ->where('name', $product['name'])
                    ->get(['id', 'business_id']);

                foreach ($rows as $row) {
                    if (! $row->business_id) {
                        throw new \RuntimeException("Starter product {$product['sku']} has no business workspace.");
                    }

                    DB::table('products')->where('id', $row->id)->update([
                        'name' => $product['old_name'],
                        'sku' => $legacySku . '-B' . $row->business_id,
                        'description' => 'POS demo product',
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }
};
