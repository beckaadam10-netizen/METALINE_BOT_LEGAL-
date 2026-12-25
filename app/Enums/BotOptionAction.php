<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BotOptionAction: string implements HasColor, HasLabel
{
    case Submenu = 'submenu';
    case CollectData = 'collect_data';
    case Appointment = 'appointment';
    case Handoff = 'handoff';
    case Reply = 'reply';
    case MainMenu = 'main_menu';

    public function getLabel(): string
    {
        return match ($this) {
            self::Submenu => 'Abrir submenú',
            self::CollectData => 'Registrar solicitud',
            self::Appointment => 'Gestionar cita',
            self::Handoff => 'Derivar a abogado',
            self::Reply => 'Respuesta fija',
            self::MainMenu => 'Volver al menú principal',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Submenu => 'primary',
            self::CollectData => 'success',
            self::Appointment => 'info',
            self::Handoff => 'warning',
            self::Reply => 'gray',
            self::MainMenu => 'gray',
        };
    }
}
