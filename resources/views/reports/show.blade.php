@extends('layouts.app')

@section('title', $title)
@section('page-title', $title)

@section('content')
    <div class="content-panel report-panel">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">{{ $title }}</h1>
                <p class="text-secondary mb-0">{{ $subtitle ?: 'Filtered report results' }}</p>
            </div>
            <div class="d-flex gap-2 align-self-start no-print">
                <button type="button" class="btn btn-success" onclick="window.print()">Print Report</button>
                <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">All Reports</a>
            </div>
        </div>

        @if (! empty($filters))
            <form method="GET" action="{{ route($routeName) }}" class="row g-2 mb-4 no-print">
                @foreach ($filters as $filter)
                    <div class="col-12 col-md">
                        <label for="{{ $filter['name'] }}" class="form-label">{{ $filter['label'] }}</label>
                        @if (($filter['type'] ?? 'text') === 'select')
                            <select id="{{ $filter['name'] }}" name="{{ $filter['name'] }}" class="form-select">
                                <option value="">All</option>
                                @foreach ($filter['options'] as $option)
                                    <option value="{{ $option['value'] }}" @selected((string) $filter['value'] === (string) $option['value'])>{{ $option['label'] }}</option>
                                @endforeach
                            </select>
                        @else
                            <input
                                id="{{ $filter['name'] }}"
                                type="{{ $filter['type'] ?? 'text' }}"
                                name="{{ $filter['name'] }}"
                                value="{{ $filter['value'] }}"
                                class="form-control"
                                @isset($filter['min']) min="{{ $filter['min'] }}" @endisset
                                @isset($filter['max']) max="{{ $filter['max'] }}" @endisset
                            >
                        @endif
                    </div>
                @endforeach
                <div class="col-12 col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">Filter</button>
                </div>
            </form>
        @endif

        <div class="row g-3 mb-4">
            @foreach ($cards as $card)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="metric-card">
                        <span>{{ $card['label'] }}</span>
                        <strong class="metric-text">{{ $card['value'] }}</strong>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="table-responsive">
            <table class="table align-middle report-table">
                <thead>
                    <tr>
                        @foreach ($headers as $header)
                            <th>{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="{{ $rowClass }}">
                            @foreach ($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($headers) }}">
                                <div class="empty-state my-2">
                                    <h2 class="h5 fw-semibold">No report data found</h2>
                                    <p class="text-secondary mb-0">Adjust the date range or add transactions first.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($rows, 'links'))
            <div class="mt-3 no-print">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
@endsection
