<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AppointmentModality: string implements HasColor, HasLabel
{
    case InPerson = 'in_person';
    case Video = 'video';
    case Phone = 'phone';

    public function getLabel(): string
    {
        return match ($this) {
            self::InPerson => 'Presencial',
            self::Video => 'Videollamada',
            self::Phone => 'Llamada telefónica',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::InPerson => 'primary',
            self::Video => 'info',
            self::Phone => 'gray',
        };
    }
}
