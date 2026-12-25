<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LegalRequestType: string implements HasColor, HasLabel
{
    case Consultation = 'consultation';
    case HumanHandoff = 'human_handoff';
    case Appointment = 'appointment';

    public function getLabel(): string
    {
        return match ($this) {
            self::Consultation => 'Consulta',
            self::HumanHandoff => 'Atención humana',
            self::Appointment => 'Cita',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Consultation => 'primary',
            self::HumanHandoff => 'warning',
            self::Appointment => 'info',
        };
    }
}
