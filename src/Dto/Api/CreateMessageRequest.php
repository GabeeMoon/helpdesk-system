<?php

namespace App\Dto\Api;

use Symfony\Component\Validator\Constraints as Assert;

class CreateMessageRequest
{
    #[Assert\NotBlank(message: 'O corpo da mensagem é obrigatório.')]
    #[Assert\Length(max: 10000)]
    public string $body = '';

    public bool $isInternal = false;
}
