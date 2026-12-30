@extends('layouts.app')

@section('content')
@php
    $dayNames = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];
    $chosenDays = collect(old('work_days', $schedule['days']))->map(fn ($d) => (int) $d)->all();
@endphp

<div class="container" style="max-width: 900px;">
    <h3 class="mb-3"><i class="bi bi-stopwatch me-2"></i>SLA targets</h3>

    <div class="alert alert-info small">
        An SLA sets how fast a ticket must get its <strong>first response</strong> and how fast it must be
        <strong>resolved</strong>, depending on its priority. A priority marked <strong>working hours only</strong> counts
        only the time when the office is open. A priority that is not marked runs day and night.
        The clock also stops while a ticket is <strong>waiting for the requester</strong>.
    </div>

    <form method="POST" action="{{ route('admin.sla.update') }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="schedule" value="1">

        <div class="card mb-3">
            <div class="card-header">Targets</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Priority</th>
                            <th>First response within (minutes)</th>
                            <th>Resolve within (minutes)</th>
                            <th>Working hours only</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (\App\Enums\TicketPriority::cases() as $p)
                            @php
                                $policy = $policies[$p->value] ?? null;
                                $resp = (int) old("response.{$p->value}", $policy?->response_minutes);
                                $reso = (int) old("resolution.{$p->value}", $policy?->resolution_minutes);
                                $business = session()->hasOldInput()
                                    ? (bool) old("business.{$p->value}")
                                    : (bool) $policy?->business_hours_only;
                            @endphp
                            <tr>
                                <td><span class="badge bg-{{ $p->color() }}">{{ $p->label() }}</span></td>
                                <td>
                                    <input type="number" name="response[{{ $p->value }}]" value="{{ $resp }}"
                                           min="1" max="10080" required
                                           class="form-control @error("response.{$p->value}") is-invalid @enderror">
                                    <div class="form-text">{{ intdiv($resp, 60) }} h {{ $resp % 60 }} m</div>
                                    @error("response.{$p->value}") <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </td>
                                <td>
                                    <input type="number" name="resolution[{{ $p->value }}]" value="{{ $reso }}"
                                           min="1" max="43200" required
                                           class="form-control @error("resolution.{$p->value}") is-invalid @enderror">
                                    <div class="form-text">{{ intdiv($reso, 60) }} h {{ $reso % 60 }} m</div>
                                    @error("resolution.{$p->value}") <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                               name="business[{{ $p->value }}]" value="1" id="business_{{ $p->value }}"
                                               @checked($business)>
                                        <label class="form-check-label" for="business_{{ $p->value }}">Yes</label>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Working hours</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label d-block">Working days</label>
                    @foreach ($dayNames as $number => $dayName)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="work_days[]" value="{{ $number }}"
                                   id="day_{{ $number }}" @checked(in_array($number, $chosenDays, true))>
                            <label class="form-check-label" for="day_{{ $number }}">{{ $dayName }}</label>
                        </div>
                    @endforeach
                    @error('work_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    @error('work_days.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label" for="work_start">Opens</label>
                        <input type="time" id="work_start" name="work_start" value="{{ old('work_start', $schedule['start_time']) }}"
                               class="form-control @error('work_start') is-invalid @enderror" required>
                        @error('work_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="work_end">Closes</label>
                        <input type="time" id="work_end" name="work_end" value="{{ old('work_end', $schedule['end_time']) }}"
                               class="form-control @error('work_end') is-invalid @enderror" required>
                        @error('work_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="form-text mt-2">Times are in the Asia/Kathmandu time zone.</div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary mb-4">Save</button>
    </form>

    <div class="card mb-4">
        <div class="card-header">Holidays (the clock does not run on these days)</div>
        <div class="card-body border-bottom">
            <form method="POST" action="{{ route('admin.sla.holidays.store') }}" class="row g-2">
                @csrf
                <div class="col-md-3">
                    <input type="date" name="date" value="{{ old('date') }}"
                           class="form-control @error('date') is-invalid @enderror" required>
                    @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <input type="text" name="name" value="{{ old('name') }}" maxlength="100" placeholder="Name, e.g. New Year"
                           class="form-control @error('name') is-invalid @enderror" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3 d-grid">
                    <button class="btn btn-outline-primary">Add holiday</button>
                </div>
            </form>
        </div>
        <ul class="list-group list-group-flush">
            @forelse ($holidays as $holiday)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span>{{ $holiday->date->format('D, d M Y') }} &middot; {{ $holiday->name }}</span>
                    <form method="POST" action="{{ route('admin.sla.holidays.destroy', $holiday) }}"
                          onsubmit="return confirm('Remove this holiday?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                </li>
            @empty
                <li class="list-group-item text-muted">No holidays added.</li>
            @endforelse
        </ul>
    </div>

    <p class="text-muted small">
        Changes apply to new tickets and to tickets whose priority is changed. To recount the deadlines of tickets that are already open,
        run <code>php artisan tickets:check-sla --recalculate</code>.
    </p>
</div>
@endsection