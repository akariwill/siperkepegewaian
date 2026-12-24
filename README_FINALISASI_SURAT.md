# SIPERKEPEGAWAIAN — Integrasi finalisasi surat DOCX V2

**Status:** implementasi source code dan uji generator selesai; UAT Laravel/database masih wajib sebelum produksi. Tidak ada TTE tersertifikasi baru. Basis: ZIP SIPERKEPEGAWAIAN11SEP 5 dan dump SQL 1 Desember 2026.

## Instalasi aman (database lama)

1. Cadangkan seluruh folder aplikasi, `.env`, `storage/app/private`, `storage/app/public`, dan database MariaDB. Lakukan terlebih dahulu pada salinan staging, bukan database produksi.
2. Ekstrak ZIP ini. Salin source code ke folder staging yang merupakan salinan proyek aktif. Jangan menghapus `.env`, `storage` berisi data nyata, atau APP_KEY lama. ZIP sengaja tidak memuat `.env` pribadi, database dump, vendor, node_modules, cache, dan dokumen pegawai lama. Pertahankan `public/build` atau bangun ulang aset jika dibutuhkan.
3. Gunakan PHP sesuai `composer.json` (>=8.3, Laravel 13), Composer, serta ekstensi PHP standar Laravel dan tambahan **zip, dom/XML, Phar, fileinfo, mbstring, xmlwriter, pdo_mysql**. Untuk tes gunakan pdo_sqlite juga. Cek `php -m`. Tidak diperlukan PHPWord; renderer menggunakan OOXML/PharData dan validator ZipArchive/DOM. `composer.json` dan `composer.lock` asli tetap identik.
4. Jalankan dari direktori proyek (setelah konfigurasi database staging benar):
   ```sh
   composer install
   php artisan optimize:clear
   php artisan migrate:status
   php artisan migrate --pretend
   php artisan migrate
   php artisan route:list --path=surat
   php artisan view:cache
   php artisan test --filter=LetterDocxWorkflowTest
   php artisan test
   ```
   **Jangan** `migrate:fresh`, `db:wipe`, atau import ulang dump ke database yang sudah berisi data. Periksa status migration lama sebelum migrate; migration yang ditambahkan hanya membuat tabel `letter_document_versions` dan tidak mengubah tabel lama. Jangan generate APP_KEY ulang pada instalasi lama. Pastikan folder storage dan bootstrap/cache writable. Jika aset tidak tersedia: `npm ci` lalu `npm run build`. Untuk staging dapat menjalankan `php artisan serve`.
5. Untuk membuka antrian, login sebagai Admin Kepegawaian lalu buka `/finalisasi-surat`, atau klik **Daftar finalisasi surat** dari kartu Surat Hasil pada detail usulan yang memenuhi syarat. Pengajuan yang konfigurasi `requires_letter=false` tetap tidak masuk. Jangan ubah konfigurasi layanan tanpa SOP yang disetujui.
6. Pilih usulan, subjenis belajar bila relevan, dan penandatangan berwenang aktif. Data pegawai, usulan, dokumen, cuti dan keputusan berasal dari database. Nomor/tanggal, tujuan, rincian yang belum ada sebagai field terstruktur diisi hanya dari dokumen yang telah diperiksa, dalam modul surat (bukan form pengajuan); cantumkan rujukan. Buat draft, unduh, periksa di Word, unggah DOCX bila diedit. Kekurangan data diberi tanda em dash dan daftar kekurangan; tidak bisa ditandai siap sebelum lengkap. Untuk perubahan data inti atau penandatangan buat ulang draft. Draft lama dipertahankan.
7. Tandai siap dengan konfirmasi pemeriksaan. Pejabat yang ditetapkan dalam draft membuka pemeriksaan dokumen dari detail usulan, membaca teks aktual/unduh Word, mengonfirmasi pemeriksaan, dan finalisasi. Sistem memeriksa ulang status, kewenangan, versi dan hash; versi final tidak dapat diedit oleh rute surat. Pegawai hanya mendapat DOCX final milik sendiri. Cetak file melalui Word/LibreOffice. Pratinjau web berupa teks aktual, bukan renderer halaman Word.
8. PDF eksternal opsional disimpan terpisah dari DOCX; sistem tidak memvalidasi keabsahan TTE maupun kecocokan isi PDF. Jika DOCX berubah, periksa kembali lampiran PDF. Surat lama tanpa versi DOCX tetap memakai cetak HTML dan unduh PDF lama; draft lama yang dialihkan menyimpan snapshot metadata awal. Kode layanan di luar katalog tetap memakai alur manual lama.

