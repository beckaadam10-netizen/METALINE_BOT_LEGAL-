<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum KeywordAction: string implements HasColor, HasLabel
{
    case MainMenu = 'main_menu';
    case Submenu = 'submenu';
    case Handoff = 'handoff';
    case Reply = 'reply';
    case Cancel = 'cancel';
    case Appointment = 'appointment';

    public function getLabel(): string
    {
        return match ($this) {
            self::MainMenu => 'Mostrar menú principal',
            self::Submenu => 'Abrir submenú',
            self::Handoff => 'Derivar a abogado',
            self::Reply => 'Respuesta fija',
            self::Cancel => 'Cancelar flujo',
            self::Appointment => 'Gestionar cita',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::MainMenu => 'primary',
            self::Submenu => 'primary',
            self::Handoff => 'warning',
            self::Reply => 'gray',
            self::Cancel => 'danger',
            self::Appointment => 'info',
        };
    }
}
