# Catatan Implementasi dan Checklist Produksi

## Keputusan implementasi

- Dokumen usulan, penilaian kinerja, approval, penerusan, hasil eksternal, dan surat final disimpan pada disk `local` (privat) dan diakses melalui controller berotorisasi.
- Master Data Pegawai menjadi sumber data pegawai terpusat. Modul transaksi menggunakan relasi ke `employees`, bukan daftar pegawai hardcoded.
- Persetujuan tidak di-hardcode kepada Kepala Dinas. Pejabat harus memiliki `AuthorityAssignment` aktif sesuai jenis layanan/masa berlaku; kapasitas dan dasar kewenangan disnapshot saat keputusan/finalisasi.
- Workflow mengikuti konfigurasi jenis layanan (`requires_approval`, `requires_letter`, `requires_forwarding`, `requires_external_result`).
- Surat berstatus final tidak dapat diedit melalui alur biasa.
- Finalisasi surat pada aplikasi adalah pencatatan administratif. TTE tersertifikasi tetap mengikuti penyelenggara resmi instansi.
- Ekspor laporan menggunakan CSV agar tidak menambah dependency yang tidak dibutuhkan.

## Sebelum production

- Buat akun Administrator Sistem bootstrap dengan secret lokal sementara, lalu kelola akun selanjutnya dari aplikasi.
- Isi master pegawai/unit/jabatan dan konfirmasi konfigurasi persyaratan/tahapan setiap jenis layanan berdasarkan ketentuan resmi instansi.
- Masukkan kewenangan pejabat berdasarkan surat/dasar kewenangan nyata.
- Gunakan `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, credential database khusus, backup database dan private storage.
- Tetapkan penyelenggara TTE resmi dan SOP penyimpanan PDF final.
- Atur retensi audit/log sesuai kebijakan instansi.
- Jalankan UAT dengan pengelola kepegawaian dan pejabat berwenang.

## Pemeriksaan teknis

```bash
composer install
npm ci
php artisan migrate --seed
php artisan optimize:clear
php artisan route:list
php artisan test
npm run build
```

Jangan menjalankan `migrate:fresh` pada database yang telah berisi data operasional.
