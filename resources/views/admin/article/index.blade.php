@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0"><i class="bi bi-life-preserver me-2"></i>Help Desk: Knowledge Base</h3>
        <div>
            <a href="{{ route('admin.help-settings.edit') }}" class="btn btn-outline-primary">
                <i class="bi bi-telephone me-1"></i>Contact details
            </a>
            <a href="{{ route('admin.articles.create') }}" class="btn btn-primary">+ Add article</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.articles.index') }}" class="card card-body mb-3">
        <div class="row g-2">
            <div class="col-md-5">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control" placeholder="Search title or category">
            </div>
            <div class="col-md-3">
                <select name="visibility" class="form-select">
                    <option value="">All visibility</option>
                    <option value="public" @selected(request('visibility') === 'public')>Public</option>
                    <option value="internal" @selected(request('visibility') === 'internal')>Internal</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All status</option>
                    <option value="published" @selected(request('status') === 'published')>Published</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-outline-primary">Filter</button>
            </div>
        </div>
        @if (request()->hasAny(['search', 'visibility', 'status']))
            <div class="mt-2"><a href="{{ route('admin.articles.index') }}">Clear filters</a></div>
        @endif
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Visibility</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($articles as $a)
                        <tr>
                            <td>{{ \Illuminate\Support\Str::limit($a->title, 60) }}</td>
                            <td>{{ $a->category ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $a->visibility === 'public' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($a->visibility) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $a->is_published ? 'primary' : 'warning text-dark' }}">
                                    {{ $a->is_published ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td>{{ $a->updated_at->format('d M Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('help.show', $a) }}" class="btn btn-sm btn-outline-secondary">View</a>
                                <a href="{{ route('admin.articles.edit', $a) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form method="POST" action="{{ route('admin.articles.destroy', $a) }}" class="d-inline"
                                      onsubmit="return confirm('Delete this article?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No articles yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $articles->links() }}</div>
</div>
@endsection