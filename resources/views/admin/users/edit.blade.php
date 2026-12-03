@extends('layouts.app')

@php
/** @var \App\Models\User $user */
@endphp

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="mb-0">Edit User</h1>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Back to Users</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
            @foreach($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.users.update', $user->id) }}">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Role</label>
            @if ($user->role === 'admin')
                <input type="text" class="form-control" value="Admin" disabled>
            @else
                <select name="role" class="form-control" required>
                    <option value="manager" {{ old('role', $user->role) === 'manager' ? 'selected' : '' }}>Manager</option>
                    <option value="cashier" {{ old('role', $user->role) === 'cashier' ? 'selected' : '' }}>Cashier</option>
                </select>
            @endif
        </div>

        <div class="mb-3">
            <label class="form-label">Password (leave blank to keep current)</label>
            <div class="input-group">
                <input id="edit-user-password" type="password" name="password" class="form-control">
                <button type="button" class="btn btn-outline-secondary" data-toggle-password="edit-user-password" aria-label="Show password" aria-pressed="false">Show</button>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Confirm Password</label>
            <div class="input-group">
                <input id="edit-user-password-confirmation" type="password" name="password_confirmation" class="form-control">
                <button type="button" class="btn btn-outline-secondary" data-toggle-password="edit-user-password-confirmation" aria-label="Show password confirmation" aria-pressed="false">Show</button>
            </div>
        </div>

        <button class="btn btn-primary">Save</button>
    </form>

    @if($user->trashed())
        <form method="POST" action="{{ route('admin.users.restore', $user->id) }}" class="mt-3">
            @csrf
            <button class="btn btn-success" onclick="return confirm('Restore user?')">Restore User</button>
        </form>
    @endif

</div>
@endsection
