<?php

namespace Database\Seeders;

use App\Enums\DayBasis;
use App\Enums\EmploymentStatus;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\PromotionPeriod;
use App\Models\ProposalType;
use App\Models\SystemSetting;
use App\Models\WorkUnit;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['SEKRETARIAT', 'Sekretariat', 'sekretariat'],
            ['SDA', 'Bidang Sumber Daya Air', 'bidang'],
            ['IRIGASI-LIMBAH', 'Bidang Irigasi dan Limbah', 'bidang'],
            ['BINA-MARGA', 'Bidang Bina Marga', 'bidang'],
            ['SARPRAS', 'Bidang Sarana dan Prasarana', 'bidang'],
            ['TATA-BANGUNAN', 'Bidang Tata Bangunan', 'bidang'],
            ['PENATAAN-RUANG', 'Bidang Penataan Ruang', 'bidang'],
            ['BINA-KONSTRUKSI', 'Bidang Bina Konstruksi', 'bidang'],
            ['UPTD', 'Unit Pelaksana Teknis Daerah (UPTD)', 'uptd'],
        ];
        foreach ($units as [$code, $name, $type]) {
            WorkUnit::query()->updateOrCreate(['code' => $code], ['name' => $name, 'type' => $type, 'is_active' => true]);
        }

        foreach ([
            ['STAF', 'Staf/Pelaksana', 'pelaksana'],
            ['ADMIN-KP', 'Pengelola Kepegawaian', 'pelaksana'],
            ['SEKRETARIS', 'Sekretaris Dinas', 'administrator'],
            ['KEPALA-DINAS', 'Kepala Dinas', 'pimpinan'],
        ] as [$code, $name, $level]) {
            Position::query()->updateOrCreate(['code' => $code], ['name' => $name, 'level' => $level, 'is_active' => true]);
        }

        // Konfigurasi tahapan layanan bersifat dapat disesuaikan dengan SOP/kewenangan yang berlaku. Baseline seeder dibuat konservatif dan bukan klaim SOP resmi.
        $types = [
            // Hanya tahapan yang didukung eksplisit oleh wawancara yang diaktifkan sebagai baseline.
            // Tahapan layanan lain tetap dapat dikonfigurasi Admin Kepegawaian sesuai SOP resmi instansi.
            ['KP', 'Kenaikan Pangkat', false, false, true, true, false],
            ['KGB', 'Kenaikan Gaji Berkala', false, false, false, false, false],
            ['MUTASI', 'Mutasi/Perpindahan Pegawai', false, false, false, false, false],
            ['JABATAN', 'Pengangkatan atau Perpindahan dalam Jabatan', false, false, false, false, false],
            ['GELAR', 'Penyesuaian/Pencantuman Ijazah atau Gelar', false, false, false, false, false],
            ['TUGAS-BELAJAR', 'Tugas Belajar', false, false, false, false, false],
            ['IZIN-BELAJAR', 'Izin Belajar', false, false, false, false, false],
            ['CUTI', 'Cuti', true, true, false, false, true],
            ['PENILAIAN-KINERJA', 'Penilaian Kinerja Pegawai', false, false, false, false, false],
            ['PENSIUN', 'Pensiun', false, false, false, false, false],
            ['PENGHARGAAN', 'Penghargaan Kepegawaian', false, false, false, false, false],
            ['PERUBAHAN-DATA', 'Pembaruan/Perbaikan Data Kepegawaian', false, false, false, false, false],
            ['LAINNYA', 'Usulan Kepegawaian Lainnya', false, false, false, false, false],
        ];
        foreach ($types as [$code, $name, $approval, $letter, $forwarding, $externalResult, $leave]) {
            ProposalType::query()->updateOrCreate(['code' => $code], [
                'name' => $name,
                'description' => 'Konfigurasi persyaratan dan tahapan mengikuti kebutuhan layanan serta ketentuan yang berlaku.',
                'requires_approval' => $approval,
                'requires_letter' => $letter,
                'requires_forwarding' => $forwarding,
                'requires_external_result' => $externalResult,
                'is_leave' => $leave,
                'is_active' => true,
            ]);
        }

        $promotion = ProposalType::query()->where('code', 'KP')->firstOrFail();
        $promotion->requirements()->updateOrCreate(['name' => 'SK Pangkat Terakhir'], ['allowed_extensions' => 'pdf', 'max_kb' => 2048, 'is_required' => true, 'requires_performance' => false, 'performance_years' => 1, 'sort_order' => 1]);
        $promotion->requirements()->updateOrCreate(['name' => 'Dokumen Penilaian Kinerja'], ['description' => 'Periode kinerja mengikuti ketentuan layanan yang berlaku; konfigurasi awal memerlukan dua tahun sebelumnya.', 'allowed_extensions' => 'pdf', 'max_kb' => 2048, 'is_required' => false, 'requires_performance' => true, 'performance_years' => 2, 'sort_order' => 2]);
        $leaveProposal = ProposalType::query()->where('code', 'CUTI')->firstOrFail();
        $leaveProposal->requirements()->updateOrCreate(['name' => 'Dokumen Pendukung Cuti'], ['description' => 'Diwajibkan bila jenis/alasan cuti memerlukan bukti pendukung; petugas dapat mengubah konfigurasi.', 'allowed_extensions' => 'pdf,jpg,jpeg,png', 'max_kb' => 2048, 'is_required' => false, 'requires_performance' => false, 'performance_years' => 1, 'sort_order' => 1]);

        // Setiap layanan menggunakan arsitektur dokumen yang sama. Item generik berikut hanya baseline opsional, bukan klaim persyaratan hukum.
        ProposalType::query()->whereDoesntHave('requirements')->each(function (ProposalType $type): void {
            $type->requirements()->create([
                'name' => 'Dokumen Pendukung Administrasi',
                'description' => 'Kategori awal opsional. Admin Kepegawaian dapat mengganti atau menambah persyaratan sesuai ketentuan layanan yang berlaku.',
                'allowed_extensions' => 'pdf,jpg,jpeg,png',
                'max_kb' => 2048,
                'is_required' => false,
                'requires_performance' => false,
                'performance_years' => 1,
                'sort_order' => 1,
                'is_active' => true,
            ]);
        });

        foreach ([
            ['PNS-TAHUNAN', 'Cuti Tahunan', EmploymentStatus::Pns, 12, DayBasis::Working],
            ['PNS-SAKIT', 'Cuti Sakit', EmploymentStatus::Pns, null, DayBasis::Calendar],
            ['PNS-MELAHIRKAN', 'Cuti Melahirkan', EmploymentStatus::Pns, null, DayBasis::Calendar],
            ['PNS-ALASAN-PENTING', 'Cuti Karena Alasan Penting', EmploymentStatus::Pns, null, DayBasis::Calendar],
            ['PNS-BESAR', 'Cuti Besar', EmploymentStatus::Pns, null, DayBasis::Calendar],
            ['PPPK-TAHUNAN', 'Cuti Tahunan', EmploymentStatus::Pppk, 12, DayBasis::Working],
            ['PPPK-SAKIT', 'Cuti Sakit', EmploymentStatus::Pppk, null, DayBasis::Calendar],
            ['PPPK-MELAHIRKAN', 'Cuti Melahirkan', EmploymentStatus::Pppk, null, DayBasis::Calendar],
            ['PPPK-BERSAMA', 'Cuti Bersama', EmploymentStatus::Pppk, null, DayBasis::Calendar],
        ] as [$code, $name, $status, $maxDays, $basis]) {
            LeaveType::query()->updateOrCreate(['code' => $code], ['name' => $name, 'employment_status' => $status, 'max_days' => $maxDays, 'day_basis' => $basis, 'notes' => 'Batas dan persyaratan akhir diverifikasi petugas sesuai regulasi serta hak pegawai yang berlaku.', 'is_active' => true]);
        }

        foreach (range(1, 12) as $month) {
            PromotionPeriod::query()->updateOrCreate(['month_number' => $month], ['name' => now()->setMonth($month)->locale('id')->translatedFormat('F'), 'is_active' => true]);
        }

        foreach ([
            ['office_name', 'Dinas PUPR Kota Palembang', 'Nama Instansi', 'general'],
            ['office_address', 'Kota Palembang', 'Alamat Instansi', 'general'],
            ['document_max_kb', '5120', 'Batas umum dokumen (KB)', 'document'],
            ['tte_provider', '', 'Penyelenggara TTE Resmi', 'signature'],
        ] as [$key, $value, $label, $group]) {
            SystemSetting::query()->updateOrCreate(['key' => $key], compact('value', 'label', 'group'));
        }
    }
}
