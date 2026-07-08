@extends('layouts.auth')

@section('title', 'Login')
@section('subtitle', 'Sign in to manage your shop inventory')

@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="vstack gap-3">
        @csrf

        <div>
            <label for="email" class="form-label">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div>
            <label for="password" class="form-label">Password</label>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check">
            <input id="remember" type="checkbox" name="remember" class="form-check-input">
            <label class="form-check-label" for="remember">Remember me</label>
        </div>

        <button type="submit" class="btn btn-success w-100">Login</button>

        <p class="text-center text-secondary mb-0">
            Need an account?
            <a href="{{ route('register') }}" class="link-success fw-semibold">Create one</a>
        </p>
    </form>
@endsection
