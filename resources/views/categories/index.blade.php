@extends('layouts.app')

@section('title', 'Categories')
@section('page-title', 'Categories')

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Categories</h1>
                <p class="text-secondary mb-0">Manage product groups used across inventory and POS.</p>
            </div>
            <a href="{{ route('categories.create') }}" class="btn btn-success align-self-start">Add Category</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form method="GET" action="{{ route('categories.index') }}" class="row g-2 mb-4">
            <div class="col-12 col-md-6">
                <label for="search" class="visually-hidden">Search category</label>
                <input id="search" type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name, code, or description">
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
                <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="fw-semibold">{{ $category->name }}</td>
                            <td><span class="badge text-bg-light border">{{ $category->code }}</span></td>
                            <td class="text-secondary table-description">{{ $category->description ?: 'No description' }}</td>
                            <td>
                                <span class="badge {{ $category->status ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $category->status ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex justify-content-end gap-2 action-buttons">
                                    <a href="{{ route('categories.edit', $category) }}" class="btn btn-outline-success btn-sm">Edit</a>

                                    <form method="POST" action="{{ route('categories.toggle-status', $category) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                                            {{ $category->status ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state my-2">
                                    <h2 class="h5 fw-semibold">No categories found</h2>
                                    <p class="text-secondary mb-0">Add a category or adjust your search filters.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $categories->links() }}
        </div>
    </div>
@endsection
