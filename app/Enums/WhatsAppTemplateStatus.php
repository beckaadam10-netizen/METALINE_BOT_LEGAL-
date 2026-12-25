<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum WhatsAppTemplateStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Paused = 'paused';
    case Disabled = 'disabled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'En revisión',
            self::Approved => 'Aprobada',
            self::Rejected => 'Rechazada',
            self::Paused => 'Pausada',
            self::Disabled => 'Deshabilitada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Paused => 'gray',
            self::Disabled => 'gray',
        };
    }
}
