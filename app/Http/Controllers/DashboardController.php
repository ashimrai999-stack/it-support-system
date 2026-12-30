<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\WorkLog;
use App\Services\ReportService;

class DashboardController extends Controller
{
    public function admin(ReportService $reports)
    {
        // Resolved tickets waiting for the admin to review
        $toReview = Ticket::with(['requester', 'assignee', 'category'])
            ->where('status', TicketStatus::Resolved)
            ->latest('resolved_at')
            ->limit(10)
            ->get();

        // Open tickets that nobody has taken yet
        $unassigned = Ticket::with(['requester', 'category', 'branch'])
            ->where('status', TicketStatus::Open)
            ->whereNull('assigned_to')
            ->urgentFirst()
            ->limit(10)
            ->get();

        return view('dashboards.admin', [
            'toReview' => $toReview,
            'unassigned' => $unassigned,
            'summary' => $reports->summary(),
            'charts' => $reports->charts(null, null, false),
            'sla' => $reports->slaSummary(),
        ]);
    }

    public function technician()
    {
        $user = auth()->user();

        // Tickets assigned to me that are still being handled
        $assigned = Ticket::with(['category', 'requester'])
            ->where('assigned_to', $user->id)
            ->whereIn('status', [
                TicketStatus::Assigned,
                TicketStatus::InProgress,
                                TicketStatus::Waiting,

            ])
            ->urgentFirst()
            ->get();

        // Open tickets nobody has taken yet
        $available = Ticket::with(['category', 'requester', 'branch'])
            ->where('status', TicketStatus::Open)
            ->whereNull('assigned_to')
            ->urgentFirst()
            ->limit(20)
            ->get();

        $stats = [
            'active' => $assigned->count(),
            'resolved' => Ticket::where('assigned_to', $user->id)
                ->whereNotNull('resolved_at')
                ->count(),

            'minutes_month' => (int) WorkLog::where('user_id', $user->id)
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('minutes_spent'),
        ];

        return view('dashboards.technician', compact(
            'assigned',
            'available',
            'stats'
        ));
    }

    public function requester()
    {
        $user = auth()->user();

        $counts = Ticket::where('requester_id', $user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'total' => (int) $counts->sum(),

            'active' => (int) (
                ($counts['open'] ?? 0) +
                ($counts['assigned'] ?? 0) +
                ($counts['in_progress'] ?? 0)
            ),

            'resolved' => (int) ($counts['resolved'] ?? 0),
            'closed' => (int) ($counts['closed'] ?? 0),
        ];

        return view('dashboards.requester', compact('stats'));
    }
}
