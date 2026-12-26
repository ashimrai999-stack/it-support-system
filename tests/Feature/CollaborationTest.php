<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CollaborationTest extends TestCase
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

    private function assignedTicket(): Ticket
    {
        return $this->makeTicket($this->requester, [
            'status' => TicketStatus::InProgress,
            'assigned_to' => $this->tech->id,
        ]);
    }

    public function test_a_requester_can_comment_but_never_creates_an_internal_note(): void
    {
        $ticket = $this->assignedTicket();

        $this->actingAs($this->requester)
            ->post(route('tickets.comments.store', $ticket), ['body' => 'Please hurry', 'is_internal' => 1])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('comments', [
            'ticket_id' => $ticket->id,
            'user_id' => $this->requester->id,
            'is_internal' => false,
        ]);
    }

    public function test_internal_notes_are_hidden_from_the_requester(): void
    {
        $ticket = $this->assignedTicket();

        $this->actingAs($this->tech)->post(route('tickets.comments.store', $ticket), [
            'body' => 'Secret staff note about the budget',
            'is_internal' => 1,
        ]);
        $this->post(route('tickets.comments.store', $ticket), ['body' => 'Public update for the user']);

        $this->actingAs($this->requester)->get(route('tickets.show', $ticket))
            ->assertSee('Public update for the user')
            ->assertDontSee('Secret staff note about the budget');

        $this->actingAs($this->tech)->get(route('tickets.show', $ticket))
            ->assertSee('Secret staff note about the budget');
        $this->actingAs($this->admin)->get(route('tickets.show', $ticket))
            ->assertSee('Secret staff note about the budget');
    }

    public function test_only_people_on_the_ticket_can_comment_and_not_after_it_is_closed(): void
    {
        $ticket = $this->assignedTicket();
        $closed = $this->makeTicket($this->requester, ['status' => TicketStatus::Closed]);

        $strangerTech = $this->makeUser(Role::Technician);
        $strangerRequester = $this->makeUser(Role::Requester);

        $this->actingAs($strangerTech)->post(route('tickets.comments.store', $ticket), ['body' => 'Hi'])->assertForbidden();
        $this->actingAs($strangerRequester)->post(route('tickets.comments.store', $ticket), ['body' => 'Hi'])->assertForbidden();
        $this->actingAs($this->requester)->post(route('tickets.comments.store', $closed), ['body' => 'Hi'])->assertForbidden();
        $this->actingAs($this->admin)->post(route('tickets.comments.store', $closed), ['body' => 'Hi'])->assertForbidden();
    }

    public function test_a_safe_file_can_be_uploaded(): void
    {
        Storage::fake('local');
        $ticket = $this->assignedTicket();

        $this->actingAs($this->requester)->post(route('tickets.attachments.store', $ticket), [
            'file' => UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $attachment = Attachment::firstOrFail();
        $this->assertSame('report.pdf', $attachment->original_name);
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_dangerous_or_huge_files_are_rejected(): void
    {
        Storage::fake('local');
        $ticket = $this->assignedTicket();

        $this->actingAs($this->requester);

        $this->post(route('tickets.attachments.store', $ticket), [
            'file' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('file');

        $this->post(route('tickets.attachments.store', $ticket), [
            'file' => UploadedFile::fake()->create('huge.pdf', 6000, 'application/pdf'),
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Attachment::count());
    }

    public function test_only_people_who_can_view_the_ticket_can_download_its_files(): void
    {
        Storage::fake('local');
        $ticket = $this->assignedTicket();

        Storage::disk('local')->put("tickets/{$ticket->id}/note.txt", 'hello');
        $attachment = Attachment::create([
            'ticket_id' => $ticket->id,
            'uploaded_by' => $this->requester->id,
            'original_name' => 'note.txt',
            'path' => "tickets/{$ticket->id}/note.txt",
            'mime_type' => 'text/plain',
            'size' => 5,
        ]);

        $this->actingAs($this->requester)->get(route('attachments.download', $attachment))->assertOk();
        $this->actingAs($this->tech)->get(route('attachments.download', $attachment))->assertOk();
        $this->actingAs($this->makeUser(Role::Requester))
            ->get(route('attachments.download', $attachment))->assertForbidden();
    }
}
