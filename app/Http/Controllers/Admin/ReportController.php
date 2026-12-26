<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        [$from, $to] = $this->range($request);
        

        return view('admin.reports.index', [
            'summary' => $reports->summary($from, $to),
            'charts' => $reports->charts($from, $to),
            'workload' => $reports->technicianWorkload($from, $to),
            'sla' => $reports->slaSummary($from, $to),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        $filename = 'tickets-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'Ticket', 'Title', 'Status', 'Priority', 'Category', 'Branch',
                'Requester', 'Assigned to', 'Created', 'Resolved', 'Closed',
            ]);

            Ticket::with(['category', 'branch', 'requester', 'assignee'])
                ->when($from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                ->when($to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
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

    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return [$data['from'] ?? null, $data['to'] ?? null];
    }

    // Stops spreadsheet formula injection: a cell starting with = + - @ would run as a formula in Excel.
    public function safe($value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
