<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MessageStatus: string implements HasColor, HasLabel
{
    case Received = 'received';
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Received => 'Recibido',
            self::Queued => 'En cola',
            self::Sent => 'Enviado',
            self::Delivered => 'Entregado',
            self::Read => 'Leído',
            self::Failed => 'Fallido',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Received => 'info',
            self::Queued => 'gray',
            self::Sent => 'primary',
            self::Delivered => 'success',
            self::Read => 'success',
            self::Failed => 'danger',
        };
    }
}
