<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\TicketWorkflowService;
use DomainException;
use Illuminate\Http\Request;

class TicketCommentController extends Controller
{
    public function store(Request $request, Ticket $ticket, TicketWorkflowService $workflow)
    {
        $this->authorize('comment', $ticket);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        // Requesters can never create internal notes, whatever they send.
        $internal = ! $request->user()->isRequester() && $request->boolean('is_internal');

        $ticket->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'is_internal' => $internal,
        ]);

        // The first public reply from staff counts as the "first response" for the SLA.
        if (! $internal && ! $request->user()->isRequester() && $ticket->first_response_at === null) {
            $ticket->forceFill(['first_response_at' => now()])->saveQuietly();
        }

        // The requester answers a ticket that was waiting for them: the SLA clock starts again.
        if ($request->user()->isRequester() && $ticket->status === TicketStatus::Waiting) {
            try {
                $workflow->resume($ticket, $request->user(), 'Requester replied, work resumed');
            } catch (DomainException) {
                // Someone resumed it a moment ago. Nothing to do.
            }
        }

        return back()->with('success', $internal ? 'Internal note added.' : 'Comment added.');
    }
}
