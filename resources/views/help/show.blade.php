@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 800px;">
    <div class="mb-3">
        <a href="{{ route('help.index') }}" class="btn btn-outline-secondary btn-sm">&larr; All articles</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="mb-2">
                @if ($article->category) <span class="badge bg-primary">{{ $article->category }}</span> @endif
                @auth
                    @if ($article->visibility === 'internal')
                        <span class="badge bg-secondary">Logged-in only</span>
                    @endif
                    @unless ($article->is_published)
                        <span class="badge bg-warning text-dark">Draft (only you can see this)</span>
                    @endunless
                @endauth
            </div>

            <h3 class="mb-1">{{ $article->title }}</h3>
            <div class="text-muted small mb-3">Updated {{ $article->updated_at->format('d M Y') }}</div>

            <div>{!! nl2br(e($article->body)) !!}</div>
        </div>
    </div>

    <h6 class="text-muted mb-2">Still need help?</h6>
    @include('partials.help-contact')

    @auth
        @if (auth()->user()->isRequester())
            <a href="{{ route('tickets.create') }}" class="btn btn-primary">Create a ticket</a>
        @endif
        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.articles.edit', $article) }}" class="btn btn-outline-primary">Edit this article</a>
        @endif
    @else
        <a href="{{ route('login') }}" class="btn btn-primary">Sign in to create a ticket</a>
    @endauth
</div>
@endsection