<?php

namespace App\Enums;

enum ProposalStatus: string
{
    case Draft = 'draft';
    case Submitted = 'diajukan';
    case UnderVerification = 'dalam_verifikasi';
    case RevisionRequired = 'perlu_perbaikan';
    case Resubmitted = 'diajukan_kembali';
    case Verified = 'terverifikasi';
    case AwaitingApproval = 'menunggu_persetujuan';
    case Approved = 'disetujui';
    case InProcess = 'dalam_proses';
    case Forwarded = 'diteruskan';
    case AwaitingResult = 'menunggu_hasil';
    case Completed = 'selesai';
    case Rejected = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Diajukan',
            self::UnderVerification => 'Dalam Verifikasi',
            self::RevisionRequired => 'Perlu Perbaikan',
            self::Resubmitted => 'Diajukan Kembali',
            self::Verified => 'Terverifikasi',
            self::AwaitingApproval => 'Menunggu Persetujuan',
            self::Approved => 'Disetujui',
            self::InProcess => 'Dalam Proses',
            self::Forwarded => 'Diteruskan',
            self::AwaitingResult => 'Menunggu Hasil',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::RevisionRequired => 'warning',
            self::Rejected => 'danger',
            self::Completed, self::Approved => 'success',
            self::Submitted, self::Resubmitted, self::AwaitingApproval => 'primary',
            default => 'info',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Rejected], true);
    }
}
