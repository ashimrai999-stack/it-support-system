<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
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
            ->when($filters['branch_id'] ?? null, fn ($q, $v) => $q->where('branch_id', $v));
    }
}