@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 800px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Notifications</h3>
        @if (auth()->user()->unreadNotifications()->count() > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="btn btn-outline-primary btn-sm">Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="card">
        <ul class="list-group list-group-flush">
            @forelse ($notifications as $n)
                <li class="list-group-item p-0 {{ $n->read_at ? '' : 'bg-primary-subtle' }}">
                    <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                        @csrf
                        <button type="submit" class="btn text-start w-100 py-3 px-3 d-flex justify-content-between align-items-center">
                            <span>
                                <span class="badge bg-{{ $n->data['color'] ?? 'secondary' }} me-2">
                                    {{ $n->data['ticket_number'] ?? 'Ticket' }}
                                </span>
                                {{ $n->data['message'] ?? '' }}
                            </span>
                            <small class="text-muted text-nowrap ms-3">{{ $n->created_at->diffForHumans() }}</small>
                        </button>
                    </form>
                </li>
            @empty
                <li class="list-group-item text-center text-muted py-4">You have no notifications yet.</li>
            @endforelse
        </ul>
    </div>

    <div class="mt-3">{{ $notifications->links() }}</div>
</div>
@endsection