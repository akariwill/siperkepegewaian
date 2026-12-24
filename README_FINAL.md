# README FINAL — SIPERKEPEGAWAIAN

## 1. Project

**SIPERKEPEGAWAIAN**  
**Sistem Informasi Pengajuan dan Monitoring Usulan Kepegawaian Berbasis Web pada Dinas PUPR Kota Palembang**

## 2. Tujuan

Aplikasi mendukung pengelolaan proses internal usulan kepegawaian secara terintegrasi: pengajuan, persyaratan/dokumen, pemeriksaan, verifikasi, koreksi dan pengajuan kembali, persetujuan ketika diperlukan, finalisasi surat ketika diperlukan, penerusan ketika diperlukan, pencatatan hasil eksternal ketika diperlukan, monitoring, riwayat status, notifikasi, audit trail, laporan, cuti, dan penilaian kinerja.

Sistem tidak dimaksudkan untuk menggantikan SIASN, BKPSDM, BKN, sistem payroll, absensi, atau layanan tanda tangan elektronik resmi.

## 3. Technology stack

- Laravel 13
- PHP 8.3+ (target project: PHP 8.4)
- MySQL
- Laravel Fortify
- Eloquent ORM
- Blade
- Bootstrap 5
- Vite
- PHPUnit 12

## 4. Requirements

Disarankan:

- PHP 8.4 dengan ekstensi yang dibutuhkan Laravel dan testing, termasuk `pdo_mysql`, `mbstring`, `dom`, `xml`, `xmlwriter`, `openssl`, `fileinfo`, `ctype`, dan `tokenizer`.
- Composer 2.
- MySQL/MariaDB yang kompatibel dengan Laravel 13.
- Node.js/npm yang kompatibel dengan dependency pada `package-lock.json`.

Environment penelitian sebelumnya menggunakan MySQL pada port `3308`; sesuaikan dengan instalasi lokal Anda.

## 5. Installation

Setelah ZIP diekstrak:

```bash
cd SIPERKEPEGAWAIAN
cp .env.example .env
composer install
php artisan key:generate
```

Jangan menyalin `.env` dari komputer lain. Buat `.env` lokal dari `.env.example`.

## 6. Environment setup

Contoh konfigurasi development lokal:

```dotenv
APP_NAME="SIPERKEPEGAWAIAN"
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3308
DB_DATABASE=siper_kepegawaian
DB_USERNAME=root
DB_PASSWORD=
```

Gunakan kredensial database yang sesuai komputer/server masing-masing. Jangan commit atau mendistribusikan `.env` yang berisi secret.

## 7. Database setup

Buat database kosong, contoh:

