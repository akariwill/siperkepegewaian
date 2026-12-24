<?php

namespace App\Enums;

enum UserRole: string
{
    case Pegawai = 'pegawai';
    case AdminKepegawaian = 'admin_kepegawaian';
    case PejabatBerwenang = 'pejabat_berwenang';
    case SystemAdmin = 'system_admin';

    public function label(): string
    {
        return match ($this) {
            self::Pegawai => 'Pegawai',
            self::AdminKepegawaian => 'Admin Kepegawaian',
            self::PejabatBerwenang => 'Pejabat Berwenang',
            self::SystemAdmin => 'Administrator Sistem',
        };
    }

    public function dashboardRouteName(): string
    {
        return match ($this) {
            self::Pegawai => 'dashboard.pegawai',
            self::AdminKepegawaian => 'dashboard.admin-kepegawaian',
            self::PejabatBerwenang => 'dashboard.pejabat-berwenang',
            self::SystemAdmin => 'dashboard.system-admin',
        };
    }
}
