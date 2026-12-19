@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 900px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0"><i class="bi bi-life-preserver me-2"></i>Help Desk</h3>

        @guest
            <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm">&larr; Back to sign in</a>
        @else
            @if (auth()->user()->isRequester())
                <a href="{{ route('tickets.create') }}" class="btn btn-primary btn-sm">Cannot find an answer? Create a ticket</a>
            @endif
        @endguest
    </div>

    @include('partials.help-contact')

    <form method="GET" action="{{ route('help.index') }}" class="card card-body mb-3">
        <div class="row g-2">
            <div class="col-md-6">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control" placeholder="Search the help articles">
            </div>
            <div class="col-md-4">
                <select name="category" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-outline-primary">Search</button>
            </div>
        </div>
        @if (request()->hasAny(['search', 'category']))
            <div class="mt-2"><a href="{{ route('help.index') }}">Clear search</a></div>
        @endif
    </form>

    <div class="card">
        <div class="list-group list-group-flush">
            @forelse ($articles as $a)
                <a href="{{ route('help.show', $a) }}" class="list-group-item list-group-item-action py-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold">{{ $a->title }}</div>
                            <div class="text-muted small">{{ \Illuminate\Support\Str::limit($a->body, 150) }}</div>
                        </div>
                        <div class="text-nowrap ms-3">
                            @if ($a->category) <span class="badge bg-primary">{{ $a->category }}</span> @endif
                            @auth
                                @if ($a->visibility === 'internal')
                                    <span class="badge bg-secondary">Logged-in only</span>
                                @endif
                            @endauth
                        </div>
                    </div>
                </a>
            @empty
                <div class="list-group-item text-center text-muted py-4">No articles found.</div>
            @endforelse
        </div>
    </div>

    <div class="mt-3">{{ $articles->links() }}</div>
</div>
@endsection