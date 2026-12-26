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

    /**
     * Transiciones permitidas desde este estado.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Pending, self::InReview, self::Assigned, self::Closed],
            self::Pending => [self::InReview, self::Assigned, self::Closed],
            self::InReview => [self::Pending, self::Assigned, self::Attended, self::Closed],
            self::Assigned => [self::InReview, self::Attended, self::Closed],
            self::Attended => [self::Closed, self::Assigned],
            self::Closed => [self::Pending],   // reabrir
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** Estados que cuentan como "abiertos" (requieren atención). */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Attended, self::Closed], true);
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return [self::New->value, self::Pending->value, self::InReview->value, self::Assigned->value];
    }
}
