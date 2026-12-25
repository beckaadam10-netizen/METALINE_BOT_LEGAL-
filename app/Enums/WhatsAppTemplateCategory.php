<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum WhatsAppTemplateCategory: string implements HasColor, HasLabel
{
    case Utility = 'utility';
    case Marketing = 'marketing';
    case Authentication = 'authentication';

    public function getLabel(): string
    {
        return match ($this) {
            self::Utility => 'Utilidad',
            self::Marketing => 'Marketing',
            self::Authentication => 'Autenticación',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Utility => 'primary',
            self::Marketing => 'info',
            self::Authentication => 'gray',
        };
    }
}
