@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 900px;">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h3 class="mb-1">{{ $ticket->ticket_number }}</h3>
            <div class="text-muted">{{ $ticket->title }}</div>
        </div>
        <div>
            <span class="badge bg-{{ $ticket->priority->color() }} fs-6">{{ $ticket->priority->label() }}</span>
            <span class="badge bg-{{ $ticket->status->color() }} fs-6">{{ $ticket->status->label() }}</span>
        </div>
    </div>

    @if ($ticket->status->value === 'waiting' && auth()->user()->isRequester())
        <div class="alert alert-warning">
            <strong>We need your reply.</strong>
            The IT team is waiting for your reply before work can continue. Please write a comment below.
        </div>
    @endif


    {{-- ===== Action boxes ===== --}}
    @can('claim', $ticket)
        <div class="card border-success mb-3">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>This ticket is open and nobody has taken it yet.</div>
                <form method="POST" action="{{ route('tickets.claim', $ticket) }}">
                    @csrf
                    <button class="btn btn-success">Claim this ticket</button>
                </form>
            </div>
        </div>
    @endcan

    @can('start', $ticket)
        <div class="card border-warning mb-3">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>This ticket is assigned to you. Start work when you begin.</div>
                <form method="POST" action="{{ route('tickets.start', $ticket) }}">
                    @csrf
                    <button class="btn btn-warning">Start Work</button>
                </form>
            </div>
        </div>
    @endcan

    @can('assign', $ticket)
        <div class="card mb-3">
            <div class="card-header">{{ $ticket->assignee ? 'Reassign ticket' : 'Assign ticket' }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="row g-2">
                    @csrf
                    <div class="col-md-8">
                        <select name="technician_id" class="form-select @error('technician_id') is-invalid @enderror" required>
                            <option value="">Select technician</option>
                            @foreach ($technicians as $tech)
                                <option value="{{ $tech->id }}" @selected((string) old('technician_id') === (string) $tech->id)>
                                    {{ $tech->name }} ({{ $tech->branch?->name ?? 'No branch' }})
                                </option>
                            @endforeach
                        </select>
                        @error('technician_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 d-grid">
                        <button class="btn btn-primary">{{ $ticket->assignee ? 'Reassign' : 'Assign' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan


        @can('pause', $ticket)
        <div class="card border-secondary mb-3">
            <div class="card-header">Need an answer from the requester?</div>
            <div class="card-body">
                <form method="POST" action="{{ route('tickets.pause', $ticket) }}" class="row g-2">
                    @csrf
                    <div class="col-md-9">
                        <input type="text" name="pause_reason" value="{{ old('pause_reason') }}" maxlength="300"
                               class="form-control @error('pause_reason') is-invalid @enderror"
                               placeholder="What do you need to know? (required)" required>
                        @error('pause_reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3 d-grid">
                        <button class="btn btn-outline-secondary">Pause the clock</button>
                    </div>
                    <div class="form-text">
                        The SLA clock stops until the requester replies.
                        @if ($ticket->is_guest)
                            This is a guest ticket and the visitor cannot reply here, so resume it yourself when you hear back.
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @endcan

    @can('resume', $ticket)
        <div class="card border-secondary mb-3">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <strong>Waiting for the requester.</strong>
                    The SLA clock is paused. It starts again when the requester replies, or when you resume.
                    @if ($ticket->is_guest)
                        A guest cannot reply here, so resume it yourself.
                    @endif
                </div>
                <form method="POST" action="{{ route('tickets.resume', $ticket) }}">
                    @csrf
                    <button class="btn btn-secondary">Resume work</button>
                </form>
            </div>
        </div>
    @endcan

    @can('resolve', $ticket)
        <div class="card border-success mb-3">
            <div class="card-header">Resolve ticket</div>
            <div class="card-body">
                <form method="POST" action="{{ route('tickets.resolve', $ticket) }}"
                      onsubmit="return confirm('Mark this ticket as resolved?')">
                    @csrf
                    <label class="form-label">What was the problem and how did you fix it?</label>
                    <textarea name="resolution_notes" rows="3"
                              class="form-control mb-2 @error('resolution_notes') is-invalid @enderror"
                              required>{{ old('resolution_notes') }}</textarea>
                    @error('resolution_notes') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                    <button class="btn btn-success">Mark as Resolved</button>
                </form>
            </div>
        </div>
    @endcan

    {{-- ===== Admin review boxes ===== --}}
    @can('close', $ticket)
        <div class="card border-success mb-3">
            <div class="card-header">Review: close this ticket</div>
            <div class="card-body">
                <form method="POST" action="{{ route('tickets.close', $ticket) }}"
                      onsubmit="return confirm('Close this ticket?')">
                    @csrf
                    <input type="text" name="note" value="{{ old('note') }}"
                           class="form-control mb-2 @error('note') is-invalid @enderror"
                           placeholder="Optional note">
                    @error('note') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                    <button class="btn btn-success">Close ticket</button>
                </form>
            </div>
        </div>
    @endcan

    @can('reopen', $ticket)
        <div class="card border-warning mb-3">
            <div class="card-header">Reopen this ticket</div>
            <div class="card-body">
                <form method="POST" action="{{ route('tickets.reopen', $ticket) }}"
                      onsubmit="return confirm('Reopen this ticket?')">
                    @csrf
                    <textarea name="reopen_reason" rows="2"
                              class="form-control mb-2 @error('reopen_reason') is-invalid @enderror"
                              placeholder="Why is it being reopened? (required)" required>{{ old('reopen_reason') }}</textarea>
                    @error('reopen_reason') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                    <button class="btn btn-warning">Reopen</button>
                </form>
            </div>
        </div>
    @endcan

    @can('cancel', $ticket)
        <div class="card border-danger mb-3">
            <div class="card-header">Cancel this ticket</div>
            <div class="card-body">
                <form method="POST" action="{{ route('tickets.cancel', $ticket) }}"
                      onsubmit="return confirm('Cancel this ticket? This cannot be undone.')">
                    @csrf
                    <textarea name="cancel_reason" rows="2"
                              class="form-control mb-2 @error('cancel_reason') is-invalid @enderror"
                              placeholder="Why is it being cancelled? (required)" required>{{ old('cancel_reason') }}</textarea>
                    @error('cancel_reason') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                    <button class="btn btn-danger">Cancel ticket</button>
                </form>
            </div>
        </div>
    @endcan
    @can('triage', $ticket)
        @php
            $triageCategories = $categories->contains('id', $ticket->category_id)
                ? $categories
                : $categories->push($ticket->category)->sortBy('name');
        @endphp
        <div class="card mb-3">
            <div class="card-header">Re-triage (priority and category)</div>
            <div class="card-body">
                <form method="POST" action="{{ route('tickets.triage', $ticket) }}" class="row g-2">
                    @csrf
                    <div class="col-md-4">
                        <select name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                            @foreach (\App\Enums\TicketPriority::cases() as $p)
                                <option value="{{ $p->value }}" @selected(old('priority', $ticket->priority->value) === $p->value)>
                                    {{ $p->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-5">
                        <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            @foreach ($triageCategories as $c)
                                <option value="{{ $c->id }}" @selected((string) old('category_id', $ticket->category_id) === (string) $c->id)>
                                    {{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3 d-grid">
                        <button class="btn btn-outline-primary">Save</button>
                    </div>
                    <div class="form-text">Changing the priority recalculates the SLA deadlines from the time the ticket was created.</div>
                </form>
            </div>
        </div>
    @endcan


    {{-- ===== Result notices ===== --}}
    @if ($ticket->resolution_notes && in_array($ticket->status->value, ['resolved', 'closed'], true))
        <div class="alert alert-success">
            <strong>Resolution</strong>
            @if ($ticket->resolved_at)
                <small class="text-muted">({{ $ticket->resolved_at->format('d M Y, h:i A') }})</small>
            @endif
            <div class="mt-1">{!! nl2br(e($ticket->resolution_notes)) !!}</div>
        </div>
    @endif

    @if ($ticket->status->value === 'cancelled')
        <div class="alert alert-dark">
            <strong>Cancelled</strong>
            @if ($ticket->cancelled_at)
                <small class="text-muted">({{ $ticket->cancelled_at->format('d M Y, h:i A') }})</small>
            @endif
            <div class="mt-1">{!! nl2br(e($ticket->cancellation_reason)) !!}</div>
        </div>
    @endif

    {{-- ===== Description ===== --}}
    <div class="card mb-3">
        <div class="card-header">Description</div>
        <div class="card-body">
            {!! nl2br(e($ticket->description)) !!}
        </div>
    </div>
    @include('partials.ticket-photos')

    {{-- ===== Details (branch of the employee and the technician, and the contact phone) ===== --}}
    <div class="card mb-3">
        <div class="card-header">Details</div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Requester</dt>
                <dd class="col-sm-9">
                    {{-- A guest ticket shows the visitor's own name and email, not the hidden "Guest Requester" account --}}
                    {{ $ticket->requester_name }}
                    @if ($ticket->requester_email)
                        ({{ $ticket->requester_email }})
                    @endif

                    @if ($ticket->is_guest)
                        <span class="badge bg-warning text-dark ms-1">Guest (no account)</span>
                    @else
                        <span class="badge bg-secondary ms-1">
                            <i class="bi bi-building me-1"></i>{{ $ticket->requester->branch?->name ?? 'No branch' }}
                        </span>
                    @endif
                </dd>

                <dt class="col-sm-3">Contact phone</dt>
                <dd class="col-sm-9">
                    @if ($ticket->contact_phone)
                        <a href="tel:{{ $ticket->call_number }}" class="btn btn-sm btn-outline-success py-0">
                            <i class="bi bi-telephone me-1"></i>{{ $ticket->contact_phone }}
                        </a>
                        <span class="text-muted small ms-1">tap to call</span>
                    @else
                        <span class="text-muted">Not provided</span>
                    @endif
                </dd>

                <dt class="col-sm-3">Ticket branch</dt>
                <dd class="col-sm-9">
                    {{ $ticket->branch?->name ?? '-' }}
                    @if ($ticket->branch) ({{ $ticket->branch->code }}) @endif
                </dd>



                                             @unless (auth()->user()->isRequester())
                    @if ($ticket->resolution_due_at)
                        <dt class="col-sm-3">SLA</dt>
                        <dd class="col-sm-9">
                            @include('partials.sla-badge', ['ticket' => $ticket])
                            <div class="small text-muted mt-1">
                                @if ($ticket->status->value === 'waiting')
                                    Clock paused since {{ $ticket->sla_paused_at?->format('d M, h:i A') }} (waiting for the requester).
                                    The deadline moves later by the time spent waiting.
                                    <br>
                                @endif
                                First response by {{ $ticket->response_due_at?->format('d M, h:i A') }}
                                @if ($ticket->first_response_at)
                                    (done {{ $ticket->first_response_at->format('d M, h:i A') }})
                                @endif
                                <br>
                                Resolve by {{ $ticket->resolution_due_at->format('d M, h:i A') }}
                                @if (in_array($ticket->status->value, ['open', 'assigned', 'in_progress'], true))
                                    ({{ $ticket->resolution_due_at->diffForHumans() }})
                                @endif
                            </div>
                        </dd>
                    @endif
                @endunless

                                @if (! auth()->user()->isRequester() && $ticket->needsTriage())
                    <dt class="col-sm-3">Requested priority</dt>
                    <dd class="col-sm-9">
                        {{ $ticket->requested_priority->label() }}
                        <span class="badge bg-warning text-dark ms-1">Needs triage</span>
                        <div class="small text-muted">Handled as {{ $ticket->priority->label() }} until staff confirm it in the Re-triage box.</div>
                    </dd>
                @endif

                <dt class="col-sm-3">Category</dt>
                <dd class="col-sm-9">{{ $ticket->category->name }}</dd>

                <dt class="col-sm-3">Assigned to</dt>
                <dd class="col-sm-9">
                    {{ $ticket->assignee->name ?? 'Unassigned' }}
                    @if ($ticket->assignee)
                        <span class="badge bg-primary ms-1">
                            <i class="bi bi-building me-1"></i>{{ $ticket->assignee->branch?->name ?? 'No branch' }}
                        </span>
                    @endif
                </dd>

                <dt class="col-sm-3">Created</dt>
                <dd class="col-sm-9">{{ $ticket->created_at->format('d M Y, h:i A') }}</dd>

                @if ($ticket->started_at)
                    <dt class="col-sm-3">Work started</dt>
                    <dd class="col-sm-9">{{ $ticket->started_at->format('d M Y, h:i A') }}</dd>
                @endif

                @if ($ticket->closed_at)
                    <dt class="col-sm-3">Closed</dt>
                    <dd class="col-sm-9">{{ $ticket->closed_at->format('d M Y, h:i A') }}</dd>
                @endif
            </dl>
        </div>
    </div>

    {{-- ===== Work logs (technician and admin only) ===== --}}
    @unless (auth()->user()->isRequester())
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between">
                <span>Work logs</span>
                <span class="text-muted">Total: {{ $ticket->workLogs->sum('minutes_spent') }} min</span>
            </div>

            @can('logWork', $ticket)
                <div class="card-body border-bottom">
                    <form method="POST" action="{{ route('tickets.work-logs.store', $ticket) }}" class="row g-2">
                        @csrf
                        <div class="col-md-7">
                            <input type="text" name="description" value="{{ old('description') }}"
                                   class="form-control @error('description') is-invalid @enderror"
                                   placeholder="What did you do?" required>
                            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-3">
                            <input type="number" name="minutes_spent" value="{{ old('minutes_spent') }}" min="1" max="1440"
                                   class="form-control @error('minutes_spent') is-invalid @enderror"
                                   placeholder="Minutes" required>
                            @error('minutes_spent') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-2 d-grid">
                            <button class="btn btn-primary">Add</button>
                        </div>
                    </form>
                </div>
            @endcan

            <ul class="list-group list-group-flush">
                @forelse ($ticket->workLogs as $log)
                    <li class="list-group-item d-flex justify-content-between">
                        <div>
                            {{ $log->description }}
                            <span class="badge bg-secondary ms-1">{{ $log->minutes_spent }} min</span>
                        </div>
                        <small class="text-muted">{{ $log->user->name }} &middot; {{ $log->created_at->format('d M Y, h:i A') }}</small>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No work logged yet.</li>
                @endforelse
            </ul>
        </div>
    @endunless

    {{-- ===== Attachments ===== --}}
    <div class="card mb-3">
        <div class="card-header">Attachments</div>

        @can('attach', $ticket)
            <div class="card-body border-bottom">
                <form method="POST" action="{{ route('tickets.attachments.store', $ticket) }}"
                      enctype="multipart/form-data" class="row g-2">
                    @csrf
                    <div class="col-md-9">
                        <input type="file" name="file" class="form-control @error('file') is-invalid @enderror" required>
                        @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Max 5 MB. jpg, png, pdf, txt, doc, docx, xls, xlsx.</div>
                    </div>
                    <div class="col-md-3 d-grid align-self-start">
                        <button class="btn btn-primary">Upload</button>
                    </div>
                </form>
            </div>
        @endcan

        <ul class="list-group list-group-flush">
            @forelse ($ticket->attachments as $a)
                <li class="list-group-item d-flex justify-content-between">
                    <a href="{{ route('attachments.download', $a) }}">{{ $a->original_name }}</a>
                    <small class="text-muted">
                        {{ number_format($a->size / 1024, 1) }} KB &middot; {{ $a->uploader->name }}
                        &middot; {{ $a->created_at->format('d M Y') }}
                    </small>
                </li>
            @empty
                <li class="list-group-item text-muted">No files attached.</li>
            @endforelse
        </ul>
    </div>

    {{-- ===== Comments ===== --}}
    <div class="card mb-3">
        <div class="card-header">Comments</div>

        <ul class="list-group list-group-flush">
            @forelse ($comments as $c)
                <li class="list-group-item {{ $c->is_internal ? 'bg-warning-subtle' : '' }}">
                    <div class="d-flex justify-content-between">
                        <strong>
                            {{ $c->user->name }}
                            <span class="badge bg-secondary">{{ $c->user->role->label() }}</span>
                            @if ($c->is_internal) <span class="badge bg-warning text-dark">Internal note</span> @endif
                        </strong>
                        <small class="text-muted">{{ $c->created_at->format('d M Y, h:i A') }}</small>
                    </div>
                    <div class="mt-1">{!! nl2br(e($c->body)) !!}</div>
                </li>
            @empty
                <li class="list-group-item text-muted">No comments yet.</li>
            @endforelse
        </ul>

        @can('comment', $ticket)
            <div class="card-body border-top">
                <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}">
                    @csrf
                    <textarea name="body" rows="3" class="form-control mb-2 @error('body') is-invalid @enderror"
                              placeholder="Write a comment..." required>{{ old('body') }}</textarea>
                    @error('body') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror

                    @unless (auth()->user()->isRequester())
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_internal" value="1" id="is_internal"
                                   @checked(old('is_internal'))>
                            <label class="form-check-label" for="is_internal">
                                Internal note (the requester will not see it)
                            </label>
                        </div>
                    @endunless

                    <button class="btn btn-primary">Post comment</button>
                </form>
            </div>
        @endcan
    </div>

    {{-- ===== Status history ===== --}}
    <div class="card mb-3">
        <div class="card-header">Status history</div>
        <ul class="list-group list-group-flush">
                        @forelse ($ticket->histories as $h)
                @continue(auth()->user()->isRequester() && $h->from_status === $h->to_status && $h->changed_by === null)

                <li class="list-group-item">
                    <div class="d-flex justify-content-between">
                        <div>
                            @if ($h->from_status && $h->from_status !== $h->to_status)

                                <span class="badge bg-{{ $h->from_status->color() }}">{{ $h->from_status->label() }}</span>
                                &rarr;
                            @endif
                            <span class="badge bg-{{ $h->to_status->color() }}">{{ $h->to_status->label() }}</span>
                            @if ($h->note) <span class="ms-2">{{ $h->note }}</span> @endif
                        </div>
                        <small class="text-muted">
                            {{ $h->changedBy->name ?? 'System' }} &middot; {{ $h->created_at->format('d M Y, h:i A') }}
                        </small>
                    </div>
                </li>
            @empty
                <li class="list-group-item text-muted">No history yet.</li>
            @endforelse
        </ul>
    </div>

    {{-- ===== Activity timeline (staff only) ===== --}}
    @unless (auth()->user()->isRequester())
        <div class="card mb-3">
            <div class="card-header">Activity timeline</div>
            <ul class="list-group list-group-flush">
                @forelse ($activity as $log)
                    <li class="list-group-item d-flex justify-content-between">
                        <div>{{ $log->description }}</div>
                        <small class="text-muted text-nowrap ms-3">
                            {{ $log->user->name ?? 'System' }} &middot; {{ $log->created_at?->format('d M Y, h:i A') }}
                        </small>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No activity recorded yet.</li>
                @endforelse
            </ul>
        </div>
    @endunless

    <a href="{{ route('tickets.index') }}" class="btn btn-outline-secondary">&larr; Back to tickets</a>
</div>
@endsection