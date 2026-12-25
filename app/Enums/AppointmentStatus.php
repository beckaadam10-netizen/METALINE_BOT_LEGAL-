<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AppointmentStatus: string implements HasColor, HasLabel
{
    case Requested = 'requested';
    case Confirmed = 'confirmed';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';
    case Attended = 'attended';
    case NoShow = 'no_show';

    public function getLabel(): string
    {
        return match ($this) {
            self::Requested => 'Solicitada',
            self::Confirmed => 'Confirmada',
            self::Rescheduled => 'Reprogramada',
            self::Cancelled => 'Cancelada',
            self::Attended => 'Atendida',
            self::NoShow => 'No asistió',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Requested => 'info',
            self::Confirmed => 'success',
            self::Rescheduled => 'warning',
            self::Cancelled => 'danger',
            self::Attended => 'success',
            self::NoShow => 'gray',
        };
    }
}
