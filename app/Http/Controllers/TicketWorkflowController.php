<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketWorkflowService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketWorkflowController extends Controller
{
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
        $user = $request->user();

        // A technician who cannot claim is told the real reason, not always "just taken".
        if (! $user->can('claim', $ticket)) {
            return redirect()->route('technician.dashboard')->with('error', $this->whyNotClaimable($user, $ticket));
        }

        try {
            $workflow->claim($ticket, $user);
        } catch (DomainException $e) {
            return redirect()->route('technician.dashboard')->with('error', $e->getMessage());
        }

        return redirect()->route('tickets.show', $ticket)
            ->with('success', "You claimed {$ticket->ticket_number}.");
    }

    private function whyNotClaimable(User $user, Ticket $ticket): string
    {
        $active = [TicketStatus::Open, TicketStatus::Assigned, TicketStatus::InProgress];

        if (! in_array($ticket->status, $active, true)) {
            return "This ticket is {$ticket->status->label()} and can no longer be claimed.";
        }

        if ($ticket->assigned_to === $user->id) {
            return 'This ticket is already assigned to you.';
        }

        if ($ticket->assigned_to !== null) {
            return 'Sorry, this ticket was just taken by someone else.';
        }

        return 'You cannot claim this ticket.';
    }
}
