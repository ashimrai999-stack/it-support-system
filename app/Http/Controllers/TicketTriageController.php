<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Services\TicketTriageService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketTriageController extends Controller
{
    public function update(Request $request, Ticket $ticket, TicketTriageService $triage)
    {
        $this->authorize('triage', $ticket);

        $data = $request->validate([
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            // Active categories, or the one the ticket already has.
            'category_id' => [
                'required', 'integer',
                Rule::exists('categories', 'id')->where(
                    fn ($q) => $q->where('status', 'active')->orWhere('id', $ticket->category_id)
                ),
            ],
        ]);

        try {
            $changed = $triage->triage(
                $ticket,
                $request->user(),
                TicketPriority::from($data['priority']),
                (int) $data['category_id']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $changed ? 'Ticket updated.' : 'Nothing was changed.');
    }
}
