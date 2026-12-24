<?php

namespace Database\Seeders;

use App\Models\Position;
use App\Models\ProposalRequirement;
use App\Models\ProposalType;
use App\Models\WorkUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DPUPR2026MasterCompletionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedWorkUnits();
            $this->seedPositions();
            $this->seedProposalRequirements();
        });
    }

    private function seedWorkUnits(): void
    {
        // Canonical organizational hierarchy taken from the uploaded
        // Struktur Organisasi DPUPR 2026. No employee is reassigned here.
        $units = [
            ['DINAS', 'Dinas Pekerjaan Umum dan Penataan Ruang Kota Palembang', 'organisasi', null],

            ['SEKRETARIAT', 'Sekretariat', 'sekretariat', 'DINAS'],

            ['SDA-IRIGASI-LIMBAH', 'Bidang SDA, Irigasi dan Limbah', 'bidang', 'DINAS'],
            ['BINA-MARGA', 'Bidang Bina Marga', 'bidang', 'DINAS'],
            ['SARPRAS', 'Bidang Sarana dan Prasarana', 'bidang', 'DINAS'],
            ['TATA-BANGUNAN', 'Bidang Tata Bangunan', 'bidang', 'DINAS'],
            ['PENATAAN-RUANG', 'Bidang Penataan Ruang', 'bidang', 'DINAS'],
            ['BINA-KONSTRUKSI', 'Bidang Bina Konstruksi', 'bidang', 'DINAS'],

            ['JFT', 'Jabatan Fungsional', 'fungsional', 'DINAS'],

            ['UPTD', 'Unit Pelaksana Teknis Daerah (UPTD)', 'uptd', 'DINAS'],
            ['UPTD-PAL', 'UPTD Pengelolaan Air Limbah', 'uptd', 'UPTD'],
            ['UPTD-BUKIT-KECIL', 'UPTD Kec. Bukit Kecil', 'uptd', 'UPTD'],
            ['UPTD-KERTAPATI', 'UPTD Kec. Kertapati', 'uptd', 'UPTD'],
            ['UPTD-SAKO', 'UPTD Kec. Sako', 'uptd', 'UPTD'],
            ['UPTD-SU-I', 'UPTD Kec. SU I', 'uptd', 'UPTD'],
            ['UPTD-SUKARAMI', 'UPTD Kec. Sukarami', 'uptd', 'UPTD'],
            ['UPTD-AAL', 'UPTD Kec. AAL', 'uptd', 'UPTD'],
            ['UPTD-GANDUS', 'UPTD Kec. Gandus', 'uptd', 'UPTD'],
            ['UPTD-IT-I', 'UPTD Kec. IT I', 'uptd', 'UPTD'],
            ['UPTD-SEMATANG-BORANG', 'UPTD Kec. Sematang Borang', 'uptd', 'UPTD'],
            ['UPTD-KALIDONI', 'UPTD Kec. Kalidoni', 'uptd', 'UPTD'],
            ['UPTD-KEMUNING', 'UPTD Kec. Kemuning', 'uptd', 'UPTD'],
            ['UPTD-IT-II-III', 'UPTD Kec. IT II dan Kec. IT III', 'uptd', 'UPTD'],
            ['UPTD-IB-II', 'UPTD Kec. IB II', 'uptd', 'UPTD'],
            ['UPTD-SU-II', 'UPTD Kec. SU II', 'uptd', 'UPTD'],
            ['UPTD-IB-I', 'UPTD Kec. IB I', 'uptd', 'UPTD'],
            ['UPTD-PLAJU', 'UPTD Kec. Plaju', 'uptd', 'UPTD'],
        ];

        foreach ($units as [$code, $name, $type, $parentCode]) {
            $parentId = $parentCode
                ? WorkUnit::query()->where('code', $parentCode)->value('id')
                : null;

            WorkUnit::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'type' => $type,
                    'parent_id' => $parentId,
                    'is_active' => true,
                ]
            );
        }
    }

    private function seedPositions(): void
    {
        // Positions explicitly visible in the uploaded 2026 organization chart.
        $positions = [
            ['KEPALA-DINAS', 'Kepala Dinas', 'pimpinan'],
            ['SEKRETARIS-DINAS', 'Sekretaris Dinas', 'administrator'],

            ['KABID-SDA-IRIGASI-LIMBAH', 'Kepala Bidang SDA, Irigasi dan Limbah', 'pimpinan_bidang'],
            ['KABID-BINA-MARGA', 'Kepala Bidang Bina Marga', 'pimpinan_bidang'],
            ['KABID-SARPRAS', 'Kepala Bidang Sarana dan Prasarana', 'pimpinan_bidang'],
            ['KABID-TATA-BANGUNAN', 'Kepala Bidang Tata Bangunan', 'pimpinan_bidang'],
            ['KABID-PENATAAN-RUANG', 'Kepala Bidang Penataan Ruang', 'pimpinan_bidang'],
            ['KABID-BINA-KONSTRUKSI', 'Kepala Bidang Bina Konstruksi', 'pimpinan_bidang'],

            ['KUPTD-PAL', 'Plt. Kepala UPTD Pengelolaan Air Limbah', 'pimpinan_unit'],
            ['KUPTD-IT-I', 'Kepala UPTD Kec. IT I', 'pimpinan_unit'],
            ['KUPTD-BUKIT-KECIL', 'Kepala UPTD Kec. Bukit Kecil', 'pimpinan_unit'],
            ['KUPTD-KERTAPATI', 'Kepala UPTD Kec. Kertapati', 'pimpinan_unit'],
            ['KUPTD-SAKO', 'Kepala UPTD Kec. Sako', 'pimpinan_unit'],
            ['KUPTD-SU-I', 'Kepala UPTD Kec. SU I', 'pimpinan_unit'],
            ['KUPTD-SUKARAMI', 'Kepala UPTD Kec. Sukarami', 'pimpinan_unit'],
            ['KUPTD-AAL', 'Kepala UPTD Kec. AAL', 'pimpinan_unit'],
            ['KUPTD-GANDUS', 'Kepala UPTD Kec. Gandus', 'pimpinan_unit'],
            ['KUPTD-SEMATANG-BORANG', 'Kepala UPTD Kec. Sematang Borang', 'pimpinan_unit'],
            ['KUPTD-KALIDONI', 'Kepala UPTD Kec. Kalidoni', 'pimpinan_unit'],
            ['KUPTD-KEMUNING', 'Kepala UPTD Kec. Kemuning', 'pimpinan_unit'],
            ['KUPTD-IT-II-III', 'Kepala UPTD Kec. IT II dan Kec. IT III', 'pimpinan_unit'],
            ['KUPTD-IB-II', 'Kepala UPTD Kec. IB II', 'pimpinan_unit'],
            ['KUPTD-SU-II', 'Plt. Kepala UPTD Kec. SU II', 'pimpinan_unit'],
            ['KUPTD-IB-I', 'Plt. Kepala UPTD Kec. IB I', 'pimpinan_unit'],
            ['KUPTD-PLAJU', 'Kepala UPTD Kec. Plaju', 'pimpinan_unit'],

            ['KASUBBAG-UMUM-KEP', 'Kepala Sub Bagian Umum dan Kepegawaian', 'administrator'],
            ['KASUBBAG-KEUANGAN', 'Kepala Sub Bagian Keuangan', 'administrator'],
            ['PLT-KASUBBAG-PERENCANAAN', 'Plt. Kepala Sub Bagian Perencanaan dan Pelaporan', 'administrator'],

            ['KASUBBAG-TU-PAL', 'Kepala Sub Bagian Tata Usaha UPTD Pengelolaan Air Limbah', 'administrator'],
            ['KASUBBAG-TU-BUKIT-KECIL', 'Kepala Sub Bagian TU UPTD Kec. Bukit Kecil', 'administrator'],
            ['PLT-KASUBBAG-TU-KERTAPATI', 'Plt. Kepala Sub Bagian TU UPTD Kec. Kertapati', 'administrator'],
            ['KASUBBAG-TU-SAKO', 'Kepala Sub Bagian TU UPTD Kec. Sako', 'administrator'],
            ['KASUBBAG-TU-SU-I', 'Kepala Sub Bagian TU UPTD Kec. SU I', 'administrator'],
            ['KASUBBAG-TU-SUKARAMI', 'Kepala Sub Bagian TU UPTD Kec. Sukarami', 'administrator'],
            ['KASUBBAG-TU-AAL', 'Kepala Sub Bagian TU UPTD Kec. AAL', 'administrator'],
            ['KASUBBAG-TU-GANDUS', 'Kepala Sub Bagian TU UPTD Kec. Gandus', 'administrator'],
            ['KASUBBAG-TU-IT-I', 'Kepala Sub Bagian TU UPTD Kec. IT I', 'administrator'],
            ['KASUBBAG-TU-SEMATANG-BORANG', 'Kepala Sub Bagian TU UPTD Kec. Sematang Borang', 'administrator'],
            ['KASUBBAG-TU-KALIDONI', 'Kepala Sub Bagian TU UPTD Kec. Kalidoni', 'administrator'],
            ['KASUBBAG-TU-KEMUNING', 'Kepala Sub Bagian TU UPTD Kec. Kemuning', 'administrator'],
            ['PLT-KASUBBAG-TU-IT-II-III', 'Plt. Kepala Sub Bagian TU UPTD Kec. IT II, IT III', 'administrator'],
            ['KASUBBAG-TU-IB-II', 'Kepala Sub Bagian TU UPTD Kec. IB II', 'administrator'],
            ['KASUBBAG-TU-SU-II', 'Kepala Sub Bagian TU UPTD Kec. SU II', 'administrator'],
            ['KASUBBAG-TU-IB-I', 'Kepala Sub Bagian TU UPTD Kec. IB I', 'administrator'],
            ['KASUBBAG-TU-PLAJU', 'Kepala Sub Bagian TU UPTD Kec. Plaju', 'administrator'],

            ['JFT-TEKNIK-PENGAIRAN', 'Teknik Pengairan Ahli Muda', 'fungsional'],
            ['JFT-TEKNIK-PL', 'Teknik Penyehatan Lingkungan Ahli Muda', 'fungsional'],
            ['JFT-TEKNIK-JALAN-JEMBATAN', 'Teknik Jalan dan Jembatan Ahli Muda', 'fungsional'],
            ['JFT-PENGADAAN', 'Pengelola Pengadaan Barang/Jasa Ahli Muda', 'fungsional'],
            ['JFT-TEKNIK-TATA-BANGUNAN', 'Teknik Tata Bangunan dan Perumahan Ahli Muda', 'fungsional'],
            ['JFT-PENATA-RUANG', 'Penata Ruang Ahli Muda', 'fungsional'],
            ['JFT-PEMBINA-JASA-KONSTRUKSI', 'Pembina Jasa Konstruksi Ahli Muda', 'fungsional'],

            ['STAF', 'Staf/Pelaksana', 'pelaksana'],
            ['ADMIN-KEPEGAWAIAN', 'Pengelola Kepegawaian', 'pelaksana'],
        ];

        foreach ($positions as [$code, $name, $level]) {
            Position::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'level' => $level,
                    'is_active' => true,
                ]
            );
        }
    }

    private function seedProposalRequirements(): void
    {
        /*
         * IMPORTANT:
         * The uploaded organization chart does NOT contain official document
         * requirement/SOP information. Therefore this section is an operational
         * BASELINE, not a claim of the official PUPR SOP.
         *
         * Replace/adjust the rows below once the official requirement list is
         * available. We intentionally keep required=false for draft items to
         * prevent the system from blocking submissions based on unverified rules.
         */

        $matrix = [
            'KP' => [
                [
                    'SK Pangkat Terakhir',
                    'SK pangkat terakhir pegawai.',
                    'pdf',
                    2048,
                    true,
                    false,
                    1,
                ],
                [
                    'Dokumen Penilaian Kinerja',
                    'Dokumen/rekam penilaian kinerja sesuai periode yang dikonfigurasi.',
                    'pdf',
                    2048,
                    false,
                    true,
                    2,
                ],
            ],

            'KGB' => [
                [
                    'SK Pangkat Terakhir',
                    'Dokumen pangkat terakhir.',
                    'pdf',
                    2048,
                    false,
                    false,
                    1,
                ],
                [
                    'SK Kenaikan Gaji Berkala Terakhir',
                    'Dokumen KGB terakhir bila tersedia.',
                    'pdf',
                    2048,
                    false,
                    false,
                    2,
                ],
            ],

            'MUTASI' => [
                [
                    'Surat Usulan Mutasi',
                    'Surat pengusulan mutasi/perpindahan pegawai.',
                    'pdf',
                    2048,
                    false,
                    false,
                    1,
                ],
                [
                    'Dokumen Pendukung Mutasi',
                    'Dokumen pendukung sesuai jenis mutasi.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    2,
                ],
            ],

            'JABATAN' => [
                [
                    'Surat Usulan Jabatan',
                    'Dokumen pengusulan pengangkatan/perpindahan jabatan.',
                    'pdf',
                    2048,
                    false,
                    false,
                    1,
                ],
                [
                    'Dokumen Pendukung Jabatan',
                    'Dokumen pendukung sesuai jenis jabatan.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    2,
                ],
            ],

            'GELAR' => [
                [
                    'Ijazah',
                    'Salinan ijazah pendidikan terakhir.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    1,
                ],
                [
                    'Transkrip Nilai',
                    'Salinan transkrip nilai pendidikan.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    2,
                ],
                [
                    'Dokumen Pendukung Pencantuman Gelar',
                    'Dokumen pendukung lain sesuai layanan.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    3,
                ],
            ],

            'TUGAS-BELAJAR' => [
                [
                    'Surat/Permohonan Tugas Belajar',
                    'Dokumen pengajuan tugas belajar.',
                    'pdf',
                    2048,
                    false,
                    false,
                    1,
                ],
                [
                    'Surat Keterangan/Acceptance Letter',
                    'Bukti penerimaan atau dokumen dari institusi pendidikan jika tersedia.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    2,
                ],
                [
                    'Dokumen Pendukung Tugas Belajar',
                    'Dokumen pendukung lain sesuai ketentuan.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    3,
                ],
            ],

            'IZIN-BELAJAR' => [
                [
                    'Surat Permohonan Izin Belajar',
                    'Dokumen pengajuan izin belajar.',
                    'pdf',
                    2048,
                    false,
                    false,
                    1,
                ],
                [
                    'Surat Keterangan/Acceptance Letter',
                    'Bukti penerimaan dari institusi pendidikan jika tersedia.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    2,
                ],
            ],

            'CUTI' => [
                [
                    'Dokumen Pendukung Cuti',
                    'Bukti pendukung sesuai jenis/alasan cuti.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    1,
                ],
            ],

            'PENILAIAN-KINERJA' => [
                [
                    'Dokumen Pendukung Penilaian Kinerja',
                    'Dokumen pendukung bila diperlukan oleh petugas.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    true,
                    1,
                ],
            ],

            'PENSIUN' => [
                [
                    'Surat Usulan Pensiun',
                    'Dokumen pengusulan pensiun.',
                    'pdf',
                    2048,
                    false,
                    false,
                    1,
                ],
                [
                    'Dokumen Pendukung Pensiun',
                    'Dokumen identitas/kepegawaian yang diperlukan oleh layanan.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    2,
                ],
            ],

            'PENGHARGAAN' => [
                [
                    'Surat Usulan Penghargaan',
                    'Dokumen pengusulan penghargaan.',
                    'pdf',
                    2048,
                    false,
                    false,
                    1,
                ],
                [
                    'Bukti/Dasar Penghargaan',
                    'Dokumen pendukung penghargaan.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    2,
                ],
            ],

            'PERUBAHAN-DATA' => [
                [
                    'Dokumen Identitas/Pendukung',
                    'Dokumen yang menjadi dasar perubahan data.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    1,
                ],
            ],

            'LAINNYA' => [
                [
                    'Surat Usulan',
                    'Dokumen pengusulan layanan kepegawaian lainnya.',
                    'pdf',
                    2048,
                    false,
                    false,
                    1,
                ],
                [
                    'Dokumen Pendukung Administrasi',
                    'Dokumen pendukung sesuai substansi layanan.',
                    'pdf,jpg,jpeg,png',
                    2048,
                    false,
                    false,
                    2,
                ],
            ],
        ];

        foreach ($matrix as $proposalCode => $requirements) {
            $proposalType = ProposalType::query()
                ->where('code', $proposalCode)
                ->first();

            if (!$proposalType) {
                continue;
            }

            foreach (
                $requirements
                as [$name, $description, $extensions, $maxKb, $required, $requiresPerformance, $sortOrder]
            ) {
                $proposalType->requirements()->updateOrCreate(
                    ['name' => $name],
                    [
                        'description' => $description,
                        'allowed_extensions' => $extensions,
                        'max_kb' => $maxKb,
                        'is_required' => $required,
                        'requires_performance' => $requiresPerformance,
                        'performance_years' => $requiresPerformance ? 2 : 1,
                        'sort_order' => $sortOrder,
                        'is_active' => true,
                    ]
                );
            }

            // Disable only the generic placeholder if it has never been used.
            $generic = ProposalRequirement::query()
                ->where('proposal_type_id', $proposalType->id)
                ->where('name', 'Dokumen Pendukung Administrasi')
                ->first();

            if (
                $generic instanceof ProposalRequirement
                && ! $generic->documents()->exists()
            ) {
                $generic->update([
                    'is_active' => false,
                ]);
            }
        }
    }
}