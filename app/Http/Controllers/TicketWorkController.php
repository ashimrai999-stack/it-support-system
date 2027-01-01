<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketWorkflowService;
use DomainException;
use Illuminate\Http\Request;

class TicketWorkController extends Controller
{
    public function start(Request $request, Ticket $ticket, TicketWorkflowService $workflow)
    {
        $this->authorize('start', $ticket);

        try {
            $workflow->start($ticket, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Work started. You can now add work logs.');
    }

    public function storeWorkLog(Request $request, Ticket $ticket)
    {
        $this->authorize('logWork', $ticket);

        $data = $request->validate([
            'description' => ['required', 'string', 'max:1000'],
            'minutes_spent' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        $ticket->workLogs()->create($data + ['user_id' => $request->user()->id]);

        return back()->with('success', 'Work log added.');
    }

    public function resolve(Request $request, Ticket $ticket, TicketWorkflowService $workflow)
    {
        $this->authorize('resolve', $ticket);

        $data = $request->validate([
            'resolution_notes' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        try {
            $workflow->resolve($ticket, $request->user(), $data['resolution_notes']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Ticket {$ticket->ticket_number} marked as resolved.");
    }

    public function pause(Request $request, Ticket $ticket, TicketWorkflowService $workflow)
    {
        $this->authorize('pause', $ticket);

        $data = $request->validate([
            'pause_reason' => ['required', 'string', 'min:5', 'max:300'],
        ]);

        try {
            $workflow->pause($ticket, $request->user(), $data['pause_reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'The SLA clock is paused until the requester replies.');
    }

    public function resume(Request $request, Ticket $ticket, TicketWorkflowService $workflow)
    {
        $this->authorize('resume', $ticket);

        try {
            $workflow->resume($ticket, $request->user(), "Work resumed by {$request->user()->name}");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Work resumed. The SLA clock is running again.');
    }
}
