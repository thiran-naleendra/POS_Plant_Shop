@extends('layouts.app')

@section('title', 'Add User')
@section('page-title', 'Add User')

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Add User</h1>
            <p class="text-secondary mb-0">Create a staff account and assign a role.</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">Please check the highlighted user fields.</div>
        @endif

        <form method="POST" action="{{ route('users.store') }}">
            @include('users._form', ['submitLabel' => 'Save User'])
        </form>
    </div>
@endsection
