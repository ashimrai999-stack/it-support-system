@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Reports</h3>
        <a href="{{ route('admin.reports.export', request()->only('from', 'to', 'status')) }}" class="btn btn-outline-success">
            Download CSV
        </a>
    </div>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-0">From (ticket created)</label>
                <input type="date" name="from" value="{{ request('from') }}"
                       class="form-control @error('from') is-invalid @enderror">
                @error('from') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">To</label>
                <input type="date" name="to" value="{{ request('to') }}"
                       class="form-control @error('to') is-invalid @enderror">
                @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-0">Status</label>
                <select name="status" class="form-select @error('status') is-invalid @enderror">
                    <option value="">All status</option>
                    @foreach (\App\Enums\TicketStatus::cases() as $case)
                        <option value="{{ $case->value }}" @selected(request('status') === $case->value)>
                            {{ $case->label() }}
                        </option>
                    @endforeach
                </select>
                @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-primary">Apply</button>
            </div>
            <div class="col-md-2 d-grid">
                <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    {{-- Summary cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold">{{ $summary['total'] }}</div>
                <div class="text-muted">Tickets</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold">{{ $summary['unassigned'] }}</div>
                <div class="text-muted">Unassigned</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold">{{ $summary['by_status']['resolved'] + $summary['by_status']['closed'] }}</div>
                <div class="text-muted">Resolved or closed</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold">{{ $summary['avg_hours'] !== null ? $summary['avg_hours'] . ' h' : '-' }}</div>
                <div class="text-muted">Avg time to resolve</div>
            </div></div>
        </div>
    </div>
    {{-- SLA --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold">{{ $sla['compliance'] !== null ? $sla['compliance'] . '%' : '-' }}</div>
                <div class="text-muted">SLA compliance</div>
                <div class="small text-muted">{{ $sla['met'] }} of {{ $sla['finished'] }} finished tickets on time</div>
            </div></div>
        </div>
        <div class="col-6 col-md-4">
            <a href="{{ route('tickets.index', array_filter(['sla' => 'overdue', 'status' => request('status')])) }}" class="stat-link">
                <div class="card text-center h-100"><div class="card-body">
                    <div class="fs-2 fw-semibold text-danger">{{ $sla['overdue'] }}</div>
                    <div class="text-muted">Overdue now</div>
                </div></div>
            </a>
        </div>
        <div class="col-6 col-md-4">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold">{{ $sla['escalated'] }}</div>
                <div class="text-muted">Escalated</div>
            </div></div>
        </div>
    </div>
    @include('partials.charts', ['charts' => $charts])

    {{-- Technician workload --}}
    <div class="card mb-4">
        <div class="card-header">Technician workload</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Technician</th>
                        <th class="text-end">Assigned</th>
                        <th class="text-end">Active now</th>
                        <th class="text-end">Resolved</th>
                        <th class="text-end">Avg hours to resolve</th>
                        <th class="text-end">Time logged</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($workload as $w)
                        <tr>
                            <td>{{ $w['name'] }}</td>
                            <td class="text-end">{{ $w['assigned_total'] }}</td>
                            <td class="text-end">{{ $w['active_now'] }}</td>
                            <td class="text-end">{{ $w['resolved_total'] }}</td>
                            <td class="text-end">{{ $w['avg_hours'] ?? '-' }}</td>
                            <td class="text-end">{{ intdiv($w['logged_minutes'], 60) }} h {{ $w['logged_minutes'] % 60 }} m</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No active technicians.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-muted small">
        The date filter applies to the day each ticket was created. The status filter applies to each ticket's current status.
        The monthly chart always shows the last 6 months.
    </p>
</div>
@endsection