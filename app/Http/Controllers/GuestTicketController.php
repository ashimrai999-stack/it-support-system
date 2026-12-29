<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\GuestRequester;
use App\Services\TicketImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GuestTicketController extends Controller
{
    // One device (network address) may raise this many tickets in any 24 hours.
    public const DAILY_LIMIT = 10;

    public function store(Request $request, GuestRequester $guest, TicketImageService $images)
    {
        // Bots fill the hidden "website" field. Pretend nothing happened.
        if (filled($request->input('website'))) {
            return redirect()->route('login');
        }

        $ip = (string) $request->ip();

        // Quick check first, so a blocked visitor sees the message straight away.
        if ($this->usedInLastDay($ip) >= self::DAILY_LIMIT) {
            return $this->limitReached();
        }

        // Errors go into their own bag, so they never mix with the sign-in form's errors.
        $data = $request->validateWithBag('guestTicket', [
            'guest_name' => ['required', 'string', 'min:2', 'max:100'],
            'guest_email' => ['required', 'email', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('status', 'active')],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('status', 'active')],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
        ] + TicketImageService::RULES, [
            'contact_phone.regex' => 'Enter a valid phone number (digits, spaces and dashes; a leading + is allowed).',
        ] + TicketImageService::MESSAGES);

        $account = $guest->user();
        $name = trim($data['guest_name']);

        $ticket = DB::transaction(function () use ($data, $account, $name, $ip) {
            // Lock the hidden account's row, so two requests at the same moment
            // cannot both slip under the limit.
            User::whereKey($account->id)->lockForUpdate()->first();

            if ($this->usedInLastDay($ip) >= self::DAILY_LIMIT) {
                return null;
            }

            $ticket = Ticket::create([
                'requester_id' => $account->id,
                'is_guest' => true,
                'guest_name' => $name,
                'guest_email' => strtolower(trim($data['guest_email'])),
                'guest_ip' => $ip,
                'branch_id' => $data['branch_id'],
                'contact_phone' => trim($data['contact_phone']),
                'category_id' => $data['category_id'],


                'priority' => TicketPriority::from($data['priority'])->forRequester()->value,
                'requested_priority' => $data['priority'],

                'title' => trim($data['title']),
                'description' => $data['description'],
                'status' => TicketStatus::Open,
            ]);

            // Ticket number needs the id, so it is set right after the insert.
            $ticket->update([
                'ticket_number' => sprintf('IT-%s-%05d', now()->year, $ticket->id),
            ]);

            $ticket->histories()->create([
                'from_status' => null,
                'to_status' => TicketStatus::Open,
                'changed_by' => $account->id,
                'note' => "Ticket created by guest {$name}",
            ]);

            return $ticket;
        });

        if ($ticket === null) {
            return $this->limitReached();
        }

        $images->save($ticket, $request->file('images', []), $account->id);

        return redirect()->route('login')->with('guest_ticket', $ticket->ticket_number);
    }

    // Only tickets that were really created count, so form mistakes never use up the limit.
    private function usedInLastDay(string $ip): int
    {
        return Ticket::where('is_guest', true)
            ->where('guest_ip', $ip)
            ->where('created_at', '>=', now()->subDay())
            ->count();
    }

    private function limitReached()
    {
        return redirect()->route('login')->with('guest_limit', true);
    }
}
