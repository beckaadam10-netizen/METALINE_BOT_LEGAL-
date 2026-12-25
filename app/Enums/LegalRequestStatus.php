<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LegalRequestStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Pending = 'pending';
    case InReview = 'in_review';
    case Assigned = 'assigned';
    case Attended = 'attended';
    case Closed = 'closed';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nueva',
            self::Pending => 'Pendiente',
            self::InReview => 'En revisión',
            self::Assigned => 'Asignada',
            self::Attended => 'Atendida',
            self::Closed => 'Cerrada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Pending => 'warning',
            self::InReview => 'primary',
            self::Assigned => 'primary',
            self::Attended => 'success',
            self::Closed => 'gray',
        };
    }
}
