<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TreeCondition: string implements HasLabel
{
    case SangatBaik = 'sangat_baik';
    case Baik = 'baik';
    case Cukup = 'cukup';
    case KurangBaik = 'kurang_baik';

    public function getLabel(): string
    {
        return match ($this) {
            self::SangatBaik => 'Sangat Baik',
            self::Baik => 'Baik',
            self::Cukup => 'Cukup',
            self::KurangBaik => 'Kurang Baik',
        };
    }
}
