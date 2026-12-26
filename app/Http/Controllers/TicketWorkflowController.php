<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketWorkflowService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketWorkflowController extends Controller
{
    private const TAKEN = 'Sorry, this ticket was just taken by someone else.';

    public function assign(Request $request, Ticket $ticket, TicketWorkflowService $workflow)
    {
        $this->authorize('assign', $ticket);

        $data = $request->validate([
            'technician_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', 'technician')->where('status', 'active'),
            ],
        ]);

        $technician = User::findOrFail($data['technician_id']);

        try {
            $workflow->assign($ticket, $technician, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ticket {$ticket->ticket_number} assigned to {$technician->name}.");
    }

    public function claim(Request $request, Ticket $ticket, TicketWorkflowService $workflow)
    {
        // A technician who loses the race sees a friendly message, not a bare 403 page.
        if (! $request->user()->can('claim', $ticket)) {
            return redirect()->route('technician.dashboard')->with('error', self::TAKEN);
        }

        try {
            $workflow->claim($ticket, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('technician.dashboard')->with('error', $e->getMessage());
        }

        return redirect()->route('tickets.show', $ticket)
            ->with('success', "You claimed {$ticket->ticket_number}.");
    }
}
