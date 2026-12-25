<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum KeywordMatchType: string implements HasColor, HasLabel
{
    case Exact = 'exact';
    case Contains = 'contains';
    case StartsWith = 'starts_with';

    public function getLabel(): string
    {
        return match ($this) {
            self::Exact => 'Exacta',
            self::Contains => 'Contiene',
            self::StartsWith => 'Empieza con',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Exact => 'primary',
            self::Contains => 'info',
            self::StartsWith => 'gray',
        };
    }
}
