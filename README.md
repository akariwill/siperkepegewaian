# SIPERKEPEGAWAIAN

**Sistem Informasi Pengajuan dan Monitoring Usulan Kepegawaian Berbasis Web pada Dinas PUPR Kota Palembang.**

Aplikasi Laravel untuk mengelola proses internal usulan kepegawaian dari pengajuan, pemeriksaan dokumen, verifikasi, perbaikan, persetujuan/finalisasi bila diperlukan, penerusan bila diperlukan, penerimaan hasil, monitoring, sampai penyelesaian.

Dokumentasi instalasi, workflow, role, dan catatan validasi tersedia di **[README_FINAL.md](README_FINAL.md)**. Traceability requirement tersedia di **[docs/TRACEABILITY_FINAL.md](docs/TRACEABILITY_FINAL.md)**.

## Prinsip penting

- **Master Data Pegawai** adalah sumber data pegawai terpusat untuk modul terkait.
- Empat role dipisahkan: Pegawai, Admin Kepegawaian, Pejabat Berwenang, dan Administrator Sistem.
- Tahapan workflow mengikuti konfigurasi jenis layanan; approval, surat, penerusan, dan hasil eksternal tidak dipaksakan ke semua layanan.
- Dokumen kepegawaian disimpan privat dan diakses melalui controller berotorisasi.
- Sistem merupakan sistem internal Dinas dan tidak menggantikan SIASN/BKPSDM/BKN maupun layanan TTE resmi.

## Quick start

```bash
cp .env.example .env
composer install
php artisan key:generate
# sesuaikan DB_* pada .env
php artisan migrate --seed
npm ci
npm run build
php artisan optimize:clear
php artisan serve
```

Untuk membuat akun bootstrap Administrator Sistem pada instalasi baru, isi `SEED_SYSTEM_ADMIN_EMAIL` dan `SEED_SYSTEM_ADMIN_PASSWORD` pada `.env` sebelum menjalankan seeder. Seeder normal **tidak membuat akun contoh** secara otomatis.
