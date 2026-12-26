<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class TicketTriageService
{
    // Staff change the priority and/or category. Returns false when nothing changed.
    public function triage(Ticket $ticket, User $actor, TicketPriority $priority, int $categoryId): bool
    {
        return DB::transaction(function () use ($ticket, $actor, $priority, $categoryId) {
            $locked = Ticket::with('category')->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status->value, SlaService::ACTIVE, true)) {
                throw new DomainException('A finished ticket cannot be re-triaged.');
            }

            $changes = [];
            $notes = [];

            if ($locked->priority !== $priority) {
                $notes[] = "priority {$locked->priority->label()} → {$priority->label()}";
                $changes['priority'] = $priority;
            }

            if ((int) $locked->category_id !== $categoryId) {
                $new = Category::findOrFail($categoryId);
                $notes[] = "category {$locked->category->name} → {$new->name}";
                $changes['category_id'] = $categoryId;
            }

            if ($changes === []) {
                return false;
            }

            $locked->fill($changes);

            if (isset($changes['priority'])) {
                // New priority, new deadlines (counted from when the ticket was created).
                app(SlaService::class)->applyDueDates($locked, force: true);
                $locked->sla_warned_at = null;
                $locked->sla_breached_at = null;
            }

            $locked->save();

            $locked->histories()->create([
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'changed_by' => $actor->id,
                'note' => "Re-triaged by {$actor->name}: " . implode(', ', $notes),
            ]);

            return true;
        });
    }
}