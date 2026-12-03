<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\BusinessData;

class RolesController extends Controller
{
    // Return array of taken roles
    public function taken()
    {
        $roles = BusinessData::table('users')->select('role')->whereNotNull('role')->whereNull('deleted_at')->pluck('role')->unique()->values();
        return response()->json(['taken' => $roles]);
    }
}
