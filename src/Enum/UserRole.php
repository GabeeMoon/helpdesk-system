<?php

namespace App\Enum;

enum UserRole: string
{
    case ROOT = 'ROOT';
    case ADMIN = 'ADMIN';
    case AGENT = 'AGENT';
    case USER = 'USER';

    public function toSecurityRole(): string
    {
        return 'ROLE_' . $this->value;
    }

    public function label(): string
    {
        return match ($this) {
            self::ROOT => 'Root',
            self::ADMIN => 'Administrador',
            self::AGENT => 'Agente',
            self::USER => 'Usuário',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ROOT => 'badge-role-root',
            self::ADMIN => 'badge-role-admin',
            self::AGENT => 'badge-role-agent',
            self::USER => 'badge-role-user',
        };
    }

    public function isPrivileged(): bool
    {
        return in_array($this, [self::ROOT, self::ADMIN], true);
    }
}
