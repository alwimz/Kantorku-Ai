<?php

namespace App\Enums;

enum AccountStatus: string
{
    case Active = 'active';
    case Cooldown = 'cooldown';
    case AuthRequired = 'auth_required';
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Cooldown => 'Cooldown',
            self::AuthRequired => 'Auth Required',
            self::Disabled => 'Disabled',
        };
    }
}
