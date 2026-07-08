@extends('layouts.app')

@section('title', 'Suppliers')
@section('page-title', 'Suppliers')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Suppliers</h1>
                <p class="text-secondary mb-0">Manage supplier contacts used for purchases and stock receiving.</p>
            </div>
            <a href="{{ route('suppliers.create') }}" class="btn btn-success align-self-start">Add Supplier</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form method="GET" action="{{ route('suppliers.index') }}" class="row g-2 mb-4">
            <div class="col-12 col-md-6">
                <label for="search" class="visually-hidden">Search supplier</label>
                <input id="search" type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name, phone, email, or address">
            </div>
            <div class="col-12 col-md-3">
                <label for="status" class="visually-hidden">Filter status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill">Search</button>
                <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Contact No</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="fw-semibold">{{ $supplier->supplier_name }}</td>
                            <td>{{ $supplier->contact_no ?: 'No contact' }}</td>
                            <td>{{ $supplier->email ?: 'No email' }}</td>
                            <td class="text-secondary table-description">{{ $supplier->address ?: 'No address' }}</td>
                            <td>
                                <span class="badge {{ $supplier->status ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $supplier->status ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex justify-content-end gap-2 action-buttons">
                                    <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-outline-success btn-sm">Edit</a>

                                    <form method="POST" action="{{ route('suppliers.toggle-status', $supplier) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                                            {{ $supplier->status ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" onsubmit="return confirm('Delete this supplier?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state my-2">
                                    <h2 class="h5 fw-semibold">No suppliers found</h2>
                                    <p class="text-secondary mb-0">Add a supplier or adjust your search filters.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $suppliers->links() }}
        </div>
    </div>
@endsection
