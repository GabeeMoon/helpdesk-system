<?php

namespace App\Tests\Unit;

use App\Entity\Ticket;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use PHPUnit\Framework\TestCase;

class TicketTest extends TestCase
{
    public function testDueAtRecomputesWhenPriorityChanges(): void
    {
        $created = new \DateTimeImmutable('2026-01-01 10:00:00');
        $ticket = (new Ticket())
            ->setCreatedAt($created)
            ->setPriority(TicketPriority::LOW);

        $this->assertEquals($created->modify('+72 hours'), $ticket->getDueAt());

        $ticket->setPriority(TicketPriority::URGENT);
        $this->assertEquals($created->modify('+2 hours'), $ticket->getDueAt());
    }

    public function testIsOverdue(): void
    {
        $created = new \DateTimeImmutable('2026-01-01 10:00:00');
        $ticket = (new Ticket())
            ->setCreatedAt($created)
            ->setPriority(TicketPriority::URGENT); // due 12:00

        $this->assertFalse($ticket->isOverdue(new \DateTimeImmutable('2026-01-01 11:30:00')));
        $this->assertTrue($ticket->isOverdue(new \DateTimeImmutable('2026-01-01 12:01:00')));

        $ticket->setStatus(TicketStatus::RESOLVED);
        $this->assertFalse($ticket->isOverdue(new \DateTimeImmutable('2026-01-02 12:00:00')));
        $this->assertNotNull($ticket->getResolvedAt());
    }
}
