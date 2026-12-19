@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">{{ auth()->user()->isRequester() ? 'My Tickets' : 'All Tickets' }}</h3>
        @if (auth()->user()->isRequester())
            <a href="{{ route('tickets.create') }}" class="btn btn-primary">+ New Ticket</a>
        @endif
    </div>

    {{-- Search and filters --}}
    <form method="GET" action="{{ route('tickets.index') }}" class="card card-body mb-3">
        <div class="row g-2">
            <div class="col-md-3">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control" placeholder="Search number or title">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All status</option>
                    @foreach (\App\Enums\TicketStatus::cases() as $s)
                        <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="priority" class="form-select">
                    <option value="">All priority</option>
                    @foreach (\App\Enums\TicketPriority::cases() as $p)
                        <option value="{{ $p->value }}" @selected(request('priority') === $p->value)>{{ $p->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="category_id" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected((string) request('category_id') === (string) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            @unless (auth()->user()->isRequester())
                <div class="col-md-2">
                    <select name="branch_id" class="form-select">
                        <option value="">All branches</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" @selected((string) request('branch_id') === (string) $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endunless
            <div class="col-md-1 d-grid">
                <button class="btn btn-outline-primary">Filter</button>
            </div>
        </div>
        @if (request()->hasAny(['search', 'status', 'priority', 'category_id', 'branch_id']))
            <div class="mt-2"><a href="{{ route('tickets.index') }}">Clear filters</a></div>
        @endif
    </form>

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
                        @unless (auth()->user()->isRequester())
                            <th>Requester</th>
                        @endunless
                        <th>Ticket branch</th>
                        <th>Assigned technician</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr>
                            <td><a href="{{ route('tickets.show', $ticket) }}">{{ $ticket->ticket_number }}</a></td>
                            <td>{{ \Illuminate\Support\Str::limit($ticket->title, 40) }}</td>
                            <td>{{ $ticket->category->name }}</td>
                            <td><span class="badge bg-{{ $ticket->priority->color() }}">{{ $ticket->priority->label() }}</span></td>
                            <td><span class="badge bg-{{ $ticket->status->color() }}">{{ $ticket->status->label() }}</span></td>
                            @unless (auth()->user()->isRequester())
                                <td>
                                    {{ $ticket->requester->name }}
                                    <div class="small text-muted">{{ $ticket->requester->branch?->name ?? 'No branch' }}</div>
                                   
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
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No tickets found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $tickets->links() }}</div>
</div>
@endsection