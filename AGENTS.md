# AGENTS.md — Panduan Codebase SIPERKEPEGAWAIAN

Panduan ringkas untuk sesi coding berikutnya pada repositori **SIPERKEPEGAWAIAN** (Sistem Informasi Pengajuan dan Monitoring Usulan Kepegawaian Berbasis Web — Dinas PUPR Kota Palembang).

## 1. Ringkasan Project & Tech Stack

- **Tujuan:** Mengelola alur internal usulan kepegawaian (pengajuan, unggah & verifikasi dokumen, revisi, persetujuan pejabat, finalisasi surat DOCX/PDF, penerusan, hasil eksternal, monitoring, notifikasi, audit trail, laporan, cuti, penilaian kinerja). **Bukan** pengganti SIASN/BKPSDM/BKN, payroll, absensi, atau TTE resmi.
- **Backend:** PHP `^8.3` (target README: PHP 8.4), Laravel `^13.17`, Laravel Fortify `^1.39` (autentikasi + 2FA/passkeys table), Eloquent ORM, Tinker `^3.0`.
- **Frontend:** Blade templates, Bootstrap `^5.3.8`, Bootstrap Icons `^1.13.1`, `@popperjs/core ^2.11.8`, Vite `^8.0.0`, `laravel-vite-plugin ^3.1`. (`@tailwindcss/vite` & `tailwindcss ^4.0.0` ada di `devDependencies`, tetapi `vite.config.js` belum mengaktifkannya.)
- **Database:** MySQL (default `.env.example`: port `3308`, DB `siper_kepegawaian`, locale `id`, timezone `Asia/Jakarta`). Testing memakai SQLite `:memory:` (`phpunit.xml`).
- **Testing & Tooling:** PHPUnit `^12.5.12`, Laravel Pint `^1.27`, Laravel Pail `^1.2.5`, Mockery `^1.6`.

## 2. Peta Struktur Folder Penting

```text
app/
├── Actions/Fortify/         # Aksi autentikasi Fortify (password, profil, dll.)
├── Enums/                   # UserRole, ProposalStatus, ApprovalDecision, DayBasis, EmploymentStatus, LetterStatus, VerificationStatus
├── Http/
│   ├── Controllers/         # Controller utama + Master/ + System/
│   └── Middleware/          # RoleMiddleware ('role'), EnsureActiveUser ('active')
├── Models/                  # 22 Eloquent models (User, Employee, Proposal, Letter, dll.)
├── Notifications/           # Notifikasi (mis. ProposalStatusChanged)
├── Policies/                # EmployeePolicy, PerformanceAssessmentPolicy, ProposalPolicy
└── Services/                # Business logic terpusat (ProposalWorkflowService, dll.)
    ├── Imports/             # LegacyXlsReader.php
    └── Letters/             # DocxTemplate.php, DocxUpload.php, LetterData.php
bootstrap/app.php            # Registrasi routing, alias middleware ('role', 'active'), exception JSON
database/
├── migrations/              # 13 migration (users/2FA/passkeys/role, organisasi, master layanan, transaksi usulan, dokumen pendukung, versi surat)
└── seeders/                 # MasterDataSeeder, DPUPR2026*Seeder, UserSeeder, AuthoritySeeder
docs/                        # EMPLOYEE_IMPORT.md, IMPLEMENTASI.md, TRACEABILITY_FINAL.md, VALIDATION_FINAL.md
resources/views/             # 19 subfolder Blade views (proposals, letters, finalisasi-surat, employees, master, system, dll.)
routes/web.php               # Seluruh route web terproteksi middleware ['auth', 'active'] & 'role:...'
tests/Feature/               # 14 file Feature test (workflow, auth, RBAC, import, DOCX, lookup, dokumen)
tests/Unit/                  # Unit tests
```

## 3. Arsitektur, Pola Desain & Konvensi Wajib

- **Service-Layer Architecture:** Controller tipis; business logic kompleks berada di `app/Services/` (terutama `ProposalWorkflowService.php`).
- **Role-Based Access Control (RBAC):**
  - 4 role via enum `App\Enums\UserRole`: `pegawai`, `admin_kepegawaian`, `pejabat_berwenang`, `system_admin`.
  - Middleware `active` (`EnsureActiveUser`) otomatis logout user non-aktif.
  - Middleware `role:...` (`RoleMiddleware`) membatasi akses route; otorisasi granular menggunakan Policy (`ProposalPolicy`, `EmployeePolicy`, `PerformanceAssessmentPolicy`).
  - `system_admin` **tidak** punya akses ke `ProposalPolicy::viewAny` / `view` (pemisahan tugas).
