
@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Admin Dashboard</h3>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-primary">
            Full reports
        </a>
    </div>

    {{-- Stat cards --}}
    <div class="row g-3 mb-4">
        @php
            $cards = [
                ['Total tickets', $summary['total'], 'primary', null],
                ['Open', $summary['by_status']['open'], 'primary', null],
                ['Unassigned', $summary['unassigned'], 'danger', null],
                ['In progress', $summary['by_status']['in_progress'] + $summary['by_status']['assigned'], 'warning', null],
                ['Awaiting review', $summary['by_status']['resolved'], 'success', null],
                ['SLA overdue', $sla['overdue'], 'danger', route('tickets.index', ['sla' => 'overdue'])],
                ['Avg resolve time', $summary['avg_hours'] !== null ? $summary['avg_hours'] . ' h' : '-', 'secondary', null],
            ];
        @endphp

        @foreach ($cards as [$label, $value, $color, $url])
            <div class="col-6 col-md-2">

                @if ($url)
                    <a href="{{ $url }}" class="text-decoration-none">
                @endif

                <div class="card text-center h-100 border-{{ $color }}">
                    <div class="card-body">
                        <div class="fs-3 fw-semibold text-{{ $color }}">
                            {{ $value }}
                        </div>
                        <div class="text-muted small">
                            {{ $label }}
                        </div>
                    </div>
                </div>

                @if ($url)
                    </a>
                @endif

            </div>
        @endforeach
    </div>

    @include('partials.charts', ['charts' => $charts])

    {{-- Resolved tickets waiting for admin review --}}
    <div class="card mb-4">
        <div class="card-header">
            Resolved tickets waiting for your review ({{ $toReview->count() }})
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Title</th>
                        <th>Requester</th>
                        <th>Technician</th>
                        <th>Resolved</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($toReview as $t)
                        <tr>
                            <td>
                                <a href="{{ route('tickets.show', $t) }}">
                                    {{ $t->ticket_number }}
                                </a>
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($t->title, 40) }}</td>
                            <td>{{ $t->requester_name }}</td>
                            <td>{{ $t->assignee->name ?? '-' }}</td>
                            <td>{{ $t->resolved_at?->format('d M Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('tickets.show', $t) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Review
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Nothing to review.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Unassigned tickets --}}
    <div class="card">
        <div class="card-header">
            Open tickets nobody has taken ({{ $unassigned->count() }})
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Title</th>
                        <th>Branch</th>
                        <th>Priority</th>
                        <th>Created</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($unassigned as $t)
                        <tr>
                            <td>
                                <a href="{{ route('tickets.show', $t) }}">
                                    {{ $t->ticket_number }}
                                </a>
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($t->title, 40) }}</td>
                            <td>{{ $t->branch->name ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $t->priority->color() }}">
                                    {{ $t->priority->label() }}
                                </span>
                            </td>
                            <td>{{ $t->created_at->format('d M Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('tickets.show', $t) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Assign
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                All open tickets have an owner.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
