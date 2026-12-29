<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Only plain text values are accepted as filters.
        $filters = array_filter(
            $request->only(['search', 'status', 'priority', 'category_id', 'branch_id', 'sla']),
            'is_string'
        );

        // A status that does not exist is ignored (the list simply shows every status).
        if (isset($filters['status']) && TicketStatus::tryFrom($filters['status']) === null) {
            unset($filters['status']);
        }

        $tickets = Ticket::with(['requester.branch', 'category', 'branch', 'assignee.branch'])
            ->when($user->isRequester(), fn ($q) => $q->where('requester_id', $user->id))
            ->filter($filters)
            ->urgentFirst()
            ->paginate(10)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'categories' => Category::orderBy('name')->get(),
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('tickets.create', [
            'categories' => Category::where('status', 'active')->orderBy('name')->get(),
            'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, TicketImageService $images)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('status', 'active')],
            'contact_phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('status', 'active')],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
        ] + TicketImageService::RULES, [
            'contact_phone.regex' => 'Enter a valid phone number (digits, spaces and dashes; a leading + is allowed).',
        ] + TicketImageService::MESSAGES);

        // The pictures are not columns of the tickets table.
        unset($data['images']);

        $data['contact_phone'] = trim($data['contact_phone']);

        // The requester only asks for an urgency. Critical is handled as High until staff confirm it.
        $requested = TicketPriority::from($data['priority']);
        $data['requested_priority'] = $requested->value;
        $data['priority'] = $requested->forRequester()->value;


        $ticket = DB::transaction(function () use ($data, $request) {
            $ticket = Ticket::create($data + [
                'requester_id' => $request->user()->id,
                'status' => TicketStatus::Open,
            ]);

            // Ticket number needs the id, so it is set right after the insert.
            $ticket->update([
                'ticket_number' => sprintf('IT-%s-%05d', now()->year, $ticket->id),
            ]);

            // First line of the ticket's history.
            $ticket->histories()->create([
                'from_status' => null,
                'to_status' => TicketStatus::Open,
                'changed_by' => $request->user()->id,
                'note' => 'Ticket created',
            ]);

            return $ticket;
        });

        $images->save($ticket, $request->file('images', []), $request->user()->id);

        return redirect()->route('tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} created.");
    }

    public function show(Request $request, Ticket $ticket)
    {
        $this->authorize('view', $ticket);

        $user = $request->user();

        $ticket->load([
            'requester.branch', 'category', 'branch', 'assignee.branch',
            'histories.changedBy', 'workLogs.user', 'attachments.uploader',
        ]);

        // Requesters must never see internal notes.
        $comments = $ticket->comments()
            ->with('user')
            ->when($user->isRequester(), fn ($q) => $q->where('is_internal', false))
            ->oldest()
            ->get();

        // Only the admin needs the list of technicians (for the assign form).
        $technicians = $user->isAdmin()
            ? User::with('branch')->where('role', 'technician')->where('status', 'active')->orderBy('name')->get()
            : collect();

        // The activity timeline is for staff only.
        $activity = $user->isRequester()
            ? collect()
            : AuditLog::with('user')->where('ticket_id', $ticket->id)->latest('id')->limit(50)->get();

        $categories = Category::where('status', 'active')->orderBy('name')->get();

        return view('tickets.show', compact('ticket', 'comments', 'technicians', 'activity', 'categories'));

    }
}
