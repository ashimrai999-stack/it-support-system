<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Mail\TicketAssignedMail;
use App\Mail\TicketClosedMail;
use App\Mail\TicketCreatedMail;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $tech;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(Role::Admin);
        $this->tech = $this->makeUser(Role::Technician);
        $this->requester = $this->makeUser(Role::Requester);
    }

    private function ticketForm(Category $category): array
    {
        return [
            'title' => 'WiFi is down',
            'description' => 'There is no WiFi on the second floor.',
            'category_id' => $category->id,
            'priority' => 'high',
            'branch_id' => $this->branch()->id,
            'contact_phone' => '9800000000',
        ];
    }

    public function test_creating_a_ticket_sends_a_confirmation_to_the_requester_only(): void
    {
        Mail::fake();
        $category = Category::create(['name' => 'Network', 'status' => 'active']);

        $this->actingAs($this->requester)
            ->post(route('tickets.store'), $this->ticketForm($category))
            ->assertRedirect();

        Mail::assertSent(TicketCreatedMail::class, 1);
        Mail::assertSent(TicketCreatedMail::class, function ($mail) {
            $mail->assertSeeInHtml('WiFi is down');
            $mail->assertSeeInHtml('High');

            return $mail->hasTo($this->requester->email);
        });
        Mail::assertNotSent(TicketAssignedMail::class);
    }

    public function test_assigning_emails_the_technician_with_the_branch_and_description(): void
    {
        Mail::fake();
        $branch = Branch::create(['name' => 'Dharan Branch', 'code' => 'DHR', 'status' => 'active']);
        $requester = $this->makeUser(Role::Requester, ['branch_id' => $branch->id]);
        $ticket = $this->makeTicket($requester, [
            'description' => 'The server room AC is leaking water.',
            'contact_phone' => '9800000000',
        ]);

        $this->actingAs($this->admin)
            ->post(route('tickets.assign', $ticket), ['technician_id' => $this->tech->id])
            ->assertSessionHas('success');

        Mail::assertSent(TicketAssignedMail::class, 1);
        Mail::assertSent(TicketAssignedMail::class, function ($mail) use ($ticket, $requester) {
            $mail->assertSeeInHtml($ticket->ticket_number);
            $mail->assertSeeInHtml('Dharan Branch');
            $mail->assertSeeInHtml('DHR');
            $mail->assertSeeInHtml('The server room AC is leaking water.');
            $mail->assertSeeInHtml('9800000000');

            return $mail->hasTo($this->tech->email) && ! $mail->hasTo($requester->email);
        });
    }

    public function test_a_technician_claiming_a_ticket_sends_no_email(): void
    {
        Mail::fake();
        $ticket = $this->makeTicket($this->requester);

        $this->actingAs($this->tech)->post(route('tickets.claim', $ticket));

        Mail::assertNothingSent();
    }

    public function test_reassigning_emails_only_the_new_technician(): void
    {
        Mail::fake();
        $second = $this->makeUser(Role::Technician);
        $ticket = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Assigned,
            'assigned_to' => $this->tech->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('tickets.assign', $ticket), ['technician_id' => $second->id]);

        Mail::assertSent(TicketAssignedMail::class, 1);
        Mail::assertSent(TicketAssignedMail::class, fn ($m) => $m->hasTo($second->email));
        Mail::assertNotSent(TicketAssignedMail::class, fn ($m) => $m->hasTo($this->tech->email));
    }

    public function test_closing_emails_the_requester_and_the_technician_but_not_the_admin(): void
    {
        Mail::fake();
        $ticket = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Resolved,
            'assigned_to' => $this->tech->id,
            'resolved_at' => now(),
            'resolution_notes' => 'Replaced the faulty cable.',
        ]);

        $this->actingAs($this->admin)
            ->post(route('tickets.close', $ticket))
            ->assertSessionHas('success');

        Mail::assertSent(TicketClosedMail::class, 2);
        Mail::assertSent(TicketClosedMail::class, fn ($m) => $m->hasTo($this->requester->email));
        Mail::assertSent(TicketClosedMail::class, fn ($m) => $m->hasTo($this->tech->email));
        Mail::assertNotSent(TicketClosedMail::class, fn ($m) => $m->hasTo($this->admin->email));
    }

    public function test_inactive_users_never_get_email(): void
    {
        Mail::fake();
        $inactiveTech = $this->makeUser(Role::Technician, ['status' => 'inactive']);
        $ticket = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Resolved,
            'assigned_to' => $inactiveTech->id,
        ]);

        $this->actingAs($this->admin)->post(route('tickets.close', $ticket));

        Mail::assertSent(TicketClosedMail::class, 1);
        Mail::assertNotSent(TicketClosedMail::class, fn ($m) => $m->hasTo($inactiveTech->email));
    }

    public function test_ticket_text_is_escaped_inside_emails(): void
    {
        Mail::fake();
        $ticket = $this->makeTicket($this->requester, ['description' => '<script>alert(1)</script>']);

        $this->actingAs($this->admin)
            ->post(route('tickets.assign', $ticket), ['technician_id' => $this->tech->id]);

        Mail::assertSent(TicketAssignedMail::class, function ($mail) {
            $mail->assertSeeInHtml('<script>alert(1)</script>');
            $mail->assertDontSeeInHtml('<script>alert(1)</script>', false);

            return true;
        });
    }

    public function test_a_broken_mail_server_never_breaks_ticket_actions(): void
    {
        // Point the mailer at a port where nothing is listening, so every send fails.
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.timeout' => 2,
        ]);

        $category = Category::create(['name' => 'Network', 'status' => 'active']);

        $this->actingAs($this->requester)
            ->post(route('tickets.store'), $this->ticketForm($category))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(1, Ticket::count());

        $ticket = Ticket::firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('tickets.assign', $ticket), ['technician_id' => $this->tech->id])
            ->assertSessionHas('success');

        $this->assertEquals($this->tech->id, $ticket->fresh()->assigned_to);
    }
}
