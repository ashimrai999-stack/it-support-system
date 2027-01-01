<?php

namespace Tests;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Branch;
use App\Models\Category;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SlaClock;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The Vite build is not needed to test pages.
        $this->withoutVite();

        // Most tests use plain calendar time. A test that needs working hours calls enableBusinessHours().
        if (in_array(RefreshDatabase::class, class_uses_recursive($this), true)) {
            SlaPolicy::query()->update(['business_hours_only' => false]);
        }
    }

    // Safety net: tests wipe the database, so never run them on the real one.
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($database !== ':memory:' && ! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Refusing to run tests on [{$database}]. The test database name must end with _test. Check phpunit.xml."
            );
        }
    }

    // Turns on "working hours only" for these priorities (Critical stays 24/7 by default).
    protected function enableBusinessHours(array $priorities = ['high', 'medium', 'low']): void
    {
        SlaPolicy::whereIn('priority', $priorities)->update(['business_hours_only' => true]);
        app(SlaClock::class)->flush();
    }

    // A moment in the Nepal time zone. 2026-12-27 is a Sunday.
    protected function at(string $time): Carbon
    {
        return Carbon::parse($time, 'Asia/Kathmandu');
    }

    protected function branch(): Branch
    {
        return Branch::firstOrCreate(
            ['code' => 'HO'],
            ['name' => 'Head Office', 'status' => 'active']
        );
    }

    protected function makeUser(Role $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'status' => 'active',
            'branch_id' => $this->branch()->id,
        ], $attributes));
    }

    // Creates a ticket directly (no events), so each test starts clean.
    protected function makeTicket(User $requester, array $attributes = []): Ticket
    {
        $category = Category::firstOrCreate(['name' => 'Hardware'], ['status' => 'active']);

        return Ticket::withoutEvents(function () use ($requester, $category, $attributes) {
            $ticket = Ticket::create(array_merge([
                'requester_id' => $requester->id,
                'branch_id' => $requester->branch_id,
                'category_id' => $category->id,
                'title' => 'Printer not working',
                'description' => 'The printer on the second floor does not print.',
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::Open,
            ], $attributes));

            $ticket->update(['ticket_number' => sprintf('IT-%s-%05d', now()->year, $ticket->id)]);

            return $ticket->fresh();
        });
    }
}
