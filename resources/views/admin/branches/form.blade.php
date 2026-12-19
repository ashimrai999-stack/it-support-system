@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 700px;">
    <h3 class="mb-4">{{ $branch->exists ? 'Edit Branch' : 'Add Branch' }}</h3>

    <div class="card">
        <div class="card-body">
            <form method="POST"
                  action="{{ $branch->exists ? route('admin.branches.update', $branch) : route('admin.branches.store') }}">
                @csrf
                @if ($branch->exists) @method('PUT') @endif

                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" value="{{ old('name', $branch->name) }}"
                           class="form-control @error('name') is-invalid @enderror" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Code (short, unique, e.g. DHR)</label>
                    <input type="text" name="code" value="{{ old('code', $branch->code) }}"
                           class="form-control @error('code') is-invalid @enderror" required>
                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" value="{{ old('address', $branch->address) }}"
                           class="form-control @error('address') is-invalid @enderror">
                    @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $branch->phone) }}"
                           class="form-control @error('phone') is-invalid @enderror">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-4">
                    <label class="form-label">Status</label>
                    @php $status = old('status', $branch->status ?? 'active'); @endphp
                    <select name="status" class="form-select @error('status') is-invalid @enderror">
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                    </select>
                    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('admin.branches.index') }}" class="btn btn-link">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection