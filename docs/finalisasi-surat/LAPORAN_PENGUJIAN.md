# Laporan pengujian dan keputusan kelayakan

Tanggal: 1 Desember 2026. Lingkungan: PHP CLI 8.4.24, LibreOffice, Python/lxml/python-docx. Source basis dari ZIP asli; SQL asli diperiksa tanpa dimodifikasi.

| Pengujian | Hasil nyata |
|---|---|
| Generator PHP produksi, 13 template | Lulus 13/13 (lihat generator-test.txt); total 344 kemunculan token unik per dokumen, bukan jumlah field database |
| Pemetaan kode dan gabungan belajar | Lulus smoke test: KP/KGB tidak tertukar; TUGAS-BELAJAR memiliki dua pilihan; KARTU tidak dipaksakan |
| Token tidak terpetakan | Ditolak oleh renderer pada tes negatif |
| CRC ZIP, XML, relasi XML, token mentah, pembacaan python-docx | Lulus seluruh 13 contoh, lihat docx-validation.txt |
| Render LibreOffice | 13/13 berhasil; masing-masing satu halaman; pemeriksaan visual ringkas seluruh halaman melalui contact sheet, tidak terlihat overlap/potongan besar pada fixture. Data aktual panjang dan Word asli belum diuji |
| PHP lint app, migrations, routes, tests | Lulus 130 file (lihat php-lint.txt) |
| Route list Laravel dari vendor asli | Lulus, 125 route; semua 119 route awal identik (method, URI, name, action dan middleware); 6 route surat tambahan |
| Composer validate | Belum: Composer CLI tidak terpasang; composer.json dan composer.lock tidak diubah |
| Migration status dan eksekusi MariaDB | Belum: database runtime tidak tersedia dan driver PDO database tidak terpasang. Hanya audit SQL/migration |
| Blade view:cache | Terblokir DOMDocument tidak tersedia (lihat blade-attempt.txt). Tidak dinyatakan lulus |
| PHPUnit feature workflow dan regression | Terblokir ekstensi dom, mbstring, xmlwriter. Feature test disertakan; upload, transaksi, otorisasi, finalisasi, dan migration belum diuji end-to-end |
| Microsoft Word | Belum diuji pada Word; LibreOffice dan python-docx berhasil membuka fixture |

Contoh berisi data uji eksplisit, bukan hasil query ke database real. Uji renderer tidak membuktikan mapper Laravel, validasi upload maupun akses antar akun bekerja end-to-end. Jangan langsung deploy ke produksi sebelum `php artisan migrate`, `view:cache`, `test` dan UAT berikut lulus di staging.

## Skenario UAT wajib (belum dijalankan)

1. Restore salinan database, migrasikan tabel tambahan, pastikan dua surat lama masih terbaca. Login ke masing-masing role dan cek route.
2. Buat data uji untuk semua jenis layanan pada staging sesuai konfigurasi SOP; gunakan kode resmi dan aktifkan requires_letter hanya pada staging. Untuk belajar uji dua subjenis; untuk kinerja buat kode yang sah dan pilih rekaman verified pegawai terkait. Jangan tambah kolom pengajuan.
3. Cocokkan identitas, unit asal, cuti (durasi tersimpan, bukan dihitung ulang), persetujuan, dokumen, kinerja dan penandatangan dengan database. Uji data kosong, tanggal salah, gaji bukan angka, nomor duplikat, dokumen panjang, perubahan kewenangan dan pemilihan record pegawai lain. Pastikan draft tidak dapat ready saat data wajib kurang.
4. Buka semua dokumen di Word, edit isi, unggah kembali. Uji DOCX normal, PDF salah ekstensi, ZIP palsu, makro, token mentah, ZIP besar, hubungan eksternal, file pengajuan lain, nama file aneh, dan pergantian versi konkuren. Periksa history, SHA-256, dan audit log.
5. Admin tidak dapat finalisasi, pejabat tanpa assignment atau pejabat berbeda tidak dapat finalisasi, pegawai lain tidak bisa unduh, pegawai pemilik hanya bisa unduh versi final. Setelah final, generate/upload/ready harus ditolak. Uji PDF lama dan lampiran PDF baru secara terpisah.
6. Jalankan seluruh tes lama termasuk cuti, verifikasi, keputusan, penerusan, hasil eksternal dan role. Bandingkan perilaku dengan baseline. Review logo/kop dan SOP kelengkapan bersama instansi. Uji backup/restore di staging.

Keputusan QA: paket implementasi tersedia, tetapi **belum berstatus siap produksi** sebelum UAT di atas selesai. Tidak ada klaim TTE atau pengujian yang tidak dijalankan.
