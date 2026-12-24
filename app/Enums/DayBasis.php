<?php

namespace App\Enums;

enum DayBasis: string
{
    case Working = 'working_days';
    case Calendar = 'calendar_days';

    public function label(): string
    {
        return $this === self::Working ? 'Hari Kerja' : 'Hari Kalender';
    }
}
