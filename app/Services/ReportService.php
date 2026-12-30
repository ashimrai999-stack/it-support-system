<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

class ReportService
{
    private const STATUS_COLORS = [
        'open' => '#0d6efd',
        'assigned' => '#0dcaf0',
        'in_progress' => '#ffc107',
        'resolved' => '#198754',
        'closed' => '#6c757d',
        'cancelled' => '#212529',
                'waiting' => '#6f42c1',
    ];

    private const PRIORITY_COLORS = [
        'low' => '#6c757d',
        'medium' => '#0dcaf0',
        'high' => '#ffc107',
        'critical' => '#dc3545',
    ];

    // SLA numbers for the reports and the admin dashboard.
    public function slaSummary(?string $from = null, ?string $to = null, ?string $status = null): array
    {
        $finished = $this->base($from, $to, $status)
            ->whereIn('status', ['resolved', 'closed'])
            ->whereNotNull('resolution_due_at')
            ->whereNotNull('resolved_at')
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN sla_ever_breached = 0 AND resolved_at <= resolution_due_at THEN 1 ELSE 0 END) as met')
            ->first();

        $total = (int) ($finished->total ?? 0);
        $met = (int) ($finished->met ?? 0);

        $filters = function ($q) use ($from, $to, $status) {
            $q->when($from, fn ($w, $v) => $w->whereDate('created_at', '>=', $v))
                ->when($to, fn ($w, $v) => $w->whereDate('created_at', '<=', $v))
                ->when($status, fn ($w, $v) => $w->where('status', $v));
        };

