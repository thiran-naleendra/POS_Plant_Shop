@extends('layouts.app')

@section('title', 'Edit Category')
@section('page-title', 'Edit Category')

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Edit Category</h1>
            <p class="text-secondary mb-0">Update category details and availability status.</p>
        </div>

        <form method="POST" action="{{ route('categories.update', $category) }}">
            @method('PUT')
            @include('categories._form', ['submitLabel' => 'Update Category'])
        </form>
    </div>
@endsection
