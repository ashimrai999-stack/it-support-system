@php $slaState = $ticket->slaState(); @endphp

@if ($slaState)
    @php
        [$slaLabel, $slaClass] = match ($slaState) {
            'met' => ['Met', 'bg-success'],
            'missed' => ['Missed', 'bg-dark'],
            'breached' => ['Breached', 'bg-danger'],
            'at_risk' => ['At risk', 'bg-warning text-dark'],
            'paused' => ['Paused', 'bg-waiting'],
            default => ['On track', 'bg-secondary'],
        };
    @endphp
    <span class="badge {{ $slaClass }}">{{ $slaLabel }}</span>
    @if ($ticket->escalated_at)
        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Escalated</span>
    @endif
@else
    <span class="text-muted">-</span>
@endif