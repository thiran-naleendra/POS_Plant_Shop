@extends('layouts.app')

@section('title', $title)
@section('page-title', $title)

@section('content')
    <div class="content-panel">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-2">{{ $title }}</h1>
                <p class="text-secondary mb-0">{{ $description }}</p>
            </div>
            <button type="button" class="btn btn-success align-self-start">Add New</button>
        </div>

        <hr class="my-4">

        <div class="empty-state">
            <h2 class="h5 fw-semibold">Page ready for module development</h2>
            <p class="text-secondary mb-0">This placeholder keeps the route, sidebar link, and responsive layout ready for the next build step.</p>
        </div>
    </div>
@endsection
