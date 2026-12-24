# Laporan perubahan dan audit baseline

Audit hash: 233 file distribusi asli identik; 5 file asli diubah. Seluruh 21501 file asli yang tidak didistribusikan berada terutama pada vendor, node_modules, .git, .env, cache, file storage privat, dan metadata macOS. File SQL tidak diubah.

| File | Perubahan | Alasan |
|---|---|---|
| routes/web.php | 6 route tambahan surat saja | Antrian, generator, upload, PDF, ready dan unduh versi; 119 route lama identik |
| app/Models/Letter.php | Relasi versi dan latest DOCX | Kompatibel dengan tabel lama |
| app/Http/Controllers/LetterController.php | Integrasi generator, transaksi, role/policy, versi, hash, upload dan finalisasi | Workflow finalisasi saja |
| resources/views/letters/form.blade.php | Form khusus surat DOCX | Pemeriksaan dan pengelolaan draft |
| resources/views/proposals/show.blade.php | Hanya kartu Surat / Dokumen Resmi dan Finalisasi Surat | Tautan ke modul baru dan pemeriksaan pejabat |
| app/Models/LetterDocumentVersion.php | Model baru | Audit versi |
| app/Services/Letters/DocxTemplate.php | Renderer OOXML asli | Pertahankan layout |
| app/Services/Letters/LetterData.php | Pemetaan DB dan validasi data | Tidak menebak isi |
| app/Services/Letters/DocxUpload.php | Inspeksi paket dan isi teks | Keamanan dan preview aktual |
| database/migrations/2026_12_01_000001_create_letter_document_versions_table.php | Tabel additive | Riwayat tanpa perubahan tabel lama |
| resources/views/letters/{index,document,versions,legacy}.blade.php | Halaman dan partial baru | Antrian, review, versi, kompatibilitas manual |
| resources/letter-templates/ | 13 template asli dan katalog | Sumber generator privat |
| tests/Feature/LetterDocxWorkflowTest.php | Tes workflow baru (belum dijalankan) | UAT terotomasi |
| README_FINALISASI_SURAT.md dan docs/finalisasi-surat/ | Dokumentasi, contoh fiktif, log pengujian | Pemasangan dan audit |
| storage/framework/{sessions,views,cache/data}/.gitignore | Direktori runtime kosong | Distribusi tanpa cache atau kredensial |

Tidak ada perubahan pada login, master, form pengajuan, verifikasi, persetujuan, perhitungan cuti, penerusan, hasil eksternal, kinerja, dashboard, laporan, notifikasi, composer manifest/lock, dan policy. Detail file identik ada di baseline-sha256.tsv.

## Audit skema

`letters` mempunyai unique proposal_id, unique number, final_file_path, status draft/ready/final dan snapshot signer; FK proposal/user/authority. `proposals` tidak memiliki employee_snapshot maupun field layanan khusus. `leave_requests` terhubung proposal_id; `performance_assessments` terhubung employee_id; `approvals` menyimpan official/capacity/decided_at. Tabel tambahan menyimpan version, kind, template_code/hash, path, sha256, metadata JSON, uploader, timestamps, FK letter/users dan unique(letter_id, version). Tidak mengubah SQL asli.
