<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Setting;
use App\Models\SlaHoliday;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SlaClock;
use App\Services\SlaService;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Days used below: Fri 25 Dec 2026, Sat 26, Sun 27, Mon 28, Tue 29, Wed 30. The working week is Sunday to Friday, 10:00 to 17:00.
class BusinessHoursTest extends TestCase
{
    use RefreshDatabase;

    private SlaClock $clock;

    private User $admin;

    private User $tech;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clock = app(SlaClock::class);
        $this->admin = $this->makeUser(Role::Admin);
        $this->tech = $this->makeUser(Role::Technician);
        $this->requester = $this->makeUser(Role::Requester);
    }

    private function assertTime(string $expected, CarbonInterface $actual): void
    {
        $this->assertSame(
            $this->at($expected)->timestamp,
            $actual->timestamp,
            "Expected {$expected} but got ".$actual->copy()->setTimezone('Asia/Kathmandu')->format('Y-m-d H:i')
        );
    }

    private function targets(): array
    {
        return [
            'response' => ['low' => 480, 'medium' => 240, 'high' => 60, 'critical' => 30],
            'resolution' => ['low' => 4320, 'medium' => 1440, 'high' => 480, 'critical' => 240],
        ];
    }

    private function form(string $priority): array
    {
        $category = Category::firstOrCreate(['name' => 'Network'], ['status' => 'active']);

        return [
            'title' => 'WiFi is down',
            'description' => 'There is no WiFi on the second floor.',
            'category_id' => $category->id,
            'priority' => $priority,
            'branch_id' => $this->branch()->id,
            'contact_phone' => '9800000000',
        ];
    }

    // ---------- The calculator ----------

    public function test_the_default_working_week_is_sunday_to_friday_ten_to_five(): void
    {
        $schedule = $this->clock->schedule();

        $this->assertSame([0, 1, 2, 3, 4, 5], $schedule['days']);
        $this->assertSame(600, $schedule['start']);
        $this->assertSame(1020, $schedule['end']);
        $this->assertSame('10:00', $schedule['start_time']);
        $this->assertSame('17:00', $schedule['end_time']);
        $this->assertSame([], $schedule['holidays']);
    }

    public function test_adding_working_time(): void
    {
        // Inside one day.
        $this->assertTime('2026-12-27 13:00', $this->clock->addSeconds($this->at('2026-12-27 11:00'), 2 * 3600, true));
        // Rolls over to the next morning.
        $this->assertTime('2026-12-28 12:00', $this->clock->addSeconds($this->at('2026-12-27 15:00'), 4 * 3600, true));
        // Exactly to closing time.
        $this->assertTime('2026-12-27 17:00', $this->clock->addSeconds($this->at('2026-12-27 15:00'), 2 * 3600, true));
        // Started after closing: the clock starts at the next opening.
        $this->assertTime('2026-12-28 11:00', $this->clock->addSeconds($this->at('2026-12-27 18:00'), 3600, true));
        // Started before opening.
        $this->assertTime('2026-12-27 11:00', $this->clock->addSeconds($this->at('2026-12-27 08:00'), 3600, true));
        // Friday afternoon skips Saturday.
        $this->assertTime('2026-12-27 12:00', $this->clock->addSeconds($this->at('2026-12-25 16:00'), 3 * 3600, true));
        // Raised on Saturday.
        $this->assertTime('2026-12-27 11:00', $this->clock->addSeconds($this->at('2026-12-26 12:00'), 3600, true));
        // Nothing to add.
        $this->assertTime('2026-12-27 11:00', $this->clock->addSeconds($this->at('2026-12-27 11:00'), 0, true));
    }

    public function test_calendar_time_ignores_working_hours(): void
    {
        $this->assertTime('2026-12-27 13:00', $this->clock->addSeconds($this->at('2026-12-27 11:00'), 2 * 3600, false));
        $this->assertTime('2026-12-27 01:00', $this->clock->addSeconds($this->at('2026-12-26 22:00'), 3 * 3600, false));
    }

    public function test_measuring_working_time(): void
    {
        $between = fn (string $a, string $b, bool $business = true) => $this->clock->secondsBetween($this->at($a), $this->at($b), $business);

        $this->assertSame(7 * 3600, $between('2026-12-27 11:00', '2026-12-28 11:00'));
        $this->assertSame(3600, $between('2026-12-26 00:00', '2026-12-27 11:00'));
        $this->assertSame(2 * 3600, $between('2026-12-25 16:00', '2026-12-27 11:00'));
        $this->assertSame(0, $between('2026-12-27 18:00', '2026-12-27 23:00'));
        $this->assertSame(0, $between('2026-12-27 12:00', '2026-12-27 11:00'));
        $this->assertSame(86400, $between('2026-12-27 11:00', '2026-12-28 11:00', false));
    }

    public function test_adding_and_measuring_agree_with_each_other(): void
    {
        $from = $this->at('2026-12-27 12:00');
        $to = $this->at('2026-12-29 11:00');

        $seconds = $this->clock->secondsBetween($from, $to, true);

        $this->assertSame(13 * 3600, $seconds);
        $this->assertTime('2026-12-29 11:00', $this->clock->addSeconds($from, $seconds, true));
    }

    public function test_a_holiday_is_skipped(): void
    {
        SlaHoliday::create(['date' => '2026-12-28', 'name' => 'Test holiday']);
        $this->clock->flush();

        // Sunday 16:00 plus 2 hours: one hour on Sunday, Monday is a holiday, the rest is on Tuesday.
        $this->assertTime('2026-12-29 11:00', $this->clock->addSeconds($this->at('2026-12-27 16:00'), 7200, true));
        $this->assertSame(3600, $this->clock->secondsBetween($this->at('2026-12-27 16:00'), $this->at('2026-12-29 11:00'), true) - 3600);
    }

    public function test_a_custom_working_week_is_used(): void
    {
        Setting::put('sla_work_days', '1,2,3,4,5');
        Setting::put('sla_work_start', '09:00');
        Setting::put('sla_work_end', '18:00');
        $this->clock->flush();

        // Friday 17:30 plus one hour: 30 minutes on Friday, the weekend is closed, 30 minutes on Monday.
        $this->assertTime('2026-12-28 09:30', $this->clock->addSeconds($this->at('2026-12-25 17:30'), 3600, true));
        // Sunday is no longer a working day.
        $this->assertTime('2026-12-28 10:00', $this->clock->addSeconds($this->at('2026-12-27 11:00'), 3600, true));
    }

    public function test_nonsense_settings_fall_back_to_the_defaults(): void
    {
        Setting::put('sla_work_days', 'x,9,');
        Setting::put('sla_work_start', 'banana');
        Setting::put('sla_work_end', '25:99');
        $this->clock->flush();

        $this->assertTime('2026-12-28 11:00', $this->clock->addSeconds($this->at('2026-12-27 16:00'), 2 * 3600, true));

        Setting::put('sla_work_start', '17:00');
        Setting::put('sla_work_end', '10:00');
        $this->clock->flush();

        $this->assertSame(600, $this->clock->schedule()['start']);
        $this->assertSame(1020, $this->clock->schedule()['end']);
    }

    // ---------- Deadlines of tickets ----------

    public function test_a_new_ticket_gets_working_time_deadlines(): void
    {
        Mail::fake();
        $this->enableBusinessHours();
        $this->travelTo($this->at('2026-12-27 11:00'));

        $this->actingAs($this->requester)->post(route('tickets.store'), $this->form('high'))->assertRedirect();

        $ticket = Ticket::firstOrFail();

        $this->assertTime('2026-12-27 12:00', $ticket->response_due_at);
        $this->assertTime('2026-12-28 12:00', $ticket->resolution_due_at);
    }

    public function test_a_ticket_raised_on_saturday_night_starts_its_clock_on_sunday(): void
    {
        Mail::fake();
        $this->enableBusinessHours();
        $this->travelTo($this->at('2026-12-26 22:00'));

        $this->actingAs($this->requester)->post(route('tickets.store'), $this->form('low'))->assertRedirect();

        $ticket = Ticket::firstOrFail();

        $this->assertTime('2026-12-28 11:00', $ticket->response_due_at);
        $this->assertTime('2027-01-07 12:00', $ticket->resolution_due_at);
    }

    public function test_critical_tickets_keep_running_day_and_night(): void
    {
        $this->enableBusinessHours();
        $this->travelTo($this->at('2026-12-26 22:00'));

        $ticket = $this->makeTicket($this->requester, ['priority' => TicketPriority::Critical]);
        app(SlaService::class)->applyDueDates($ticket, true);
        $ticket->saveQuietly();

        $this->assertTime('2026-12-26 22:30', $ticket->fresh()->response_due_at);
        $this->assertTime('2026-12-27 02:00', $ticket->fresh()->resolution_due_at);
    }

    public function test_nights_and_weekends_do_not_make_a_ticket_at_risk_or_late(): void
    {
        $this->enableBusinessHours();
        $this->travelTo($this->at('2026-12-25 16:00'));

        $ticket = $this->makeTicket($this->requester, [
            'priority' => TicketPriority::High,
            'status' => TicketStatus::Assigned,
            'assigned_to' => $this->tech->id,
            'first_response_at' => now(),
        ]);
        app(SlaService::class)->applyDueDates($ticket, true);
        $ticket->saveQuietly();

        $this->assertTime('2026-12-25 17:00', $ticket->fresh()->response_due_at);
        $this->assertTime('2026-12-27 17:00', $ticket->fresh()->resolution_due_at);

        // Saturday noon: only one working hour has passed, so nothing is wrong.
        $this->travelTo($this->at('2026-12-26 12:00'));
        $this->assertSame('on_track', $ticket->fresh()->slaState());
        $this->assertSame(['at_risk' => 0, 'breached' => 0], app(SlaService::class)->check());

        // Sunday 15:30: 6.5 of the 8 working hours are used.
        $this->travelTo($this->at('2026-12-27 15:30'));
        $this->assertSame('at_risk', $ticket->fresh()->slaState());
        $this->assertSame(81, $ticket->fresh()->slaUsedPercent());
        $this->assertSame(['at_risk' => 1, 'breached' => 0], app(SlaService::class)->check());

        // Just after the deadline.
        $this->travelTo($this->at('2026-12-27 17:01'));
        $this->assertSame('breached', $ticket->fresh()->slaState());
        $this->assertSame(['at_risk' => 0, 'breached' => 1], app(SlaService::class)->check());
    }

    public function test_changing_the_priority_restarts_the_clock_in_working_time(): void
    {
        $this->enableBusinessHours();
        $this->travelTo($this->at('2026-12-27 11:00'));

        $ticket = $this->makeTicket($this->requester);

        $this->actingAs($this->admin)
            ->post(route('tickets.triage', $ticket), ['priority' => 'high', 'category_id' => $ticket->category_id])
            ->assertSessionHas('success');

        $this->assertTime('2026-12-27 12:00', $ticket->fresh()->response_due_at);
        $this->assertTime('2026-12-28 12:00', $ticket->fresh()->resolution_due_at);
    }

    public function test_a_reopened_ticket_gets_a_working_time_window(): void
    {
        $this->enableBusinessHours();
        $this->travelTo($this->at('2026-12-27 11:00'));

        $ticket = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Resolved,
            'assigned_to' => $this->tech->id,
            'resolved_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->post(route('tickets.reopen', $ticket), ['reopen_reason' => 'It is still not working'])
            ->assertSessionHas('success');

        // 24 working hours: 6 on Sunday, 7 on Monday, 7 on Tuesday, 4 on Wednesday.
        $this->assertTime('2026-12-30 14:00', $ticket->fresh()->resolution_due_at);
    }

    // ---------- Recounting deadlines that already exist ----------

    public function test_recalculate_moves_open_tickets_to_working_time_and_leaves_finished_ones(): void
    {
        $this->travelTo($this->at('2026-12-27 11:00'));

        $open = $this->makeTicket($this->requester, ['status' => TicketStatus::Assigned, 'assigned_to' => $this->tech->id]);
        app(SlaService::class)->applyDueDates($open, true);
        $open->saveQuietly();

        $closed = $this->makeTicket($this->requester, ['status' => TicketStatus::Closed]);
        DB::table('tickets')->where('id', $closed->id)->update(['resolution_due_at' => $this->at('2026-12-27 15:00')]);

        // Counted as calendar time: 24 hours later.
        $this->assertTime('2026-12-28 11:00', $open->fresh()->resolution_due_at);

        $this->enableBusinessHours();
        $this->artisan('tickets:check-sla', ['--recalculate' => true])->assertSuccessful();

        $this->assertTime('2026-12-30 14:00', $open->fresh()->resolution_due_at);
        $this->assertTime('2026-12-27 15:00', $closed->fresh()->resolution_due_at);
    }

    // ---------- Admin settings ----------

    public function test_the_admin_can_save_the_working_hours_and_the_priorities_that_use_them(): void
    {
        $this->actingAs($this->admin)->get(route('admin.sla.edit'))
            ->assertOk()
            ->assertSee('Working hours')
            ->assertSee('Holidays');

        $this->put(route('admin.sla.update'), $this->targets() + [
            'business' => ['high' => 1, 'medium' => 1],
            'schedule' => 1,
            'work_days' => [1, 2, 3, 4, 5],
            'work_start' => '09:00',
            'work_end' => '18:00',
        ])->assertRedirect(route('admin.sla.edit'))->assertSessionHas('success');

        $this->assertTrue((bool) SlaPolicy::where('priority', 'high')->value('business_hours_only'));
        $this->assertTrue((bool) SlaPolicy::where('priority', 'medium')->value('business_hours_only'));
        $this->assertFalse((bool) SlaPolicy::where('priority', 'low')->value('business_hours_only'));
        $this->assertFalse((bool) SlaPolicy::where('priority', 'critical')->value('business_hours_only'));

        $schedule = $this->clock->schedule();
        $this->assertSame([1, 2, 3, 4, 5], $schedule['days']);
        $this->assertSame(540, $schedule['start']);
        $this->assertSame(1080, $schedule['end']);
        $this->assertTrue($this->clock->isBusinessFor(TicketPriority::High));
        $this->assertFalse($this->clock->isBusinessFor('low'));
    }

    public function test_the_working_hours_form_is_validated_before_anything_is_saved(): void
    {
        $this->actingAs($this->admin);
        $base = $this->targets() + ['schedule' => 1, 'business' => ['high' => 1]];

        $this->put(route('admin.sla.update'), $base + ['work_start' => '09:00', 'work_end' => '18:00'])
            ->assertSessionHasErrors('work_days');
        $this->put(route('admin.sla.update'), $base + ['work_days' => [1], 'work_start' => '18:00', 'work_end' => '09:00'])
            ->assertSessionHasErrors('work_end');
        $this->put(route('admin.sla.update'), $base + ['work_days' => [1], 'work_start' => 'nine', 'work_end' => '18:00'])
            ->assertSessionHasErrors('work_start');
        $this->put(route('admin.sla.update'), $base + ['work_days' => [9], 'work_start' => '09:00', 'work_end' => '18:00'])
            ->assertSessionHasErrors('work_days.0');

        $this->assertFalse((bool) SlaPolicy::where('priority', 'high')->value('business_hours_only'));
        $this->assertFalse(Setting::where('name', 'sla_work_days')->exists());
    }

    public function test_holidays_can_be_added_and_removed_and_the_clock_follows(): void
    {
        $this->actingAs($this->admin);

        $this->assertTime('2026-12-28 11:00', $this->clock->addSeconds($this->at('2026-12-27 16:00'), 7200, true));

        $this->post(route('admin.sla.holidays.store'), ['date' => '2026-12-28', 'name' => 'Test holiday'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('sla_holidays', ['date' => '2026-12-28', 'name' => 'Test holiday']);
        $this->assertTime('2026-12-29 11:00', $this->clock->addSeconds($this->at('2026-12-27 16:00'), 7200, true));

        // Duplicates and bad input are refused.
        $this->post(route('admin.sla.holidays.store'), ['date' => '2026-12-28', 'name' => 'Again'])->assertSessionHasErrors('date');
        $this->post(route('admin.sla.holidays.store'), ['date' => 'tomorrow', 'name' => 'Bad'])->assertSessionHasErrors('date');
        $this->post(route('admin.sla.holidays.store'), ['date' => '2026-12-30', 'name' => ''])->assertSessionHasErrors('name');
        $this->assertSame(1, SlaHoliday::count());

        $this->delete(route('admin.sla.holidays.destroy', SlaHoliday::firstOrFail()))->assertSessionHas('success');
        $this->assertSame(0, SlaHoliday::count());
        $this->assertTime('2026-12-28 11:00', $this->clock->addSeconds($this->at('2026-12-27 16:00'), 7200, true));
    }

    public function test_only_admins_can_change_holidays(): void
    {
        $holiday = SlaHoliday::create(['date' => '2026-12-28', 'name' => 'Test holiday']);

        foreach ([$this->tech, $this->requester] as $user) {
            $this->actingAs($user);
            $this->post(route('admin.sla.holidays.store'), ['date' => '2026-12-30', 'name' => 'X'])->assertForbidden();
            $this->delete(route('admin.sla.holidays.destroy', $holiday))->assertForbidden();
        }

        $this->assertSame(1, SlaHoliday::count());
    }
}
