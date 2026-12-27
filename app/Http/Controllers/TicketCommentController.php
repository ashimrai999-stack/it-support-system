<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;

class TicketCommentController extends Controller
{
    public function store(Request $request, Ticket $ticket)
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

        return back()->with('success', $internal ? 'Internal note added.' : 'Comment added.');
    }
}
