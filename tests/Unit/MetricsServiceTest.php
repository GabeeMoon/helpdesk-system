<?php

namespace App\Tests\Unit;

use App\Entity\Category;
use App\Entity\Ticket;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use App\Service\MetricsService;
use PHPUnit\Framework\TestCase;

class MetricsServiceTest extends TestCase
{
    public function testComputeFromTickets(): void
    {
        $now = new \DateTimeImmutable('2026-06-15 12:00:00');
        $catA = (new Category())->setName('Hardware');
        $catB = (new Category())->setName('Software');

        $t1 = (new Ticket())
            ->setCategory($catA)
            ->setPriority(TicketPriority::URGENT)
            ->setCreatedAt($now->modify('-10 hours'))
            ->setStatus(TicketStatus::IN_ANALYSIS); // overdue (due -8h)

        $t2 = (new Ticket())
            ->setCategory($catB)
            ->setPriority(TicketPriority::LOW)
            ->setCreatedAt($now->modify('-2 hours'))
            ->setStatus(TicketStatus::CREATED); // open, not overdue

        $t3 = (new Ticket())
            ->setCategory($catA)
            ->setPriority(TicketPriority::MEDIUM)
            ->setCreatedAt($now->modify('-10 hours'))
            ->setStatus(TicketStatus::RESOLVED)
            ->setResolvedAt($now->modify('-4 hours')); // 6h resolution

        $service = new MetricsService();
        $result = $service->computeFromTickets([$t1, $t2, $t3], $now);

        $this->assertSame(3, $result['total']);
        $this->assertSame(2, $result['open']);
        $this->assertSame(1, $result['inProgress']);
        $this->assertSame(1, $result['overdue']);
        $this->assertSame(1, $result['resolvedThisMonth']);
        $this->assertSame(6.0, $result['avgResolutionHours']);
        $this->assertCount(30, $result['trend30d']['labels']);
        $this->assertSame(['Hardware', 'Software'], $result['byCategory']['labels']);
        $this->assertSame([2, 1], $result['byCategory']['values']);
    }
}