- **Transaksi & Audit:** Perubahan state penting selalu dibungkus `DB::transaction(...)` dan dicatat melalui `AuditService` ke `audit_logs` serta `ProposalStatusHistory`.
- **Dokumen Privat:** Semua dokumen usulan, surat, hasil eksternal, dan file sementara import disimpan di filesystem privat (`storage/app/private/...`) dan hanya diakses lewat controller berotorisasi.
- **Reusable Employee Lookup:** Gunakan komponen Blade `<x-employee-lookup>` + endpoint `employees.lookup` (jangan merender seluruh Master Data Pegawai ke native `<select>`).
- **Do's & Don'ts:**
  - **DO** ikuti enum `ProposalStatus` dan `LetterStatus` untuk semua status usulan/surat.
  - **DO** gunakan `migrate`, bukan `migrate:fresh` pada database operasional.
  - **DO** validasi perubahan di `app/Services/` dan tambahkan/update test di `tests/Feature/`.
  - **DON'T** hardcode identitas/akun demo di seeder normal (gunakan env `SEED_SYSTEM_ADMIN_*` / `SEED_AUTHORITY_*`).
  - **DON'T** overwrite data pegawai yang sudah ada secara otomatis saat bulk import.

## 4. Ringkasan Modul Utama & Lokasi File Kunci

| Modul | Route / Prefix | Controller Utama | Service / Policy Terkait |
|---|---|---|---|
| Dashboard & Profil | `/dashboard`, `/profil`, `/notifikasi` | `DashboardController`, `ProfileController`, `NotificationController` | `DashboardService` |
| Usulan & Verifikasi | `/usulan`, `/usulan-baru`, `/usulan/{id}/verifikasi` | `ProposalController`, `ProposalReviewController`, `ProposalDocumentController` | `ProposalWorkflowService`, `ProposalDocumentService`, `ProposalPolicy` |
| Persetujuan, Penerusan & Hasil | `/usulan/{id}/keputusan`, `/penerusan`, `/hasil-eksternal` | `ApprovalController`, `ProposalForwardingController`, `ProposalResultController` | `ProposalWorkflowService` |
| Surat & Finalisasi DOCX/PDF | `/finalisasi-surat`, `/usulan/{id}/surat/*` | `LetterController` | `Services/Letters/{DocxTemplate,DocxUpload,LetterData}` |
| Master Pegawai & Bulk Import | `/master/employees`, `/master/employees/import`, `/pegawai/lookup`, `/pegawai/quick-add` | `Master/EmployeeController`, `Master/EmployeeImportController`, `EmployeeLookupController`, `EmployeeQuickAddController` | `EmployeeService`, `EmployeeImportService`, `DpuprRosterImport`, `EmployeeQuickAddService`, `Imports/LegacyXlsReader` |
| Master Referensi | `/master/{work-units,positions,proposal-types,leave-types,holidays,promotion-periods,authorities}` | `Master/*Controller` | `LeaveDurationService` |
| Penilaian Kinerja | `/penilaian-kinerja` | `PerformanceAssessmentController` | `PerformanceAssessmentPolicy` |
| Laporan & Export | `/laporan`, `/laporan/export` | `ReportController` | — |
| Sistem (Admin Sistem) | `/system/{users,settings,audit-logs}` | `System/{User,Setting,AuditLog}Controller` | `AuditService` |

## 5. Perintah Penting

```bash
# Setup awal (atau jalankan composer run setup)
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
npm ci && npm run build

# Development
php artisan serve
npm run dev

# Build & Clear Cache
npm run build
php artisan optimize:clear

# Testing (SQLite :memory:)
php artisan test
./vendor/bin/phpunit --filter ProposalWorkflowTest

# Code Formatting
./vendor/bin/pint
```

## 6. Catatan Area Sensitif & Batasan Teknis

1. **`ProposalWorkflowService.php` (~1.097 baris):** Jantung state machine usulan (draft → diajukan → verifikasi → perbaikan/revisi → menunggu persetujuan → disetujui → dalam proses → diteruskan → menunggu hasil → selesai/ditolak). Perubahan transisi status atau notifikasi di sini berdampak luas.
2. **Ekstensi PHP & Build:** Environment lokal memerlukan ekstensi `pdo_mysql`, `mbstring`, `dom`, `xml`, `xmlwriter`, `openssl`, `fileinfo`, `ctype`, `tokenizer`. Saat `docs/VALIDATION_FINAL.md` dibuat (Sep 2026), eksekusi runtime PHPUnit dan `npm run build` di environment packaging sempat terblokir ekstensi PHP / binding native Vite.
3. **Bulk Import Pegawai (`EmployeeImportService`):** Membatasi file ≤ 5 MB (`.csv`, `.xlsx`, `.xls`), maks 10.000 baris, validasi dua tahap (preview → confirm) dalam satu transaksi tanpa partial import, file sementara di `storage/app/private/employee-imports`.
4. **Authority Assignment (`hasCurrentAuthority`):** Pejabat Berwenang hanya dapat melihat/menyetujui usulan dan memfinalisasi surat sesuai delegasi aktif (`AuthorityAssignment`) pada jenis layanan terkait.
5. **Dokumentasi Legacy di Root:** Terdapat beberapa file README (`README.md`, `README_FINAL.md`, `README_DPUPR_V4.md`, `README_FINALISASI_SURAT.md`) dan dump SQL (`siper_kepegawaian_v2.sql`). Jadikan `README_FINAL.md` dan `AGENTS.md` ini sebagai acuan utama.
