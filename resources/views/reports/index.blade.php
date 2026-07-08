@extends('layouts.app')

@section('title', 'Reports')
@section('page-title', 'Reports')

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Reports</h1>
            <p class="text-secondary mb-0">Review sales, stock, purchases, profit, expenses, and cashier performance.</p>
        </div>

        @foreach ($sections as $sectionTitle => $reports)
            @php
                $visibleReports = collect($reports)->filter(fn ($report) => auth()->user()->hasRole($report['roles']));
            @endphp

            @if ($visibleReports->isNotEmpty())
                <section class="report-section">
                    <h2 class="h5 fw-bold mb-3">{{ $sectionTitle }}</h2>
                    <div class="row g-3">
                        @foreach ($visibleReports as $report)
                            <div class="col-12 col-md-6 col-xl-3">
                                <a href="{{ route($report['route']) }}" class="report-link-card">
                                    <strong>{{ $report['title'] }}</strong>
                                    <span>{{ $report['description'] }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    </div>
@endsection
