<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class UserManagementController extends Controller
{
    public function index()
    {
        $users = $this->businessUsers()->withTrashed()->orderBy('created_at', 'desc')->paginate(20);
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return response()->view('admin.users.create')->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role' => 'required|string|in:manager,cashier',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'business_id' => Auth::user()->business_id,
        ]);

        $request->session()->forget('_old_input');

        return redirect()->route('admin.users.index')->with('status', 'User created.');
    }

    public function edit(int $id)
    {
        $user = $this->businessUsers()->withTrashed()->findOrFail($id);
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, int $id)
    {
        $user = $this->businessUsers()->withTrashed()->findOrFail($id);

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6|confirmed',
        ];

        if ($user->role !== 'admin') {
            $rules['role'] = 'required|string|in:manager,cashier';
        }

        $data = $request->validate($rules);

        $user->name = $data['name'];
        $user->email = $data['email'];
        if ($user->role !== 'admin') {
            $user->role = $data['role'];
        }
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return redirect()->route('admin.users.index')->with('status', 'User updated.');
    }

    public function restore(int $id)
    {
        $user = $this->businessUsers()->withTrashed()->findOrFail($id);
        if (! $user->trashed()) {
            return redirect()->route('admin.users.index')->with('status', 'User is not deleted.');
        }

        $user->restore();
        return redirect()->route('admin.users.index')->with('status', 'User restored.');
    }

    public function restoreBulk(Request $request)
    {
        $ids = $request->input('restore_ids', []);
        if (empty($ids)) {
            return redirect()->route('admin.users.index')->with('status', 'No users selected for restore.');
        }

        $restored = 0;
        foreach ($ids as $id) {
            $user = $this->businessUsers()->withTrashed()->find($id);
            if (! $user || ! $user->trashed()) {
                continue;
            }

            $user->restore();
            $restored++;
        }

        return redirect()->route('admin.users.index')->with('status', "$restored user(s) restored.");
    }

    public function destroy(int $id)
    {
        $user = $this->businessUsers()->findOrFail($id);
        // soft delete so DB unique constraints remain meaningful
        $user->delete();
        return redirect()->route('admin.users.index')->with('status', 'User deleted (soft-delete).');
    }

    // Additional actions (create/edit) can be added later

    private function businessUsers()
    {
        return User::where('business_id', Auth::user()->business_id);
    }
}

