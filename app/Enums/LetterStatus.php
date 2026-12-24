<?php

namespace App\Enums;

enum LetterStatus: string
{
    case Draft = 'draft';
    case Ready = 'ready';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Ready => 'Siap Difinalisasi',
            self::Final => 'Final',
        };
    }
}
