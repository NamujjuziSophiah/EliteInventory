<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BusinessData
{
    public static function table(string $table)
    {
        $query = DB::table($table);
        $baseTable = preg_split('/\s+as\s+/i', $table)[0];
        $alias = preg_split('/\s+as\s+/i', $table)[1] ?? $baseTable;

        if (Schema::hasColumn($baseTable, 'business_id')) {
            if (Auth::check()) {
                $query->where($alias . '.business_id', Auth::user()->business_id);
            } else {
                $query->whereNull($alias . '.business_id');
            }
        }

        return $query;
    }

    public static function attributes(array $attributes): array
    {
        if (Auth::check()) {
            $attributes['business_id'] = Auth::user()->business_id;
        }

        return $attributes;
    }
}
