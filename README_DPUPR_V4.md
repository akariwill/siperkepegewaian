# SIPERKEPEGAWAIAN V4 — Struktur DPUPR, akun dan antarmuka

## Pemasangan pada V2 atau V3 yang telah terpasang
1. Cadangkan database melalui phpMyAdmin dan gunakan salinan database, bukan produksi. Cadangkan source, `.env`, dan storage. Hentikan `php artisan serve`.
2. Ekstrak paket PATCH ke Downloads, buka terminal pada folder program lama (yang berisi artisan), jalankan `bash "$HOME/Downloads/SIPERKEPEGAWAIAN_PATCH_V4/install.sh"`. Installer menerima file asli V2, V3 dan hotfix ZipArchive yang dikenal. File berbeda lainnya dihentikan sebelum ditimpa. Backup file disimpan di direktori saudara program.
3. `php artisan optimize:clear` lalu `php artisan view:cache`.
4. `php artisan dpupr:import` — simulasi, tidak menulis ke database; pastikan nama database adalah salinan yang benar. Periksa jumlah perubahan.
5. Pilih SATU cara: `php artisan dpupr:import --apply` membuat akun baru nonaktif untuk persiapan resmi; atau `php artisan dpupr:import --apply --akun-uji` hanya pada salinan lokal, membuat akun baru pegawai aktif dengan login alias lokal dan password acak per akun. Lokasi CSV privat ditampilkan terminal; jangan bagikan, simpan hanya untuk pengujian, hapus setelah kata sandi diubah. Opsi ini tidak mengaktifkan akun yang sudah ada atau mengubah password lama. Jika terlebih dahulu memilih akun nonaktif, aktifkan melalui Administrator Sistem.
6. `php docs/finalisasi-surat/generate-examples.php` dan `php artisan test --filter=DpuprRosterImportTest` (SQLite in-memory sesuai phpunit.xml); `php artisan test --filter=LetterDocxWorkflowTest`.
7. `php artisan serve`. Periksa akun Admin Kepegawaian: Data Master > Pegawai dan Finalisasi Surat. Akun Administrator Sistem: Akun Pengguna > Ubah; masukkan email resmi, password unik, status dan role berdasarkan penunjukan. Uji alur persetujuan di staging. Tidak perlu mengubah .env, migration, dependency atau membangun aset baru untuk PATCH.

## Audit sumber
- Workbook memiliki 58 kemunculan NIP / 56 unik, termasuk 17 identitas yang berada dalam shape diagram (3 subbagian + 14 fungsional). Tab bertuliskan STRUKTUR PUPR UPDATE 2025 walaupun nama file 2026: konfirmasi tanggal efektif.
- SQL lampiran sudah memuat semua 56 NIP dan 3 identitas demo. Impor menggunakan NIP, tidak mengganti ID dan tidak menghapus data. 15 pegawai di sisi kiri tabel UPTD sebelumnya dipetakan sebagai staf umum; diperbaiki menjadi jabatan dan unit sesuai baris Excel.
- Dua NIP masing-masing muncul sebagai kepala dan TU UPTD (IB II dan SU II). Skema hanya punya satu position_id: pertahankan jabatan utama yang sudah sesuai sumber, atau gunakan kepala sebagai default; kedua alternatif disimpan di JSON. Kepala TU Gandus tidak memiliki identitas tercantum: tidak diisi orang rekaan.
- 27 unit dan 53 kode jabatan dalam pemetaan sumber, semua sudah ada pada dump. Unit/jabatan baru hanya dibuat jika tidak ada; nama/status master yang sudah ada dipertahankan. NIP dipertahankan sebagai string. Status PNS untuk record baru merupakan asumsi dari format NIP dan master sebelumnya; status dan keaktifan record lama tidak diubah. Nama, pangkat, dan relasi jabatan/unit existing diselaraskan dengan sumber; pastikan workbook masih berlaku sebelum apply. Riwayat surat lama tidak diubah, tetapi data master terbaru dapat digunakan pada draft baru.
- Email, password, SOP layanan, dasar kewenangan, tanggal berlaku penugasan, identitas pemegang jabatan kosong dan logo resmi tidak disediakan. Tidak menetapkan kewenangan persetujuan atau akun administrator otomatis; akun baru semuanya pegawai. Akun demo dan transaksi lama sengaja dipertahankan, nonaktifkan akun demo setelah akun resmi diuji dan kewenangan resmi ditetapkan.
- Tidak mengubah aturan Cuti, Penilaian Kinerja, verifikasi, persetujuan, konfigurasi requires_letter, atau TTE. Konfigurasi surat untuk layanan lain tetap harus ditetapkan sesuai SOP yang disahkan. 13 template V3 tetap terintegrasi.

## Perubahan
- database/data/dpupr-roster.json: pemetaan hasil audit Excel dan kode master.
- app/Services/DpuprRosterImport.php, routes/console.php: impor transaksi, simulasi, audit ringkasan, akun aman, tanpa migration.
- app/Http/Controllers/Master/EmployeeController.php dan resources/views/employees/index.blade.php: filter akun, status dan ringkasan.
- app/Http/Controllers/System/UserController.php, app/Http/Requests/SaveUserRequest.php, resources/views/users/index.blade.php, resources/views/users/form.blade.php: pencarian, status akun, panduan aktivasi dan password wajib untuk aktivasi akun impor.
- resources/views/layouts/app.blade.php, public/css/dpupr-v4.css: akses Finalisasi Surat di sidebar admin dan penyegaran tampilan global halaman terautentikasi tanpa perubahan proses bisnis.
- Tujuh file V3 dipertahankan/dipasang dari paket V3, termasuk hotfix ZipArchive.
- tests/Feature/DpuprRosterImportTest.php: tes simulasi, impor ulang dan preservasi akun. Belum dijalankan di lingkungan ini.

## Pengujian dan rollback
Sintaks PHP file yang berubah, pemetaan 56 NIP unik, referensi unit/jabatan, perbandingan dengan dump SQL, integritas patch dan pemasangan pada salinan V2 diuji lokal. Lingkungan ini tidak memiliki vendor Laravel, driver PDO, ZIP/DOM sehingga tidak dapat menjalankan pengujian database, Blade, render browser, atau DOCX V4. Generator ZipArchive sebelumnya sudah lulus 13 template pada komputer pengguna; harus diuji kembali. Tidak mengklaim siap produksi sebelum UAT, konfigurasi resmi dan audit keamanan. npm sebelumnya melaporkan kerentanan; tinjau `npm audit` terpisah, jangan upgrade paksa.
Untuk rollback file, salin file yang ada di backup ke lokasi asal dan hapus hanya file yang tercatat sebagai baru di backup/ADDED.txt. Untuk rollback data setelah impor, gunakan backup database salinan sebelum impor; jangan rollback migration atau reset database. Jangan menimpa database aktif yang telah menerima transaksi baru.
