# Bulk Import Pegawai — SIPERKEPEGAWAIAN

Fitur ini adalah **fitur produktivitas opsional** untuk Admin Kepegawaian. Fitur tidak mengganti Employee Master dan tidak membuat sumber data pegawai kedua. Semua pegawai yang berhasil diimpor tetap dibuat pada tabel `employees` dan langsung menggunakan relationship yang sudah ada pada sistem.

## Format file

Format yang diterima:

- `.csv`
- `.xlsx`
- `.xls` (Excel 97–2003/SpreadsheetML/HTML table yang valid)

Ukuran maksimum file: **5 MB**.
Maksimum data per batch: **10.000 baris**.

Header yang wajib ada:

`NIP | Nama | Pangkat/Golongan | Jabatan | Unit Kerja | Status Kepegawaian`

`Pangkat/Golongan` boleh kosong per baris karena field tersebut memang nullable pada Employee Master, tetapi kolomnya tetap harus tersedia dalam template.

Status Kepegawaian yang diterima: `PNS` atau `PPPK` (`P3K` juga dinormalisasi menjadi `PPPK`).

Untuk menjaga NIP tetap utuh ketika menggunakan Excel, format kolom NIP sebagai **Text** sebelum menyimpan file.

## Alur

1. **Download Template** — Admin mengunduh template CSV dari halaman import.
2. **Upload File** — File disimpan sementara di `storage/app/private/employee-imports`.
3. **Preview & Validation** — Sistem membaca seluruh baris dan memvalidasi data tanpa menulis ke Employee Master.
4. **Confirm Import** — Tombol konfirmasi hanya tersedia jika seluruh baris valid dan tidak ada duplikat.
5. **Import Result** — Sistem menampilkan total, berhasil, gagal, dan duplikat.

Admin dapat membatalkan proses pada tahap preview. File sementara dan manifest preview dihapus setelah import berhasil atau cancel.

## Validasi per baris

Sistem memeriksa:

- NIP wajib, maksimal 30 karakter, dan tidak boleh duplikat di file;
- NIP tidak boleh sudah ada pada Employee Master;
- Nama wajib;
- Unit Kerja wajib ada pada master dan harus aktif;
- Jabatan wajib ada pada master dan harus aktif;
- Status Kepegawaian wajib PNS/PPPK;
- panjang Pangkat/Golongan tidak boleh melebihi field master.

Unit Kerja dan Jabatan dapat dicocokkan menggunakan **nama** atau **kode** master.

## Kebijakan atomic import

Import menggunakan prinsip **all-or-nothing**:

- jika ada satu baris invalid, import tidak dapat dikonfirmasi;
- jika ada satu NIP duplikat, import tidak dapat dikonfirmasi;
- data yang sudah ada tidak pernah ditimpa otomatis;
- sebelum insert, sistem memvalidasi ulang seluruh baris agar race condition/duplikat yang muncul setelah preview tetap diblokir;
- insert dilakukan dalam database transaction.

Dengan demikian sistem tidak melakukan partial import terhadap file yang masih bermasalah.

## Security

- akses route dibatasi ke role `Admin Kepegawaian`;
- extension divalidasi dan signature dasar file diperiksa;
- file biner yang menyamar sebagai CSV ditolak;
- `.xlsx` harus memiliki struktur ZIP yang valid;
- `.xls` harus memiliki signature OLE Excel atau format XML/HTML spreadsheet yang valid;
- file tidak pernah dieksekusi;
- file sementara disimpan di private storage, bukan `public/`;
- ukuran maksimal 5 MB;
- malformed file ditolak;
- upload/preview, validation failure, cancel, dan completion dicatat melalui audit trail.

## Integrasi Employee Master

Pegawai hasil import menggunakan tabel `employees` yang sama dengan input manual. Karena itu record hasil import otomatis tersedia bagi query/relationship Employee Master yang digunakan oleh:

- usulan kepegawaian;
- penilaian kinerja;
- cuti/proses layanan;
- laporan dan monitoring;
- pembuatan akun Pegawai oleh Administrator Sistem;
- modul lain yang menggunakan `employee_id`.

Import **tidak membuat akun login**. Jika pegawai memerlukan self-service, Administrator Sistem tetap membuat akun dan menghubungkannya ke record Employee Master yang sudah ada. Perilaku self-service proposal tidak diubah.
