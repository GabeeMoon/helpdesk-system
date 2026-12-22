<?php

namespace App\Service;

use App\Entity\Ticket;
use App\Enum\TicketStatus;

class MetricsService
{
    /**
     * Compute dashboard KPIs and chart datasets in PHP for MariaDB/SQLite parity.
     *
     * @param list<Ticket> $tickets
     *
     * @return array{
     *     open: int,
     *     inProgress: int,
     *     overdue: int,
     *     resolvedThisMonth: int,
     *     avgResolutionHours: float,
     *     total: int,
     *     byStatus: array{labels: list<string>, values: list<int>, keys: list<string>},
     *     byCategory: array{labels: list<string>, values: list<int>},
     *     trend30d: array{labels: list<string>, created: list<int>, resolved: list<int>}
     * }
     */
    public function computeFromTickets(array $tickets, ?\DateTimeImmutable $now = null): array
    {
        $now ??= new \DateTimeImmutable();
        $monthStart = $now->modify('first day of this month')->setTime(0, 0, 0);

        $open = 0;
        $inProgress = 0;
        $overdue = 0;
        $resolvedThisMonth = 0;
        $resolutionHours = [];

        $statusCounts = [];
        foreach (TicketStatus::cases() as $status) {
            $statusCounts[$status->value] = 0;
        }

        $categoryCounts = [];

        // Last 30 days series (including today)
        $createdByDay = [];
        $resolvedByDay = [];
        $trendLabels = [];
        for ($i = 29; $i >= 0; --$i) {
            $day = $now->modify(sprintf('-%d days', $i));
            $key = $day->format('Y-m-d');
            $trendLabels[] = $day->format('d/m');
            $createdByDay[$key] = 0;
            $resolvedByDay[$key] = 0;
        }

        foreach ($tickets as $ticket) {
            $status = $ticket->getStatus();
            ++$statusCounts[$status->value];

            if (!$status->isClosed()) {
                ++$open;
            }
            if ($status === TicketStatus::IN_ANALYSIS) {
                ++$inProgress;
            }
            if ($ticket->isOverdue($now)) {
                ++$overdue;
            }

            $catName = $ticket->getCategory()?->getName() ?? 'Sem categoria';
            $categoryCounts[$catName] = ($categoryCounts[$catName] ?? 0) + 1;

            $createdDay = $ticket->getCreatedAt()->format('Y-m-d');
            if (array_key_exists($createdDay, $createdByDay)) {
                ++$createdByDay[$createdDay];
            }

            $resolvedAt = $ticket->getResolvedAt();
            if ($resolvedAt !== null) {
                if ($resolvedAt >= $monthStart) {
                    ++$resolvedThisMonth;
                }
                $diffSeconds = max(0, $resolvedAt->getTimestamp() - $ticket->getCreatedAt()->getTimestamp());
                $resolutionHours[] = $diffSeconds / 3600;

                $resolvedDay = $resolvedAt->format('Y-m-d');
                if (array_key_exists($resolvedDay, $resolvedByDay)) {
                    ++$resolvedByDay[$resolvedDay];
                }
            }
        }

        arsort($categoryCounts);
        $avgResolutionHours = count($resolutionHours) > 0
            ? round(array_sum($resolutionHours) / count($resolutionHours), 1)
            : 0.0;

        $statusLabels = [];
        $statusValues = [];
        $statusKeys = [];
        foreach (TicketStatus::cases() as $status) {
            $statusLabels[] = $status->label();
            $statusValues[] = $statusCounts[$status->value];
            $statusKeys[] = $status->value;
        }

        return [
            'open' => $open,
            'inProgress' => $inProgress,
            'overdue' => $overdue,
            'resolvedThisMonth' => $resolvedThisMonth,
            'avgResolutionHours' => $avgResolutionHours,
            'total' => count($tickets),
            'byStatus' => [
                'labels' => $statusLabels,
                'values' => $statusValues,
                'keys' => $statusKeys,
            ],
            'byCategory' => [
                'labels' => array_keys($categoryCounts),
                'values' => array_values($categoryCounts),
            ],
            'trend30d' => [
                'labels' => $trendLabels,
                'created' => array_values($createdByDay),
                'resolved' => array_values($resolvedByDay),
            ],
        ];
    }
}
