@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 750px;">
    <h3 class="mb-4">{{ $user->exists ? 'Edit User' : 'Add User' }}</h3>

    <div class="card">
        <div class="card-body">
            <form method="POST"
                  action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
                @csrf
                @if ($user->exists) @method('PUT') @endif

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Full name</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}"
                               class="form-control @error('name') is-invalid @enderror" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}"
                               class="form-control @error('email') is-invalid @enderror" required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                               class="form-control @error('phone') is-invalid @enderror">
                        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Branch</label>
                        <select name="branch_id" class="form-select @error('branch_id') is-invalid @enderror" required>
                            <option value="">Select branch</option>
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}" @selected((string) old('branch_id', $user->branch_id) === (string) $b->id)>
                                    {{ $b->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('branch_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row">
                    @php
                        $currentRole = old('role', $user->role?->value ?? 'requester');
                        $currentStatus = old('status', $user->status ?? 'active');
                        $isSelf = $user->exists && $user->id === auth()->id();
                    @endphp

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select @error('role') is-invalid @enderror" @disabled($isSelf)>
                            @foreach (\App\Enums\Role::cases() as $r)
                                <option value="{{ $r->value }}" @selected($currentRole === $r->value)>{{ $r->label() }}</option>
                            @endforeach
                        </select>
                        @if ($isSelf)
                            <input type="hidden" name="role" value="admin">
                            <div class="form-text">You cannot change your own role.</div>
                        @endif
                        @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" @disabled($isSelf)>
                            <option value="active" @selected($currentStatus === 'active')>Active</option>
                            <option value="inactive" @selected($currentStatus === 'inactive')>Inactive</option>
                        </select>
                        @if ($isSelf)
                            <input type="hidden" name="status" value="active">
                        @endif
                        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            Password @if ($user->exists) <small class="text-muted">(leave empty to keep current)</small> @endif
                        </label>
                        <input type="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               {{ $user->exists ? '' : 'required' }}>
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6 mb-4">
                        <label class="form-label">Confirm password</label>
                        <input type="password" name="password_confirmation" class="form-control"
                               {{ $user->exists ? '' : 'required' }}>
                    </div>
                </div>
<div class="alert alert-info small">
    The password you type here is <strong>temporary</strong>. It will be <strong>emailed to the user</strong>
    (make sure their email address is correct), and they must choose their own password at the first login.
</div>
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-link">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const boxes = document.querySelectorAll('input[type="password"]');
        if (! boxes.length) return;

        const label = document.createElement('label');
        label.className = 'form-check d-block mt-2';
        label.innerHTML = '<input type="checkbox" class="form-check-input"> <span class="form-check-label">Show password</span>';
        boxes[boxes.length - 1].parentElement.appendChild(label);

        label.querySelector('input').addEventListener('change', function () {
            boxes.forEach(box => box.type = this.checked ? 'text' : 'password');
        });
    });
</script>
@endpush

