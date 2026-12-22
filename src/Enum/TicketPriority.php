<?php

namespace App\Enum;

enum TicketPriority: string
{
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';
    case URGENT = 'URGENT';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Baixa',
            self::MEDIUM => 'Média',
            self::HIGH => 'Alta',
            self::URGENT => 'Urgente',
        };
    }

    public function slaHours(): int
    {
        return match ($this) {
            self::LOW => 72,
            self::MEDIUM => 24,
            self::HIGH => 8,
            self::URGENT => 2,
        };
    }

    public function dotClass(): string
    {
        return match ($this) {
            self::LOW => 'priority-dot-low',
            self::MEDIUM => 'priority-dot-medium',
            self::HIGH => 'priority-dot-high',
            self::URGENT => 'priority-dot-urgent',
        };
    }

    public function sortWeight(): int
    {
        return match ($this) {
            self::LOW => 1,
            self::MEDIUM => 2,
            self::HIGH => 3,
            self::URGENT => 4,
        };
    }
}
