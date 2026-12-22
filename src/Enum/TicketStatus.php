<?php

namespace App\Enum;

enum TicketStatus: string
{
    case CREATED = 'CREATED';
    case IN_ANALYSIS = 'IN_ANALYSIS';
    case ANSWERED = 'ANSWERED';
    case WAITING_REPLY = 'WAITING_REPLY';
    case RESOLVED = 'RESOLVED';

    public function label(): string
    {
        return match ($this) {
            self::CREATED => 'Criado',
            self::IN_ANALYSIS => 'Em Análise',
            self::ANSWERED => 'Respondido',
            self::WAITING_REPLY => 'Aguardando Resposta',
            self::RESOLVED => 'Finalizado',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::CREATED => 'badge-status-created',
            self::IN_ANALYSIS => 'badge-status-analysis',
            self::ANSWERED => 'badge-status-answered',
            self::WAITING_REPLY => 'badge-status-waiting',
            self::RESOLVED => 'badge-status-resolved',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::CREATED => [self::IN_ANALYSIS, self::ANSWERED, self::WAITING_REPLY, self::RESOLVED],
            self::IN_ANALYSIS => [self::ANSWERED, self::WAITING_REPLY, self::RESOLVED],
            self::ANSWERED => [self::IN_ANALYSIS, self::WAITING_REPLY, self::RESOLVED],
            self::WAITING_REPLY => [self::IN_ANALYSIS, self::ANSWERED, self::RESOLVED],
            self::RESOLVED => [self::IN_ANALYSIS], // Allow reopening into analysis
        };
    }

    public function canTransitionTo(self $target): bool
    {
        if ($target === $this) {
            return true;
        }

        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isClosed(): bool
    {
        return $this === self::RESOLVED;
    }
}
