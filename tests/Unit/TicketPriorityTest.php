<?php

namespace App\Tests\Unit;

use App\Enum\TicketPriority;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TicketPriorityTest extends TestCase
{
    #[DataProvider('provideSlaHours')]
    public function testSlaHours(TicketPriority $priority, int $expectedHours): void
    {
        $this->assertSame($expectedHours, $priority->slaHours());
    }

    /**
     * @return iterable<string, array{TicketPriority, int}>
     */
    public static function provideSlaHours(): iterable
    {
        yield 'low' => [TicketPriority::LOW, 72];
        yield 'medium' => [TicketPriority::MEDIUM, 24];
        yield 'high' => [TicketPriority::HIGH, 8];
        yield 'urgent' => [TicketPriority::URGENT, 2];
    }
}
