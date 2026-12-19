@php
    $contactItems = array_filter([
        ['bi-telephone', 'Phone', $helpDesk['help_phone'] ?? null],
        ['bi-envelope', 'Email', $helpDesk['help_email'] ?? null],
        ['bi-clock', 'Working hours', $helpDesk['help_hours'] ?? null],
        ['bi-geo-alt', 'Location', $helpDesk['help_location'] ?? null],
    ], fn ($item) => filled($item[2]));
@endphp

@if (count($contactItems) || filled($helpDesk['help_announcement'] ?? null))
    <div class="card mb-3 border-primary">
        <div class="card-body">
            @if (filled($helpDesk['help_announcement'] ?? null))
                <div class="alert alert-warning py-2 {{ count($contactItems) ? 'mb-3' : 'mb-0' }}">
                    <i class="bi bi-megaphone me-1"></i>{{ $helpDesk['help_announcement'] }}
                </div>
            @endif

            @if (count($contactItems))
                <div class="row g-3">
                    @foreach ($contactItems as [$icon, $label, $value])
                        <div class="col-sm-6 col-lg-3">
                            <div class="small text-muted"><i class="bi {{ $icon }} me-1"></i>{{ $label }}</div>
                            <div class="fw-semibold">{{ $value }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif