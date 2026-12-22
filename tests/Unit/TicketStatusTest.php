<?php

namespace App\Tests\Unit;

use App\Enum\TicketStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TicketStatusTest extends TestCase
{
    #[DataProvider('provideTransitions')]
    public function testCanTransitionTo(TicketStatus $from, TicketStatus $to, bool $expected): void
    {
        $this->assertSame($expected, $from->canTransitionTo($to));
    }

    /**
     * @return iterable<string, array{TicketStatus, TicketStatus, bool}>
     */
    public static function provideTransitions(): iterable
    {
        yield 'same status created' => [TicketStatus::CREATED, TicketStatus::CREATED, true];
        yield 'created to in_analysis' => [TicketStatus::CREATED, TicketStatus::IN_ANALYSIS, true];
        yield 'created to resolved' => [TicketStatus::CREATED, TicketStatus::RESOLVED, true];
        yield 'in_analysis to answered' => [TicketStatus::IN_ANALYSIS, TicketStatus::ANSWERED, true];
        yield 'in_analysis to created denied' => [TicketStatus::IN_ANALYSIS, TicketStatus::CREATED, false];
        yield 'answered to waiting_reply' => [TicketStatus::ANSWERED, TicketStatus::WAITING_REPLY, true];
        yield 'waiting_reply to resolved' => [TicketStatus::WAITING_REPLY, TicketStatus::RESOLVED, true];
        yield 'resolved reopen to in_analysis' => [TicketStatus::RESOLVED, TicketStatus::IN_ANALYSIS, true];
        yield 'resolved to answered denied' => [TicketStatus::RESOLVED, TicketStatus::ANSWERED, false];
        yield 'resolved to created denied' => [TicketStatus::RESOLVED, TicketStatus::CREATED, false];
    }

    public function testIsClosed(): void
    {
        $this->assertTrue(TicketStatus::RESOLVED->isClosed());
        $this->assertFalse(TicketStatus::CREATED->isClosed());
        $this->assertFalse(TicketStatus::IN_ANALYSIS->isClosed());
        $this->assertFalse(TicketStatus::ANSWERED->isClosed());
        $this->assertFalse(TicketStatus::WAITING_REPLY->isClosed());
    }
}
