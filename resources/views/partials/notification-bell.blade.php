@php
    $bellUnread = auth()->user()->unreadNotifications()->count();
    $bellLatest = auth()->user()->notifications()->limit(5)->get();
@endphp

<li class="nav-item dropdown me-lg-2">
    <a id="notificationDropdown" class="nav-link position-relative" href="#" role="button"
       data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
        <i class="bi {{ $bellUnread > 0 ? 'bi-bell-fill' : 'bi-bell' }} fs-5"></i>
        @if ($bellUnread > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                {{ $bellUnread > 99 ? '99+' : $bellUnread }}
            </span>
        @endif
    </a>

    <div class="dropdown-menu dropdown-menu-end p-0" style="width: 340px;" aria-labelledby="notificationDropdown">
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
            <strong>Notifications</strong>
            @if ($bellUnread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button class="btn btn-link btn-sm p-0">Mark all read</button>
                </form>
            @endif
        </div>

        @forelse ($bellLatest as $n)
            <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                @csrf
                <button type="submit" class="dropdown-item text-wrap py-2 {{ $n->read_at ? '' : 'bg-primary-subtle' }}">
                    <div class="small">{{ $n->data['message'] ?? '' }}</div>
                    <div class="text-muted small">{{ $n->created_at->diffForHumans() }}</div>
                </button>
            </form>
        @empty
            <div class="px-3 py-3 text-muted small">No notifications yet.</div>
        @endforelse

        <a href="{{ route('notifications.index') }}" class="dropdown-item text-center border-top small py-2">View all</a>
    </div>
</li>