## Template dan keterbatasan data

- `resources/letter-templates/` adalah lokasi generator. Katalog `catalog.json` memuat kode, filename dan daftar token. Template asli tidak diubah; pada output hanya instruksi pembuat template di footer diganti menjadi identitas dokumen. Template terlampir menggunakan ilustrasi lambang, bukan master logo resmi (sesuai README sumber); **wajib konfirmasi/ganti aset logo resmi dan validasi isi surat oleh instansi sebelum penggunaan eksternal**.
- Kode master aktual: KP, KGB, MUTASI, JABATAN, GELAR, TUGAS-BELAJAR, CUTI, PENSIUN, PENGHARGAAN, PERUBAHAN-DATA, KARTU, LAINNYA. Database hanya mengaktifkan requires_letter pada TUGAS-BELAJAR dan CUTI. Katalog memuat 13 dokumen, tetapi tidak mengubah master. TUGAS-BELAJAR adalah kode gabungan; pilihan template Tugas/Izin Belajar dikonfirmasi petugas. PENILAIAN-KINERJA belum merupakan kode master aktual; template akan tersedia jika kode tersebut secara resmi dibuat dan diaktifkan melalui master yang sudah ada. Jangan memetakan KARTU ke template yang tidak sesuai. KARTU tidak punya template dalam paket.
- `proposals.origin_work_unit_id` adalah sumber unit asal. Snapshot nama/NIP/pangkat/jabatan pada waktu pengajuan tidak tersedia; gunakan master sekarang dengan pemberitahuan dan snapshot pada versi surat. Rekaman kinerja tidak memiliki proposal_id: pilih rekaman verified milik employee_id pengajuan; tidak memilih sembarang rekaman. Data tujuan/masa kerja/gaji/rincian lain yang tidak tersedia harus diverifikasi petugas; tidak ada estimasi gaji/pensiun/durasi cuti. Aturan kelengkapan di `LetterData::REQUIRED_*` merupakan keputusan teknis konservatif, bukan syarat hukum; verifikasi SOP. Templat lain yang token-nya baru atau terpecah lintas run akan ditolak jika belum cocok dengan katalog; jangan menambahkan template secara diam-diam.
- Versi DOCX memuat metadata sumber, hash template SHA-256, hash file, uploader, waktu, dan penandatangan. Riwayat disimpan privat; akses mengikuti ProposalPolicy. Upload DOCX menolak paket XML tidak valid, token mentah, hubungan eksternal, makro, OLE dan objek aktif tertentu; bukan pengganti antivirus. Pemeriksaan identitas unggahan berupa kecocokan teks inti, bukan verifikasi semantik; petugas/pejabat tetap harus memeriksa isi dokumen di Word. Gunakan antivirus server untuk produksi.

## Pengujian mandiri dan rollback

- `php docs/finalisasi-surat/generate-examples.php`: uji renderer aktual 13 template dengan identitas fiktif. Contoh ada di `docs/finalisasi-surat/contoh/`. Jangan pakai sebagai surat resmi.
- Detail perubahan, pemetaan token, hasil tes dan batasan ada di `docs/finalisasi-surat/`. Feature test baru disertakan tetapi belum berhasil dijalankan di lingkungan pembuat paket.
- Rollback aman: hentikan akses, cadangkan DB dan storage termasuk versi baru, kembalikan file aplikasi dari cadangan sebelum pemasangan (jangan hapus `.env` atau dokumen). Tabel baru boleh dibiarkan untuk mempertahankan riwayat. Jangan jalankan rollback migration yang menghapus tabel baru jika sudah ada surat baru; jika benar-benar diperlukan, lakukan hanya setelah backup dan persetujuan administrator. Surat DOCX yang sudah difinalisasi tidak dapat dibaca oleh versi aplikasi lama melalui fitur baru; arsipkan versi final sebelum rollback dan lakukan rekonsiliasi status secara resmi. Jangan mengubah status surat secara massal.
