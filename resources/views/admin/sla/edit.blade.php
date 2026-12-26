@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 800px;">
    <h3 class="mb-3"><i class="bi bi-stopwatch me-2"></i>SLA targets</h3>

    <div class="alert alert-info small">
        An SLA sets how fast a ticket must get its <strong>first response</strong> and how fast it must be
        <strong>resolved</strong>, depending on its priority. Time is counted in calendar minutes (nights and weekends
        count). New tickets get their deadlines from these numbers.
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.sla.update') }}">
                @csrf
                @method('PUT')

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Priority</th>
                                <th>First response within (minutes)</th>
                                <th>Resolve within (minutes)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (\App\Enums\TicketPriority::cases() as $p)
                                @php
                                    $policy = $policies[$p->value] ?? null;
                                    $resp = (int) old("response.{$p->value}", $policy?->response_minutes);
                                    $reso = (int) old("resolution.{$p->value}", $policy?->resolution_minutes);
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
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="btn btn-primary">Save</button>
            </form>
        </div>
    </div>
</div>
@endsection