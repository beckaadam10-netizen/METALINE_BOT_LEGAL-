<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BotMenuType: string implements HasColor, HasLabel
{
    case List = 'list';
    case Buttons = 'buttons';
    case Text = 'text';

    public function getLabel(): string
    {
        return match ($this) {
            self::List => 'Lista interactiva',
            self::Buttons => 'Botones',
            self::Text => 'Texto numerado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::List => 'primary',
            self::Buttons => 'info',
            self::Text => 'gray',
        };
    }
}
