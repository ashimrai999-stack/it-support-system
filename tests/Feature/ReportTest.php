<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_summary_counts_are_correct(): void
    {
        $requester = $this->makeUser(Role::Requester);
        $tech = $this->makeUser(Role::Technician);

        $this->makeTicket($requester);
        $this->makeTicket($requester);
        $this->makeTicket($requester, ['status' => TicketStatus::Closed, 'assigned_to' => $tech->id]);

        $summary = app(ReportService::class)->summary();

        $this->assertEquals(3, $summary['total']);
        $this->assertEquals(2, $summary['by_status']['open']);
        $this->assertEquals(1, $summary['by_status']['closed']);
        $this->assertEquals(2, $summary['unassigned']);
        $this->assertNull($summary['avg_hours']);
    }

    public function test_the_average_resolution_time_is_calculated(): void
    {
        $ticket = $this->makeTicket($this->makeUser(Role::Requester));

        DB::table('tickets')->where('id', $ticket->id)->update([
            'created_at' => now()->subHours(3),
            'resolved_at' => now(),
        ]);

        $this->assertEqualsWithDelta(3.0, app(ReportService::class)->summary()['avg_hours'], 0.1);
    }

    public function test_the_reports_page_and_its_date_filter(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $this->makeTicket($this->makeUser(Role::Requester));

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Technician workload');

        $this->get(route('admin.reports.index', ['from' => '2026-12-10', 'to' => '2026-12-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_the_csv_export_works_and_blocks_formula_injection(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $ticket = $this->makeTicket($this->makeUser(Role::Requester), ['title' => '=1+1']);

        $response = $this->actingAs($admin)->get(route('admin.reports.export'));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString($ticket->ticket_number, $content);
        $this->assertStringContainsString("'=1+1", $content);
    }

    public function test_only_admins_can_export(): void
    {
        $this->actingAs($this->makeUser(Role::Technician))->get(route('admin.reports.export'))->assertForbidden();
        $this->actingAs($this->makeUser(Role::Requester))->get(route('admin.reports.export'))->assertForbidden();
    }
}
