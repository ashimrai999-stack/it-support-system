@extends('layouts.app')

@section('content')
@php
    $currentVisibility = old('visibility', $article->visibility ?? 'internal');
    $published = session()->hasOldInput()
        ? (bool) old('is_published')
        : ($article->exists ? $article->is_published : true);
@endphp

<div class="container" style="max-width: 800px;">
    <h3 class="mb-4">{{ $article->exists ? 'Edit article' : 'Add article' }}</h3>

    <div class="card">
        <div class="card-body">
            <form method="POST"
                  action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}">
                @csrf
                @if ($article->exists) @method('PUT') @endif

                <div class="mb-3">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" value="{{ old('title', $article->title) }}"
                           class="form-control @error('title') is-invalid @enderror"
                           placeholder="e.g. The printer is not printing" required>
                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Category (optional)</label>
                        <input type="text" name="category" value="{{ old('category', $article->category) }}"
                               list="categoryList" maxlength="60"
                               class="form-control @error('category') is-invalid @enderror"
                               placeholder="e.g. Printer, Network, Email">
                        <datalist id="categoryList">
                            @foreach ($categories as $c)
                                <option value="{{ $c }}"></option>
                            @endforeach
                        </datalist>
                        @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Who can read it?</label>
                        <select name="visibility" class="form-select @error('visibility') is-invalid @enderror" required>
                            @foreach (\App\Models\Article::VISIBILITIES as $value => $label)
                                <option value="{{ $value }}" @selected($currentVisibility === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('visibility') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="alert alert-warning small">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    A <strong>Public</strong> article can be read by anyone who opens the website, without logging in.
                    Never put passwords or private details in it.
                </div>

                <div class="mb-3">
                    <label class="form-label">Answer</label>
                    <textarea name="body" rows="10"
                              class="form-control @error('body') is-invalid @enderror"
                              placeholder="Write the steps in plain text. Press Enter for a new line." required>{{ old('body', $article->body) }}</textarea>
                    @error('body') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published"
                           @checked($published)>
                    <label class="form-check-label" for="is_published">
                        Published (untick to keep it as a draft that only you can see)
                    </label>
                </div>

                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('admin.articles.index') }}" class="btn btn-link">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection