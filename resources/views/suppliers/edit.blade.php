@extends('layouts.app')

@section('title', 'Edit Supplier')
@section('page-title', 'Edit Supplier')

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Edit Supplier</h1>
            <p class="text-secondary mb-0">Update supplier contact details and availability status.</p>
        </div>

        <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
            @method('PUT')
            @include('suppliers._form', ['submitLabel' => 'Update Supplier'])
        </form>
    </div>
@endsection
