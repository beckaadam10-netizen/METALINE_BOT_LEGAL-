<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MessageDirection: string implements HasColor, HasLabel
{
    case Inbound = 'inbound';
    case Outbound = 'outbound';

    public function getLabel(): string
    {
        return match ($this) {
            self::Inbound => 'Entrante',
            self::Outbound => 'Saliente',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Inbound => 'info',
            self::Outbound => 'primary',
        };
    }
}
