<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        [$from, $to, $status] = $this->filters($request);

        return view('admin.reports.index', [
            'summary' => $reports->summary($from, $to, $status),
            'charts' => $reports->charts($from, $to, true, $status),
            'workload' => $reports->technicianWorkload($from, $to, $status),
            'sla' => $reports->slaSummary($from, $to, $status),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to, $status] = $this->filters($request);

        // The file name shows which status was downloaded, e.g. tickets-closed-....csv
        $filename = 'tickets-'.($status ? $status.'-' : '').now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($from, $to, $status) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'Ticket', 'Title', 'Status', 'Priority', 'Category', 'Branch',
                'Requester', 'Assigned to', 'Created', 'Resolved', 'Closed',
            ]);

            Ticket::with(['category', 'branch', 'requester', 'assignee'])
                ->when($from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                ->when($to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
                ->when($status, fn ($q, $v) => $q->where('status', $v))
                ->orderBy('id')
                ->chunk(200, function ($tickets) use ($out) {
                    foreach ($tickets as $t) {
                        fputcsv($out, array_map([$this, 'safe'], [
                            $t->ticket_number,
                            $t->title,
                            $t->status->label(),
                            $t->priority->label(),
                            $t->category->name ?? '',
                            $t->branch->name ?? '',
                            $t->requester->name ?? '',
                            $t->assignee->name ?? '',
                            $t->created_at?->format('Y-m-d H:i'),
                            $t->resolved_at?->format('Y-m-d H:i'),
                            $t->closed_at?->format('Y-m-d H:i'),
                        ]));
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
        ]);

        return [$data['from'] ?? null, $data['to'] ?? null, $data['status'] ?? null];
    }

    // Stops spreadsheet formula injection: a cell starting with = + - @ would run as a formula in Excel.
    public function safe($value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