        return [
            'finished' => $total,
            'met' => $met,
            'compliance' => $total > 0 ? round($met / $total * 100, 1) : null,
            'overdue' => Ticket::query()->slaOverdue()->tap($filters)->count(),
            'escalated' => Ticket::query()->whereNotNull('escalated_at')->tap($filters)->count(),
        ];
    }

    // Tickets matching the filters (dates and status are all optional).
    private function base(?string $from, ?string $to, ?string $status = null)
    {
        return DB::table('tickets')
            ->when($from, fn ($q, $v) => $q->whereDate('tickets.created_at', '>=', $v))
            ->when($to, fn ($q, $v) => $q->whereDate('tickets.created_at', '<=', $v))
            ->when($status, fn ($q, $v) => $q->where('tickets.status', $v));
    }

    // Numbers for the stat cards.
    public function summary(?string $from = null, ?string $to = null, ?string $status = null): array
    {
        $raw = $this->base($from, $to, $status)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = [];
        foreach (TicketStatus::cases() as $case) {
            $byStatus[$case->value] = (int) ($raw[$case->value] ?? 0);
        }

        $unassigned = $this->base($from, $to, $status)
            ->where('status', 'open')
            ->whereNull('assigned_to')
            ->count();

        $avgMinutes = $this->base($from, $to, $status)
            ->whereNotNull('resolved_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, resolved_at)) as avg_minutes')
            ->value('avg_minutes');

        return [
            'total' => array_sum($byStatus),
            'by_status' => $byStatus,
            'unassigned' => $unassigned,
            'avg_hours' => $avgMinutes !== null ? round($avgMinutes / 60, 1) : null,
        ];
    }

    // Data for the charts. $full = false gives only the three dashboard charts.
    public function charts(?string $from = null, ?string $to = null, bool $full = true, ?string $status = null): array
    {
        $charts = [
            'status' => $this->statusChart($from, $to, $status),
            'priority' => $this->priorityChart($from, $to, $status),
            'monthly' => $this->monthlyChart($status),
        ];

        if ($full) {
            $charts['category'] = $this->categoryChart($from, $to, $status);
            $charts['branch'] = $this->branchChart($from, $to, $status);
        }

        return $charts;
    }

    // One row per active technician.
    public function technicianWorkload(?string $from = null, ?string $to = null, ?string $status = null): array
    {
        $rows = DB::table('users')
            ->where('users.role', 'technician')
            ->where('users.status', 'active')
            ->leftJoin('tickets', function ($join) use ($from, $to, $status) {
                $join->on('tickets.assigned_to', '=', 'users.id');
                if ($from) {
                    $join->whereDate('tickets.created_at', '>=', $from);
                }
                if ($to) {
                    $join->whereDate('tickets.created_at', '<=', $to);
                }
                if ($status) {
                    $join->where('tickets.status', '=', $status);
                }
            })
            ->groupBy('users.id', 'users.name')
            ->orderBy('users.name')
            ->selectRaw("
                users.id,
                users.name,
                COUNT(tickets.id) as assigned_total,
                SUM(CASE WHEN tickets.status IN ('assigned', 'in_progress''waiting') THEN 1 ELSE 0 END) as active_now,
                COUNT(tickets.resolved_at) as resolved_total,
                AVG(TIMESTAMPDIFF(MINUTE, tickets.created_at, tickets.resolved_at)) as avg_minutes
            ")
            ->get();

        $minutes = DB::table('work_logs')
            ->when($from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($status, fn ($q, $v) => $q->whereIn(
                'ticket_id',
                DB::table('tickets')->select('id')->where('status', $v)
            ))
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(minutes_spent) as total_minutes')
            ->pluck('total_minutes', 'user_id');

        return $rows->map(fn ($r) => [
            'name' => $r->name,
            'assigned_total' => (int) $r->assigned_total,
            'active_now' => (int) $r->active_now,
            'resolved_total' => (int) $r->resolved_total,
            'avg_hours' => $r->avg_minutes !== null ? round($r->avg_minutes / 60, 1) : null,
            'logged_minutes' => (int) ($minutes[$r->id] ?? 0),
        ])->all();
    }

    private function statusChart(?string $from, ?string $to, ?string $status): array
    {
        $counts = $this->summary($from, $to, $status)['by_status'];

        $labels = $data = $colors = [];
        foreach (TicketStatus::cases() as $s) {
            $labels[] = $s->label();
            $data[] = $counts[$s->value];
            $colors[] = self::STATUS_COLORS[$s->value];
        }

        return compact('labels', 'data', 'colors');
    }

    private function priorityChart(?string $from, ?string $to, ?string $status): array
    {
        $raw = $this->base($from, $to, $status)
            ->selectRaw('priority, COUNT(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority');

        $labels = $data = $colors = [];
        foreach (TicketPriority::cases() as $p) {
            $labels[] = $p->label();
            $data[] = (int) ($raw[$p->value] ?? 0);
            $colors[] = self::PRIORITY_COLORS[$p->value];
        }

        return compact('labels', 'data', 'colors');
    }

    private function categoryChart(?string $from, ?string $to, ?string $status): array
    {
        $rows = $this->base($from, $to, $status)
            ->join('categories', 'categories.id', '=', 'tickets.category_id')
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->selectRaw('categories.name as label, COUNT(*) as total')
            ->get();

        return [
            'labels' => $rows->pluck('label')->all(),
            'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
            'colors' => '#0d6efd',
        ];
    }

    private function branchChart(?string $from, ?string $to, ?string $status): array
    {
        $rows = $this->base($from, $to, $status)
            ->leftJoin('branches', 'branches.id', '=', 'tickets.branch_id')
            ->groupBy('branches.name')
            ->orderByDesc('total')
            ->selectRaw("COALESCE(branches.name, 'No branch') as label, COUNT(*) as total")
            ->get();

        return [
            'labels' => $rows->pluck('label')->all(),
            'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
            'colors' => '#198754',
        ];
    }

    // Tickets created per month for the last 6 months (ignores the date filter).
    private function monthlyChart(?string $status = null): array
    {
        $start = now()->startOfMonth()->subMonths(5);

        $raw = $this->base(null, null, $status)
            ->where('created_at', '>=', $start)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $labels = $data = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $start->copy()->addMonths($i);
            $labels[] = $month->format('M Y');
            $data[] = (int) ($raw[$month->format('Y-m')] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data, 'colors' => '#0d6efd'];
    }
}
