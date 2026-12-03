@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="mb-0">Create User</h1>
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

    <form method="POST" action="{{ route('admin.users.store') }}" autocomplete="off">
        @csrf

        <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="role" class="form-control" required>
                <option value="">Choose staff role</option>
                <option value="manager" {{ old('role') === 'manager' ? 'selected' : '' }}>Manager</option>
                <option value="cashier" {{ old('role') === 'cashier' ? 'selected' : '' }}>Cashier</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="input-group">
                <input id="create-user-password" type="password" name="password" class="form-control" autocomplete="new-password" required>
                <button type="button" class="btn btn-outline-secondary" data-toggle-password="create-user-password" aria-label="Show password" aria-pressed="false">Show</button>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Confirm Password</label>
            <div class="input-group">
                <input id="create-user-password-confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                <button type="button" class="btn btn-outline-secondary" data-toggle-password="create-user-password-confirmation" aria-label="Show password confirmation" aria-pressed="false">Show</button>
            </div>
        </div>

        <button class="btn btn-primary">Create</button>
    </form>
</div>
@endsection
