@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 750px;">
    <h3 class="mb-4">New Support Ticket</h3>

    <div class="card">
        <div class="card-body">

<form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data">

                @csrf

                <div class="mb-3">
                    <label class="form-label">How urgent is it?</label>
                    <input type="text" name="title" value="{{ old('title') }}"
                           class="form-control @error('title') is-invalid @enderror"
                           placeholder="Short summary, e.g. Printer not working" required>
                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Branch</label>
                        @php $selectedBranch = (string) old('branch_id', auth()->user()->branch_id); @endphp
                        <select name="branch_id" class="form-select @error('branch_id') is-invalid @enderror" required>
                            <option value="">Select branch</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($selectedBranch === (string) $branch->id)>
                                    {{ $branch->name }} ({{ $branch->code }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Where is the problem?</div>
                        @error('branch_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact phone</label>
                        <input type="tel" name="contact_phone"
                               value="{{ old('contact_phone', auth()->user()->phone) }}"
                               class="form-control @error('contact_phone') is-invalid @enderror"
                               placeholder="e.g. 98XXXXXXXX" maxlength="20" required>
                        <div class="form-text">The technician will call you on this number.</div>
                        @error('contact_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            <option value="">Select category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Priority</label>
                        <div class="form-text">Staff confirm the final priority. A Critical request is handled as High until then.</div>
                        <select name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                            @foreach (\App\Enums\TicketPriority::cases() as $p)
                                <option value="{{ $p->value }}" @selected(old('priority', 'medium') === $p->value)>
                                    {{ $p->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Description</label>
                    <textarea name="description" rows="6"
                              class="form-control @error('description') is-invalid @enderror"
                              placeholder="Describe the problem. What happened? Any error message?" required>{{ old('description') }}</textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

<div class="mb-4">
    @include('partials.image-upload')
</div>

                <button type="submit" class="btn btn-primary">Submit Ticket</button>
                <a href="{{ route('tickets.index') }}" class="btn btn-link">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection