<?php

namespace App\Dto\Api;

use Symfony\Component\Validator\Constraints as Assert;

class CreateTicketRequest
{
    #[Assert\NotBlank(message: 'O assunto é obrigatório.')]
    #[Assert\Length(min: 3, max: 255)]
    public string $subject = '';

    #[Assert\NotBlank(message: 'A descrição é obrigatória.')]
    public string $description = '';

    #[Assert\Choice(choices: ['LOW', 'MEDIUM', 'HIGH', 'URGENT'], message: 'Prioridade inválida.')]
    public string $priority = 'MEDIUM';

    #[Assert\Positive]
    public ?int $categoryId = null;

    #[Assert\Positive]
    public ?int $assigneeId = null;
}
