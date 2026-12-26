<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketWorkflowService;
use DomainException;
use Illuminate\Http\Request;

class TicketReviewController extends Controller
{
    public function close(Request $request, Ticket $ticket, TicketWorkflowService $workflow)
    {
        $this->authorize('close', $ticket);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $workflow->close($ticket, $request->user(), $data['note'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ticket {$ticket->ticket_number} closed.");
    }

    public function reopen(Request $request, Ticket $ticket, TicketWorkflowService $workflow)
    {
        $this->authorize('reopen', $ticket);

        $data = $request->validate([
            'reopen_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $workflow->reopen($ticket, $request->user(), $data['reopen_reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ticket {$ticket->ticket_number} reopened.");
    }

    public function cancel(Request $request, Ticket $ticket, TicketWorkflowService $workflow)
    {
        $this->authorize('cancel', $ticket);

        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $workflow->cancel($ticket, $request->user(), $data['cancel_reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ticket {$ticket->ticket_number} cancelled.");
    }
}
