<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(15),
        ]);
    }

    // Mark one notification as read, then open its ticket.
    public function read(Request $request, string $id)
    {
        // Looked up only inside THIS user's notifications, so nobody can read someone else's.
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $ticketId = $notification->data['ticket_id'] ?? null;

        return $ticketId
            ? redirect()->route('tickets.show', $ticketId)
            : back();
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }
}
