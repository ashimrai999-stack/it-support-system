<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Services\SlaClock;
use App\Services\SlaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_number',
        'requester_id',
        'is_guest',
        'guest_name',
        'guest_email',
        'guest_ip',
        'branch_id',
        'contact_phone',
        'category_id',
        'assigned_to',
        'title',
        'description',
        'priority',
        'status',
        'started_at',
        'resolved_at',
        'closed_at',
        'cancelled_at',
        'resolution_notes',
        'cancellation_reason',
        'response_due_at',
        'resolution_due_at',
        'first_response_at',
        'sla_warned_at',
        'sla_breached_at',
        'escalated_at',
        'requested_priority',
        'triaged_at',
        'sla_ever_breached',
        'sla_started_at',
        'sla_paused_at',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'is_guest' => 'boolean',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'first_response_at' => 'datetime',
            'sla_warned_at' => 'datetime',
            'sla_breached_at' => 'datetime',
            'escalated_at' => 'datetime',
            'requested_priority' => TicketPriority::class,
            'triaged_at' => 'datetime',
            'sla_ever_breached' => 'boolean',
            'sla_started_at' => 'datetime',
            'sla_paused_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->latest('id');
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class)->latest('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->latest('id');
    }

    // The phone number reduced to digits and "+", ready for a tap-to-call link.
    public function getCallNumberAttribute(): ?string
    {
        return $this->contact_phone
            ? preg_replace('/[^\d+]/', '', $this->contact_phone)
            : null;
    }

    // The person who really raised the ticket: the visitor's own name for a guest ticket,
    // otherwise the account name. (Guest tickets belong to a hidden "Guest Requester" account.)
    public function getRequesterNameAttribute(): string
    {
        if ($this->is_guest && filled($this->guest_name)) {
            return $this->guest_name;
        }

        return $this->requester?->name ?? '-';
    }

    public function getRequesterEmailAttribute(): ?string
    {
        if ($this->is_guest && filled($this->guest_email)) {
            return $this->guest_email;
        }

        return $this->requester?->email;
    }

    protected static function booted(): void
    {
        // Every new ticket gets its SLA due dates from the policy of its priority.
        static::creating(function (Ticket $ticket) {
            app(SlaService::class)->applyDueDates($ticket);
        });
    }

    // Active tickets that are past a due time, or that already have a recorded breach.
    public function scopeSlaOverdue(Builder $query): Builder
    {
        $now = now();

        return $query
            ->whereIn('status', SlaService::ACTIVE)
            ->whereNotNull('resolution_due_at')
            ->where(function ($q) use ($now) {
                $q->whereNotNull('sla_breached_at')
                    ->orWhere('resolution_due_at', '<', $now)
                    ->orWhere(function ($w) use ($now) {
                        $w->whereNull('first_response_at')->where('response_due_at', '<', $now);
                    });
            });
    }

    // null (no SLA), met, missed, paused, breached, at_risk or on_track
    public function slaState(): ?string
    {
        if ($this->resolution_due_at === null || $this->status === TicketStatus::Cancelled) {
            return null;
        }

        if (in_array($this->status, [TicketStatus::Resolved, TicketStatus::Closed], true)) {
            $finished = $this->resolved_at ?? $this->closed_at;

            if ($finished === null) {
                return null;
            }

            // A breach is never erased: once a target was missed, the ticket stays "missed".
            if ($this->sla_ever_breached) {
                return 'missed';
            }

            return $finished->lte($this->resolution_due_at) ? 'met' : 'missed';
        }

        // The clock is stopped while the ticket waits for the requester.
        if ($this->status === TicketStatus::Waiting) {
            return 'paused';
        }

        // A recorded breach is sticky, even if the deadline was moved later.
        if ($this->sla_breached_at !== null) {
            return 'breached';
        }

        $now = now();

        $responseMissed = $this->first_response_at === null
            && $this->response_due_at !== null
            && $now->gt($this->response_due_at);

        if ($now->gt($this->resolution_due_at) || $responseMissed) {
            return 'breached';
        }

        $start = $this->sla_started_at ?? $this->created_at;

        if ($start !== null) {
            $business = app(SlaClock::class)->isBusinessFor($this->priority);

            if ($this->usedShare($start, $this->resolution_due_at, $now, $business) >= SlaService::WARN_AT) {
                return 'at_risk';
            }

            if ($this->first_response_at === null && $this->response_due_at !== null
                && $this->usedShare($start, $this->response_due_at, $now, $business) >= SlaService::WARN_AT) {
                return 'at_risk';
            }
        }

        return 'on_track';
    }

    // How much of the target time has been used, as a whole percent (working time for working-hours priorities).
    public function slaUsedPercent(): ?int
    {
        $start = $this->sla_started_at ?? $this->created_at;

        if ($this->resolution_due_at === null || $start === null) {
            return null;
        }

        $business = app(SlaClock::class)->isBusinessFor($this->priority);
        $share = $this->usedShare($start, $this->resolution_due_at, now(), $business);

        if ($this->first_response_at === null && $this->response_due_at !== null) {
            $share = max($share, $this->usedShare($start, $this->response_due_at, now(), $business));
        }

        return (int) round(min($share, 9.99) * 100);
    }

    // The requester asked for a priority that staff have not confirmed yet.
    public function needsTriage(): bool
    {
        return $this->requested_priority !== null
            && $this->triaged_at === null
            && in_array($this->status->value, SlaService::ACTIVE, true);
    }

    private function usedShare($start, $due, $now, bool $business = false): float
    {
        $clock = app(SlaClock::class);
        $window = $clock->secondsBetween($start, $due, $business);

        return $window > 0 ? $clock->secondsBetween($start, $now, $business) / $window : 1.0;
    }

    // Search and filters used by the ticket list
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['priority'] ?? null, fn ($q, $v) => $q->where('priority', $v))
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['branch_id'] ?? null, fn ($q, $v) => $q->where('branch_id', $v))
            ->when(($filters['sla'] ?? null) === 'overdue', fn ($q) => $q->slaOverdue());
    }

    // Queues: unfinished tickets first, then waiting ones, then finished ones.
    // Inside each group: escalated first, then by priority and deadline.
    public function scopeUrgentFirst(Builder $query): Builder
    {
        return $query
            ->orderByRaw("CASE WHEN status IN ('open', 'assigned', 'in_progress') THEN 0 WHEN status = 'waiting' THEN 1 ELSE 2 END")
            ->orderByRaw('CASE WHEN escalated_at IS NULL THEN 1 ELSE 0 END')
            ->orderByRaw("FIELD(priority, 'critical', 'high', 'medium', 'low')")
            ->orderByRaw('CASE WHEN resolution_due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('resolution_due_at')
            ->orderByDesc('id');
    }
}
