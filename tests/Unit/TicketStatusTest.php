<?php

namespace Tests\Unit;

use App\Enums\TicketStatus;
use PHPUnit\Framework\TestCase;

class TicketStatusTest extends TestCase
{
    public function test_the_normal_path_is_allowed(): void
    {
        $this->assertTrue(TicketStatus::Open->canTransitionTo(TicketStatus::Assigned));
        $this->assertTrue(TicketStatus::Assigned->canTransitionTo(TicketStatus::InProgress));
        $this->assertTrue(TicketStatus::InProgress->canTransitionTo(TicketStatus::Resolved));
        $this->assertTrue(TicketStatus::Resolved->canTransitionTo(TicketStatus::Closed));
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $this->assertFalse(TicketStatus::Open->canTransitionTo(TicketStatus::Resolved));
        $this->assertFalse(TicketStatus::Open->canTransitionTo(TicketStatus::Closed));
        $this->assertFalse(TicketStatus::Assigned->canTransitionTo(TicketStatus::Resolved));
    }

    public function test_cancelled_is_final(): void
    {
        $this->assertSame([], TicketStatus::Cancelled->allowedTransitions());
    }

    public function test_reopening_paths(): void
    {
        $this->assertTrue(TicketStatus::Resolved->canTransitionTo(TicketStatus::InProgress));
        $this->assertTrue(TicketStatus::Closed->canTransitionTo(TicketStatus::Assigned));
        $this->assertFalse(TicketStatus::Closed->canTransitionTo(TicketStatus::Open));
    }

    public function test_every_status_has_a_label_and_a_colour(): void
    {
        foreach (TicketStatus::cases() as $status) {
            $this->assertNotSame('', $status->label());
            $this->assertNotSame('', $status->color());
        }
    }
}
