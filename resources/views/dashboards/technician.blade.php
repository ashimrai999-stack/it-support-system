@extends('layouts.app')

@section('content')
<div class="container">
    <h3 class="mb-4">Technician Workspace</h3>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold text-warning">{{ $stats['active'] }}</div>
                <div class="text-muted">Active tickets</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold text-success">{{ $stats['resolved'] }}</div>
                <div class="text-muted">Tickets resolved (all time)</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold">{{ intdiv($stats['minutes_month'], 60) }} h {{ $stats['minutes_month'] % 60 }} m</div>
                <div class="text-muted">Time logged this month</div>
            </div></div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">My assigned tickets ({{ $assigned->count() }})</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Title</th>
                        <th>Requester</th>
                        <th>Priority</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assigned as $t)
                        <tr>
                            <td><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_number }}</a></td>
                            <td>{{ \Illuminate\Support\Str::limit($t->title, 40) }}</td>
                                <td>{{ $t->requester_name }}</td>  
                            <td><span class="badge bg-{{ $t->priority->color() }}">{{ $t->priority->label() }}</span></td>
                            <td><span class="badge bg-{{ $t->status->color() }}">{{ $t->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Nothing assigned to you yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Available tickets to claim ({{ $available->count() }})</div>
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
                    @forelse ($available as $t)
                        <tr>
                            <td><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_number }}</a></td>
                            <td>{{ \Illuminate\Support\Str::limit($t->title, 40) }}</td>
                            <td>{{ $t->branch->name ?? '-' }}</td>
                            <td><span class="badge bg-{{ $t->priority->color() }}">{{ $t->priority->label() }}</span></td>
                            <td>{{ $t->created_at->format('d M Y') }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('tickets.claim', $t) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-success">Claim</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No open tickets right now.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection