@extends('layouts.app')

@section('title', 'Users')
@section('page-title', 'Users')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Users</h1>
                <p class="text-secondary mb-0">Manage staff accounts, roles, and active access.</p>
            </div>
            <a href="{{ route('users.create') }}" class="btn btn-success align-self-start">Add User</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form method="GET" action="{{ route('users.index') }}" class="row g-2 mb-4">
            <div class="col-12 col-lg-4">
                <label for="search" class="visually-hidden">Search user</label>
                <input id="search" type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name, email, or role">
            </div>
            <div class="col-12 col-lg-3">
                <label for="role" class="visually-hidden">Role</label>
                <select id="role" name="role" class="form-select">
                    <option value="">All Roles</option>
                    @foreach (\App\Models\User::ROLES as $roleOption)
                        <option value="{{ $roleOption }}" @selected($role === $roleOption)>{{ $roleOption }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-2">
                <label for="status" class="visually-hidden">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill">Search</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="fw-semibold">{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td><span class="badge text-bg-light border">{{ $user->role }}</span></td>
                            <td>
                                <span class="badge {{ $user->status ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $user->status ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex justify-content-end gap-2 action-buttons">
                                    <a href="{{ route('users.edit', $user) }}" class="btn btn-outline-success btn-sm">Edit</a>

                                    <form method="POST" action="{{ route('users.toggle-status', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline-secondary btn-sm" @disabled($user->is(auth()->user()))>
                                            {{ $user->status ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Delete this user?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" @disabled($user->is(auth()->user()))>Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state my-2">
                                    <h2 class="h5 fw-semibold">No users found</h2>
                                    <p class="text-secondary mb-0">Add a user or adjust your search filters.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $users->links() }}
        </div>
    </div>
@endsection