```sql
CREATE DATABASE siper_kepegawaian CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Kemudian jalankan migration dan seeder.

## 8. Migration

```bash
php artisan migrate
```

Untuk instalasi baru yang membutuhkan master data awal:

```bash
php artisan migrate --seed
```

Jangan menggunakan `migrate:fresh` pada database operasional karena akan menghapus data.

## 9. Seeder

Seeder master membuat data awal yang aman, antara lain unit kerja awal, jabatan awal, 13 kelompok jenis layanan, baseline persyaratan dokumen yang dapat dikonfigurasi, jenis cuti, 12 periode kenaikan pangkat, dan system settings. Tahapan layanan yang tidak dijelaskan secara spesifik dalam wawancara menggunakan default konservatif dan harus disesuaikan Admin Kepegawaian berdasarkan SOP resmi.

Seeder normal **tidak membuat identitas contoh atau akun identitas contoh produksi**.

Untuk membuat satu akun bootstrap Administrator Sistem pada instalasi baru, isi sementara pada `.env`:

```dotenv
SEED_SYSTEM_ADMIN_NAME="Administrator Sistem"
SEED_SYSTEM_ADMIN_EMAIL=admin.internal@example.test
SEED_SYSTEM_ADMIN_PASSWORD="GANTI_DENGAN_PASSWORD_KUAT"
```

Lalu:

```bash
php artisan db:seed --class=UserSeeder
```

Setelah akun tersedia, kosongkan variabel bootstrap password dari `.env`. Akun operasional selanjutnya dikelola melalui modul Administrator Sistem sesuai hak akses.

Delegasi pejabat tidak dibuat otomatis. Jika benar-benar diperlukan saat bootstrap, `AuthoritySeeder` dapat menggunakan `SEED_AUTHORITY_*`, tetapi kewenangan nyata harus mengikuti dasar/pelimpahan resmi instansi.

## 10. Composer installation

```bash
composer install
```

Folder `vendor/` sengaja tidak disertakan di ZIP final agar dependency dipasang sesuai platform target.

## 11. NPM installation

```bash
npm ci
```

Folder `node_modules/` sengaja tidak disertakan di ZIP final.

## 12. Frontend build

```bash
npm run build
```

Untuk development:

```bash
npm run dev
```

## 13. Testing

```bash
php artisan test
```

Pemeriksaan tambahan yang berguna:

```bash
php artisan route:list
php artisan optimize:clear
composer validate
```

Test suite mencakup authentication/role, employee management, document access, leave/performance, proposal workflow, dan business rule yang diselaraskan dengan requirement.

## 14. Main features

- Authentication tanpa registrasi publik.
- Empat role dengan middleware dan backend policy/authorization.
- Master Data Pegawai terpusat.
- Master unit kerja, jabatan, jenis layanan, persyaratan aktif/nonaktif, cuti, periode kenaikan pangkat, kewenangan pejabat, dan konfigurasi sistem.
- Pengajuan usulan dengan draft, submit, return/correction, resubmit, verification, approval, processing, forwarding, external result, completion, dan rejection.
- Workflow berbasis konfigurasi jenis layanan.
- Dokumen privat berbasis persyaratan per layanan, dokumen pendukung tambahan multipel (nama/file/keterangan), versioning, verification status/note, dan akses berotorisasi.
- Approval dengan historical snapshot pejabat/jabatan/kapasitas/dasar kewenangan.
- Finalisasi surat dengan historical signer snapshot dan proteksi surat final dari edit biasa.
- Penerusan eksternal terstruktur.
- Hasil eksternal terstruktur.
- Cuti terintegrasi dengan proposal.
- Penilaian kinerja terstruktur dan requirement multi-year.
- Monitoring status/timeline.
- Internal database notification.
- Audit log.
- Laporan dengan filter periode, layanan, unit, pegawai, status, dan pejabat.

## 15. Employee Master usage

**Master Data Pegawai adalah single source of truth untuk data pegawai.**

Admin Kepegawaian dapat menambah, mencari, memfilter, melihat, mengubah, dan menonaktifkan pegawai. Data pegawai digunakan melalui foreign key/relationship pada proposal, cuti, penilaian kinerja, monitoring, dan laporan. Sistem tidak memelihara daftar pegawai hardcoded untuk dropdown produksi.

Pegawai yang sudah memiliki akun atau riwayat transaksi tidak dihapus secara sembarangan; gunakan status nonaktif untuk menjaga integritas historis.

## 16. Role overview

### Pegawai
- Melihat profil/data yang diizinkan.
- Membuat dan memperbaiki usulan miliknya.
- Mengunggah dokumen.
- Melihat status, catatan, riwayat, surat/hasil yang diizinkan.

### Admin Kepegawaian
- Mengelola proses operasional usulan.
- Verifikasi usulan/dokumen dan pengembalian untuk perbaikan.
- Mengelola Master Data Pegawai dan master operasional sesuai route yang diizinkan.
- Mencatat penerusan dan hasil eksternal.
- Menyusun surat hasil.
- Mengelola laporan dan penilaian kinerja.

### Pejabat Berwenang
- Melihat usulan dalam lingkup kewenangan aktif.
- Memberi keputusan ketika approval diperlukan.
- Melakukan finalisasi surat ketika memiliki kewenangan untuk jenis layanan tersebut.

### Administrator Sistem
- Mengelola akun/role, konfigurasi sistem, master yang diizinkan, dan audit log.
- Tidak otomatis mendapat akses ke isi proposal operasional/penilaian pegawai.

## Employee lookup/autocomplete

Pemilihan pegawai pada modul yang membutuhkan referensi ke Employee Master tidak menggunakan daftar `<select>` panjang. Form Penilaian Kinerja, pengaitan akun ke pegawai, dan filter pegawai pada laporan menggunakan pencarian nama/NIP ke Master Data Pegawai. Setelah dipilih, `employee_id`/`assessor_employee_id` tetap menjadi nilai relasi yang disimpan; NIP, jabatan, dan unit hanya ditampilkan sebagai informasi otomatis. Perilaku self-service usulan Pegawai tidak berubah: identitas pengusul tetap berasal dari akun yang sedang login.

## 17. Main workflow rules

Workflow utama mengikuti 13 status:

`Draft → Diajukan → Dalam Verifikasi → (Perlu Perbaikan → Diajukan Kembali) → Terverifikasi → Menunggu Persetujuan/Proses → Disetujui → Dalam Proses → Diteruskan → Menunggu Hasil → Selesai`, dengan `Ditolak/Tidak Dapat Diproses` sebagai terminal bila keputusan proses demikian.

Konfigurasi tahapan layanan bersifat dapat disesuaikan dengan SOP/kewenangan yang berlaku.

Baseline seeder sengaja menunjukkan beberapa pola berbeda tanpa mengklaim SOP resmi: Kenaikan Pangkat mengaktifkan penerusan + hasil eksternal, Cuti mengaktifkan persetujuan + surat, sementara layanan lain dimulai dengan konfigurasi konservatif yang dapat diubah.

Tidak semua jenis layanan melewati seluruh tahap. `proposal_types` menentukan:

- `requires_approval`
- `requires_letter`
- `requires_forwarding`
- `requires_external_result`

Aturan penting:

1. Approval hanya dilakukan jika layanan memerlukannya.
2. Surat final hanya diwajibkan untuk completion jika layanan memerlukan surat.
3. Penerusan hanya diwajibkan jika layanan memerlukannya.
4. Hasil eksternal hanya diwajibkan jika layanan memerlukannya.
5. Proposal tanpa kebutuhan surat dapat selesai tanpa membuat surat fiktif.
6. Finalisasi menggunakan Pejabat Berwenang, bukan hardcode Kepala Dinas.
7. Approval/finalisasi menyimpan snapshot konteks kewenangan pada saat tindakan dilakukan.
8. Surat berstatus `final` tidak dapat diubah melalui alur edit biasa.
9. Unit asal proposal disimpan sebagai snapshot transaksi agar history tidak berubah saat pegawai pindah unit.

## 18. Document management

Setiap jenis layanan mempunyai master persyaratan sendiri. Admin Kepegawaian dapat mengatur nama dokumen, wajib/opsional, ekstensi, ukuran maksimum, kebutuhan kinerja, jumlah periode kinerja, urutan, serta status aktif. Dokumen wajib yang aktif memblokir submit bila belum tersedia; dokumen opsional tidak.

Selain dokumen persyaratan, proposal mendukung **Dokumen Pendukung Tambahan** yang dapat ditambahkan lebih dari satu kali dengan nama dokumen, file, dan keterangan. Semua file tetap terhubung ke proposal, disimpan privat, mempunyai riwayat versi per jenis/nama dokumen, dan dapat diverifikasi individual oleh Admin Kepegawaian.

## 19. Important environment notes

- `storage/app` digunakan untuk dokumen privat. Jangan memindahkan dokumen ke folder publik tanpa authorization yang tepat.
- Pastikan permission `storage/` dan `bootstrap/cache/` sesuai environment server.
- `.env`, storage logs, cache runtime, `vendor/`, dan `node_modules/` tidak termasuk ZIP distribusi final.
- Setelah instalasi dependency, jalankan `php artisan optimize:clear` bila memindahkan environment.
- Untuk production gunakan HTTPS, kredensial database khusus, backup database/storage, serta kebijakan retensi audit yang disetujui instansi.
- Finalisasi pada aplikasi adalah pencatatan administratif. TTE tersertifikasi tetap harus menggunakan penyelenggara resmi yang dipilih instansi.

## 20. Known validation limitations pada environment packaging

Pada environment packaging ChatGPT yang digunakan untuk finalisasi source:

- PHP CLI tidak menyediakan seluruh extension yang diperlukan PHPUnit (`dom`, `mbstring`, `xmlwriter`) dan tidak menyediakan PDO database driver yang memadai untuk full database test, sehingga runtime PHPUnit dapat berstatus **BLOCKED BY ENVIRONMENT** walaupun source test tetap disertakan.
- Dependency `node_modules` dari source awal bersifat platform-specific dan tidak dipakai dalam ZIP final. Jika production Vite build tidak dapat dijalankan di environment packaging karena native binding platform, lakukan `npm ci` pada komputer target lalu `npm run build`.

Status validasi aktual packaging dicatat dalam respons penyerahan ZIP dan tidak boleh disamakan dengan klaim bahwa seluruh runtime test pasti lulus pada setiap environment.

## 21. Bulk Import Pegawai (opsional)

Admin Kepegawaian dapat mengimpor banyak pegawai melalui **Master Data Pegawai → Import Pegawai**. Fitur ini hanya mempercepat pengisian Employee Master dan **tidak mengubah Employee Master sebagai single source of truth**.

Format yang diterima: `.xlsx`, `.xls`, dan `.csv`, maksimal 5 MB. Sistem menyediakan template CSV dengan kolom:

`NIP | Nama | Pangkat/Golongan | Jabatan | Unit Kerja | Status Kepegawaian`

Alur import terdiri dari Download Template → Upload → Preview & Validasi → Confirm Import → Import Result. Sistem memvalidasi setiap baris, master Unit Kerja/Jabatan, status kepegawaian, NIP duplikat di file, dan NIP yang sudah ada pada database. Jika terdapat satu baris invalid/duplikat, seluruh import diblokir sampai file diperbaiki; tidak ada partial import atau silent overwrite.

File sementara disimpan pada private storage dan dihapus saat import berhasil/cancel. Aktivitas import masuk audit trail. Pegawai hasil import langsung menggunakan tabel `employees`, sehingga otomatis tersedia pada modul-modul yang telah terintegrasi dengan Employee Master. Pembuatan akun login Pegawai tetap dilakukan melalui Manajemen Akun dan tidak otomatis dibuat oleh import.

Detail teknis dan kebijakan validasi: `docs/EMPLOYEE_IMPORT.md`.
