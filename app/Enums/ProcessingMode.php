<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ProcessingMode: string implements HasColor, HasLabel
{
    case N8n = 'n8n';
    case Direct = 'direct';

    public function getLabel(): string
    {
        return match ($this) {
            self::N8n => 'n8n (workflows)',
            self::Direct => 'Directo (Laravel)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::N8n => 'primary',
            self::Direct => 'gray',
        };
    }
}
