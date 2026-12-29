@extends('layouts.app')

@section('content')
@php
    $isRequester = auth()->user()->isRequester();

    // The status picked in the dropdown (ignored if it is not a real status).
    $statusFilter = is_string(request('status')) ? \App\Enums\TicketStatus::tryFrom(request('status')) : null;

    $hasFilters = collect(['search', 'status', 'priority', 'category_id', 'branch_id', 'sla'])
        ->contains(fn ($key) => request()->filled($key));
@endphp

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">{{ $isRequester ? 'My Tickets' : 'All Tickets' }}</h3>
        @if ($isRequester)
            <a href="{{ route('tickets.create') }}" class="btn btn-primary">+ New Ticket</a>
        @endif
    </div>

    {{-- Search and filters: the dropdowns reload the list as soon as you pick an option --}}
    <form method="GET" action="{{ route('tickets.index') }}" id="filterForm" class="card card-body mb-3">
        <div class="row g-2">
            <div class="col-md-3">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control" placeholder="Search number or title">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select" onchange="this.form.submit()" aria-label="Status">
                    <option value="">All status</option>
                    @foreach (\App\Enums\TicketStatus::cases() as $s)
                        <option value="{{ $s->value }}" @selected($statusFilter === $s)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="priority" class="form-select" onchange="this.form.submit()" aria-label="Priority">
                    <option value="">All priority</option>
                    @foreach (\App\Enums\TicketPriority::cases() as $p)
                        <option value="{{ $p->value }}" @selected(request('priority') === $p->value)>{{ $p->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="category_id" class="form-select" onchange="this.form.submit()" aria-label="Category">
                    <option value="">All categories</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected((string) request('category_id') === (string) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            @unless ($isRequester)
                <div class="col-md-2">
                    <select name="branch_id" class="form-select" onchange="this.form.submit()" aria-label="Branch">
                        <option value="">All branches</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" @selected((string) request('branch_id') === (string) $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="sla" class="form-select" onchange="this.form.submit()" aria-label="SLA">
                        <option value="">All SLA</option>
                        <option value="overdue" @selected(request('sla') === 'overdue')>Overdue (SLA)</option>
                    </select>
                </div>
            @endunless
            <div class="col-md-1 d-grid">
                <button class="btn btn-outline-primary">Filter</button>
            </div>
        </div>

        @if ($hasFilters)
            <div class="mt-2">
                <a href="{{ route('tickets.index') }}">Clear all filters</a>
            </div>
        @endif
    </form>

    {{-- What is being shown --}}
    @if ($statusFilter)
        <div class="alert alert-light border d-flex justify-content-between align-items-center py-2">
            <div>
                Showing
                <span class="badge bg-{{ $statusFilter->color() }}">{{ $statusFilter->label() }}</span>
                tickets only:
                <strong>{{ $tickets->total() }}</strong>
            </div>
            <a href="{{ route('tickets.index', request()->except('status', 'page')) }}" class="small">
                Show all statuses
            </a>
        </div>
    @else
        <div class="text-muted small mb-2">{{ $tickets->total() }} {{ \Illuminate\Support\Str::plural('ticket', $tickets->total()) }}</div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        @unless ($isRequester)
                            <th>SLA</th>
                            <th>Requester</th>
                        @endunless
                        <th>Ticket branch</th>
                        <th>Assigned technician</th>
                        <th>Created</th>
                        <th>Closed</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr>
                            <td><a href="{{ route('tickets.show', $ticket) }}">{{ $ticket->ticket_number }}</a></td>
                            <td>{{ \Illuminate\Support\Str::limit($ticket->title, 40) }}</td>
                            <td>{{ $ticket->category->name }}</td>
                            <td>
    <span class="badge bg-{{ $ticket->priority->color() }}">{{ $ticket->priority->label() }}</span>
    @if (! $isRequester && $ticket->needsTriage() && $ticket->requested_priority !== $ticket->priority)
        <div class="small text-warning-emphasis">Requested {{ $ticket->requested_priority->label() }}, needs triage</div>
    @endif
</td>
                            <td><span class="badge bg-{{ $ticket->status->color() }}">{{ $ticket->status->label() }}</span></td>
                            @unless ($isRequester)
                                <td>@include('partials.sla-badge', ['ticket' => $ticket])</td>
                                {{-- Email and phone are shown inside the ticket, not in this list --}}
                                <td>
                                    {{ $ticket->requester_name }}
                                    @if ($ticket->is_guest)
                                        <span class="badge bg-warning text-dark">Guest</span>
                                    @else
                                        <div class="small text-muted">{{ $ticket->requester->branch?->name ?? 'No branch' }}</div>
                                    @endif
                                </td>
                            @endunless
                            <td>
                                {{ $ticket->branch?->name ?? '-' }}
                                @if ($ticket->branch)
                                    <div class="small text-muted">{{ $ticket->branch->code }}</div>
                                @endif
                            </td>
                            <td>
                                {{ $ticket->assignee->name ?? 'Unassigned' }}
                                @if ($ticket->assignee)
                                    <div class="small text-muted">{{ $ticket->assignee->branch?->name ?? 'No branch' }}</div>
                                @endif
                            </td>
                            <td>{{ $ticket->created_at->format('d M Y') }}</td>
                            <td>{{ $ticket->closed_at?->format('d M Y') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isRequester ? 9 : 11 }}" class="text-center text-muted py-4">
                                No {{ $statusFilter ? $statusFilter->label() . ' ' : '' }}tickets found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $tickets->links() }}</div>
</div>
@endsection