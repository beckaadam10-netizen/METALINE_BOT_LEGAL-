<?php

namespace App\Providers\Filament;

use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;

/**
 * Identidad visual de Metaline Legal Bot: verde oscuro, blanco, gris y acentos verdes.
 */
final class MetalineTheme
{
    public const PRIMARY = '#14532d';   // verde oscuro corporativo

    public const ACCENT = '#16a34a';    // acento verde

    public static function apply(Panel $panel): Panel
    {
        return $panel
            ->brandName('Metaline Legal Bot')
            ->colors([
                'primary' => Color::hex(self::PRIMARY),
                'success' => Color::hex(self::ACCENT),
                'gray' => Color::Slate,
                'info' => Color::Sky,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
            ])
            ->darkMode(false)
            ->font('Inter')
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->maxContentWidth(Width::Full);
    }
}
