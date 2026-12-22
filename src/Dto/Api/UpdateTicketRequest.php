<?php

namespace App\Dto\Api;

use Symfony\Component\Validator\Constraints as Assert;

class UpdateTicketRequest
{
    #[Assert\Choice(choices: ['CREATED', 'IN_ANALYSIS', 'ANSWERED', 'WAITING_REPLY', 'RESOLVED'], message: 'Status inválido.')]
    public ?string $status = null;

    #[Assert\Choice(choices: ['LOW', 'MEDIUM', 'HIGH', 'URGENT'], message: 'Prioridade inválida.')]
    public ?string $priority = null;

    #[Assert\Positive]
    public ?int $categoryId = null;

    #[Assert\Positive]
    public ?int $assigneeId = null;
}
