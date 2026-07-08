@extends('layouts.app')

@section('title', 'Add Category')
@section('page-title', 'Add Category')

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Add Category</h1>
            <p class="text-secondary mb-0">Create a new product category for the inventory.</p>
        </div>

        <form method="POST" action="{{ route('categories.store') }}">
            @include('categories._form', ['submitLabel' => 'Save Category'])
        </form>
    </div>
@endsection
