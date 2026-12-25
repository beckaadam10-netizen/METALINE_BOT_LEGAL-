<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ConversationMode: string implements HasColor, HasLabel
{
    case Bot = 'bot';
    case Human = 'human';

    public function getLabel(): string
    {
        return match ($this) {
            self::Bot => 'Bot',
            self::Human => 'Asesor humano',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Bot => 'primary',
            self::Human => 'warning',
        };
    }
}
