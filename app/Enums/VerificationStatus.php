<?php

namespace App\Enums;

enum VerificationStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Diverifikasi',
            self::Verified => 'Valid',
            self::Rejected => 'Tidak Valid',
        };
    }
}
