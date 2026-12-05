<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\Business;
use App\Services\BusinessStarterCategories;
use App\Services\BusinessStarterProducts;

class RegisterController extends Controller
{
    public function show()
    {
        return response()->view('auth.register')->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'business_name' => 'required|string|max:255',
            'business_phone' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        DB::transaction(function () use ($data) {
            $business = Business::create([
                'name' => $data['business_name'],
                'phone' => $data['business_phone'] ?? null,
            ]);
            User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'admin',
                'business_id' => $business->id,
            ]);

            app(BusinessStarterCategories::class)->seedForBusiness((int) $business->id);
            app(BusinessStarterProducts::class)->seedForBusiness((int) $business->id);
        });

        $request->session()->forget('_old_input');

        // Do NOT auto-login the user after registration. Instead send them to login.
        return redirect()->route('login')->with('status', 'Registration successful. Please log in to continue.');
    }
}
