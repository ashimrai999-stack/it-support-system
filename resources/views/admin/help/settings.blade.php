@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 750px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Help desk contact details</h3>
        <a href="{{ route('admin.articles.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Knowledge base</a>
    </div>

    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        These details appear next to the login page (visible to everyone) and on the Help Desk pages.
        Leave a field empty to hide it.
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.help-settings.update') }}">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="help_phone" value="{{ old('help_phone', $helpDesk['help_phone']) }}"
                               class="form-control @error('help_phone') is-invalid @enderror"
                               placeholder="e.g. 021-123456, 9800000000" maxlength="40">
                        @error('help_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="help_email" value="{{ old('help_email', $helpDesk['help_email']) }}"
                               class="form-control @error('help_email') is-invalid @enderror"
                               placeholder="helpdesk@company.com" maxlength="100">
                        @error('help_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Working hours</label>
                        <input type="text" name="help_hours" value="{{ old('help_hours', $helpDesk['help_hours']) }}"
                               class="form-control @error('help_hours') is-invalid @enderror"
                               placeholder="Sun - Fri, 10 AM - 5 PM" maxlength="100">
                        @error('help_hours') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" name="help_location" value="{{ old('help_location', $helpDesk['help_location']) }}"
                               class="form-control @error('help_location') is-invalid @enderror"
                               placeholder="Head Office, 2nd floor" maxlength="150">
                        @error('help_location') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Announcement (optional)</label>
                    <textarea name="help_announcement" rows="2" maxlength="300"
                              class="form-control @error('help_announcement') is-invalid @enderror"
                              placeholder="e.g. Email will be down tonight from 6 PM to 7 PM">{{ old('help_announcement', $helpDesk['help_announcement']) }}</textarea>
                    <div class="form-text">Shown in a highlighted box. Clear it when it is no longer needed.</div>
                    @error('help_announcement') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-primary">Save</button>
            </form>
        </div>
    </div>
</div>
@endsection