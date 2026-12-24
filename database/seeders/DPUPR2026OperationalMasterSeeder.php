<?php

namespace Database\Seeders;

use App\Enums\DayBasis;
use App\Enums\EmploymentStatus;
use App\Models\LeaveType;
use App\Models\PromotionPeriod;
use Illuminate\Database\Seeder;

class DPUPR2026OperationalMasterSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedLeaveTypes();
        $this->seedPromotionPeriods();
    }

    private function seedLeaveTypes(): void
    {
        /*
         * Jenis cuti mengikuti kategori PNS dan PPPK yang dipublikasikan BKN.
         *
         * Catatan:
         * - max_days = null digunakan untuk jenis cuti yang batasnya dinyatakan
         *   dalam bulan/keadaan tertentu atau ditentukan pejabat berwenang,
         *   karena schema aplikasi saat ini hanya mendukung batas dalam hari.
         * - Cuti Tahunan menggunakan 12 hari kerja.
         * - Cuti Bersama dipelihara di tabel holidays sebagai tanggal non-kerja;
         *   record LeaveType tetap disediakan agar layanan memiliki kategori yang jelas.
         */

        $leaveTypes = [
            // =========================
            // PNS
            // =========================
            [
                'PNS-TAHUNAN',
                'Cuti Tahunan',
                EmploymentStatus::Pns,
                12,
                DayBasis::Working,
                'Hak cuti tahunan PNS/CPNS adalah 12 hari kerja setelah memenuhi masa kerja sesuai ketentuan.'
            ],
            [
                'PNS-BESAR',
                'Cuti Besar',
                EmploymentStatus::Pns,
                null,
                DayBasis::Calendar,
                'PNS yang memenuhi persyaratan berhak atas cuti besar paling lama 3 bulan. Batas berbasis bulan belum dimodelkan secara khusus pada schema aplikasi.'
            ],
            [
                'PNS-SAKIT',
                'Cuti Sakit',
                EmploymentStatus::Pns,
                null,
                DayBasis::Calendar,
                'Durasi mengikuti kondisi medis dan ketentuan pemberian cuti; batas tidak dimodelkan sebagai satu angka tetap.'
            ],
            [
                'PNS-MELAHIRKAN',
                'Cuti Melahirkan',
                EmploymentStatus::Pns,
                null,
                DayBasis::Calendar,
                'Untuk kelahiran anak pertama sampai dengan ketiga saat menjadi PNS; lamanya cuti 3 bulan.'
            ],
            [
                'PNS-ALASAN-PENTING',
                'Cuti Karena Alasan Penting',
                EmploymentStatus::Pns,
                null,
                DayBasis::Calendar,
                'Lama cuti ditentukan oleh pejabat yang berwenang, paling lama 1 bulan.'
            ],
            [
                'PNS-BERSAMA',
                'Cuti Bersama',
                EmploymentStatus::Pns,
                null,
                DayBasis::Calendar,
                'Tanggal cuti bersama ditetapkan pemerintah dan dikelola pada master Hari Libur/Cuti Bersama.'
            ],
            [
                'PNS-CLTN',
                'Cuti di Luar Tanggungan Negara',
                EmploymentStatus::Pns,
                null,
                DayBasis::Calendar,
                'Dapat diberikan paling lama 3 tahun dan dapat diperpanjang paling lama 1 tahun sesuai ketentuan. Schema aplikasi belum memiliki satuan bulan/tahun.'
            ],

            // =========================
            // PPPK
            // =========================
            [
                'PPPK-TAHUNAN',
                'Cuti Tahunan',
                EmploymentStatus::Pppk,
                12,
                DayBasis::Working,
                'PPPK yang memenuhi persyaratan berhak atas cuti tahunan paling lama 12 hari kerja.'
            ],
            [
                'PPPK-SAKIT',
                'Cuti Sakit',
                EmploymentStatus::Pppk,
                null,
                DayBasis::Calendar,
                'Durasi mengikuti kondisi sakit dan ketentuan pemberian cuti PPPK.'
            ],
            [
                'PPPK-MELAHIRKAN',
                'Cuti Melahirkan',
                EmploymentStatus::Pppk,
                null,
                DayBasis::Calendar,
                'Untuk kelahiran anak pertama sampai dengan ketiga saat menjadi PPPK; paling lama 3 bulan.'
            ],
            [
                'PPPK-BERSAMA',
                'Cuti Bersama',
                EmploymentStatus::Pppk,
                null,
                DayBasis::Calendar,
                'PPPK mengikuti ketentuan cuti bersama yang ditetapkan pemerintah.'
            ],
        ];

        foreach ($leaveTypes as [
            $code,
            $name,
            $employmentStatus,
            $maxDays,
            $dayBasis,
            $notes
        ]) {
            LeaveType::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'employment_status' => $employmentStatus,
                    'max_days' => $maxDays,
                    'day_basis' => $dayBasis,
                    'notes' => $notes,
                    'is_active' => true,
                ]
            );
        }
    }

    private function seedPromotionPeriods(): void
    {
        /*
         * Peraturan BKN Nomor 4 Tahun 2025 menetapkan periodisasi kenaikan
         * pangkat PNS pada setiap tanggal 1 Januari s.d. 1 Desember.
         * Berlaku mulai 1 Oktober 2025, sehingga untuk tahun 2026 terdapat
         * 12 periode.
         *
         * Schema aplikasi menyimpan nomor bulan + nama periode, sehingga
         * periode dibuat deterministik dan tidak bergantung pada now().
         */

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        foreach ($months as $monthNumber => $monthName) {
            PromotionPeriod::query()->updateOrCreate(
                ['month_number' => $monthNumber],
                [
                    'name' => 'Periode ' . $monthName,
                    'is_active' => true,
                ]
            );
        }
    }
}
