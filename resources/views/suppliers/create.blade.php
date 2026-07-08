@extends('layouts.app')

@section('title', 'Add Supplier')
@section('page-title', 'Add Supplier')

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Add Supplier</h1>
            <p class="text-secondary mb-0">Create a supplier profile for purchase and stock workflows.</p>
        </div>

        <form method="POST" action="{{ route('suppliers.store') }}">
            @include('suppliers._form', ['submitLabel' => 'Save Supplier'])
        </form>
    </div>
@endsection
