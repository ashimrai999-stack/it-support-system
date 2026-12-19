@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 560px;">
    <h3 class="mb-3">Change password</h3>

    @if (auth()->user()->must_change_password)
        <div class="alert alert-warning">
            Your administrator gave you a temporary password. Please choose your own password to continue.
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('account.password.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Current (temporary) password</label>
                    <input type="password" name="current_password"
                           class="form-control @error('current_password') is-invalid @enderror" required>
                    @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">New password</label>
                    <input type="password" name="password"
                           class="form-control @error('password') is-invalid @enderror" required>
                    <div class="form-text">At least 8 characters, and different from the current one.</div>
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-4">
                    <label class="form-label">Confirm new password</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary">Save new password</button>
            </form>
        </div>
    </div>
</div>
@endsection