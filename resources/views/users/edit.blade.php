@extends('layouts.app')

@section('title', 'Edit User')
@section('page-title', 'Edit User')

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Edit User</h1>
            <p class="text-secondary mb-0">Update user details, role, status, or password.</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">Please check the highlighted user fields.</div>
        @endif

        <form method="POST" action="{{ route('users.update', $user) }}">
            @method('PUT')
            @include('users._form', ['submitLabel' => 'Update User'])
        </form>
    </div>
@endsection
