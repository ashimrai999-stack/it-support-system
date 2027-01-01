<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Waiting = 'waiting';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Assigned => 'Assigned',
            self::InProgress => 'In Progress',
            self::Waiting => 'Waiting for requester',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
            self::Cancelled => 'Cancelled',
        };
    }

    // Bootstrap colour name used for the badge ("waiting" is defined in custom.css)
    public function color(): string
    {
        return match ($this) {
            self::Open => 'primary',
            self::Assigned => 'info',
            self::InProgress => 'warning',
            self::Waiting => 'waiting',
            self::Resolved => 'success',
            self::Closed => 'secondary',
            self::Cancelled => 'dark',
        };
    }

    // The state machine: which statuses can this one move to?
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::Assigned, self::Cancelled],
            self::Assigned => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Assigned, self::Waiting, self::Resolved, self::Cancelled],
            self::Waiting => [self::InProgress, self::Cancelled],
            self::Resolved => [self::Closed, self::InProgress],
            self::Closed => [self::Assigned],
            self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }
}
