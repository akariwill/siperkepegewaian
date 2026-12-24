# Final Requirement Traceability — SIPERKEPEGAWAIAN

Dokumen ini memetakan kebutuhan material hasil wawancara ke implementasi source final. Status **FULLY IMPLEMENTED** berarti rantai database/model/service-controller/route-view/authorization sudah tersedia dan diperiksa secara statis. Runtime PHPUnit pada environment packaging tercatat terpisah pada `VALIDATION_FINAL.md` karena extension PHP/database driver tidak lengkap.

| Requirement | Database / Model | Controller / Service | Route / View | Authorization | Test / Verification | Status |
|---|---|---|---|---|---|---|
| Master Data Pegawai sebagai sumber terpusat | `employees`, `Employee` | `EmployeeController` | `master.employees.*`, `employees/*` | role Admin Kepegawaian | `EmployeeMasterIntegrationTest`, source scan | FULLY IMPLEMENTED |
| Bulk import pegawai opsional tetap memakai Employee Master | `employees`, tanpa tabel pegawai baru | `EmployeeImportController`, `EmployeeImportService`, `LegacyXlsReader` | `master.employees.import.*`, `employees/imports/index` | hanya Admin Kepegawaian | `EmployeeBulkImportTest`, parser/static validation | FULLY IMPLEMENTED |
| NIP wajib, unik, unit dan jabatan wajib | unique `employees.nip`, FK unit/jabatan | `SaveEmployeeRequest` | employee form | route role | request test + schema/source check | FULLY IMPLEMENTED |
| User dan Employee tetap berbeda | `users.employee_id` | `UserController` | akun pengguna | System Admin | authorization/source check | FULLY IMPLEMENTED |
| Pemilihan pegawai berbasis Employee Master tanpa dropdown panjang | FK `employee_id` / `assessor_employee_id` | `EmployeeLookupController` + reusable `<x-employee-lookup>` | Penilaian Kinerja, Manajemen Akun, filter Laporan; proposal self-service memakai employee akun | Admin Kepegawaian / System Admin sesuai modul | `EmployeeLookupUiTest` + global selector scan | FULLY IMPLEMENTED |
| 13 jenis layanan sesuai wawancara | `proposal_types` | `ProposalTypeController`, `MasterDataSeeder` | master jenis usulan | Admin Kepegawaian/System Admin | seeder/source check | FULLY IMPLEMENTED |
| Tugas Belajar dan Izin Belajar terpisah | dua record `proposal_types` | seeder/master | master jenis usulan | master route | source check | FULLY IMPLEMENTED |
| Persyaratan dokumen per layanan | `proposal_requirements` | `ProposalRequirementController` | master jenis usulan + proposal | master role | source + document tests | FULLY IMPLEMENTED |
| Persyaratan wajib/opsional, format, ukuran, aktif/nonaktif | requirement fields termasuk `is_active` | requirement controller + document service | requirement fields | master role | source check | FULLY IMPLEMENTED |
| Dokumen untuk seluruh layanan menggunakan arsitektur fleksibel yang sama | `proposal_documents` → proposal/type requirement | `ProposalDocumentService` | proposal edit/detail | proposal policy | `SupportingDocumentAndPerformanceTest` | FULLY IMPLEMENTED |
| Dokumen pendukung tambahan, banyak file, nama dan keterangan | `proposal_documents` nullable requirement + `description` | `ProposalDocumentController/Service` | `DOKUMEN PENDUKUNG TAMBAHAN` | upload policy | versioning test/source check | FULLY IMPLEMENTED |
| Dokumen wajib memblokir submit, opsional tidak | requirement `is_required` | `validateCompleteness()` | submit proposal | proposal policy | supporting document test | FULLY IMPLEMENTED |
| Verifikasi dokumen individual + catatan + versioning | verification/version fields | document service | proposal detail/review | Admin verify policy | `DocumentAccessTest` | FULLY IMPLEMENTED |
| Penyimpanan dokumen privat + akses terotorisasi | disk `local` → `storage/app/private` | protected download controllers | protected download routes | Proposal/Performance policy | document access test/source check | FULLY IMPLEMENTED |
| Audit akses/download dokumen | `audit_logs` | `AuditService` pada download proposal, performance, approval, forwarding, result, letter | protected routes | backend authorization | source check | FULLY IMPLEMENTED |
| Workflow 13 status | enum + `proposal_status_histories` | `ProposalWorkflowService` | proposal detail/timeline | role + policy | workflow tests | FULLY IMPLEMENTED |
| Return → correction → resubmit | history/status | review/update/submit | proposal edit/detail | proposal policy | proposal workflow tests | FULLY IMPLEMENTED |
| Workflow spesifik layanan | flags `requires_approval/letter/forwarding/external_result` | workflow service | master type + detail | role/policy | `InterviewAlignedBusinessRulesTest` | FULLY IMPLEMENTED |
| Completion tidak selalu membutuhkan surat | `requires_letter` | `progress()` | workflow actions | Admin workflow policy | business-rule test | FULLY IMPLEMENTED |
| Approval hanya jika diperlukan | `requires_approval`, `approvals` | `review()/decide()` | approval action/detail | Pejabat + current authority | business-rule test | FULLY IMPLEMENTED |
| Pejabat Berwenang tidak hardcoded | `authority_assignments` | authority controller/currentAuthority | master kewenangan | role + validity/service scope | authorization/source check | FULLY IMPLEMENTED |
| Snapshot approval historis | approval official/position/capacity/legal basis/authority | `decide()` | Riwayat Persetujuan | proposal policy | business-rule test | FULLY IMPLEMENTED |
| Dokumen persetujuan opsional dan download aman | `approval_document_path` | `ApprovalController::download()` | `approvals.download` | proposal view policy | route/source check | FULLY IMPLEMENTED |
| Surat/finalisasi kondisional | `requires_letter`, `letters` | `LetterController`, workflow rule | `letters.*` | manage/finalize policy | business-rule test | FULLY IMPLEMENTED |
| Snapshot finalizer historis | signer position/capacity/legal basis/authority | letter finalize | letter detail/print | Pejabat current authority | business-rule test | FULLY IMPLEMENTED |
| Surat final tidak dapat diedit biasa | letter status `final` | controller/policy guard | edit route | backend policy | business-rule test | FULLY IMPLEMENTED |
| Penerusan terstruktur dan kondisional | `proposal_forwardings` | forwarding controller/service | form/detail/download | Admin + proposal policy | business-rule test | FULLY IMPLEMENTED |
| Hasil eksternal terstruktur dan kondisional | `proposal_results` | result controller/service | form/detail/download | Admin + proposal policy | business-rule test | FULLY IMPLEMENTED |
| Unit asal historis | `proposals.origin_work_unit_id` | proposal create | detail/report | proposal policy | business-rule test | FULLY IMPLEMENTED |
| Petugas/handler | `proposals.handler_id` | progress/forwarding | detail/report | Admin workflow | source check | FULLY IMPLEMENTED |
| History menyimpan role/jabatan/kapasitas/dasar kewenangan | snapshot history columns | `history()` | timeline | proposal policy | business-rule test | FULLY IMPLEMENTED |
| Cuti terintegrasi | `leave_requests`, `leave_types` | `LeaveDurationService`, workflow | proposal form/detail | proposal policy | `LeaveAndPerformanceTest` | FULLY IMPLEMENTED |
| Penilaian kinerja: pegawai dinilai, penilai, pencatat berbeda | `performance_assessments` assessor + recorded_by | `PerformanceAssessmentController` | performance form/list | performance policy | `SupportingDocumentAndPerformanceTest` | FULLY IMPLEMENTED |
| Validasi kebutuhan kinerja multi-tahun aktual | `performance_years` | `validateCompleteness()` | requirement/proposal | workflow validation | business/source check | FULLY IMPLEMENTED |
| 12 periode kenaikan pangkat dapat dikonfigurasi | `promotion_periods` | `PromotionPeriodController` + seeder | `master.promotion-periods.*` | Admin Kepegawaian/System Admin | route/source check | FULLY IMPLEMENTED |
| Notifikasi internal perubahan proses | Laravel `notifications` | `ProposalStatusChanged` | notifikasi | authenticated | workflow/source check | FULLY IMPLEMENTED |
| Audit trail aktivitas penting termasuk login/master | `audit_logs` | `AuditService`, Login event, workflow/master controllers | audit UI | System Admin | source check | FULLY IMPLEMENTED |
| Laporan filter periode/layanan/unit/pegawai/status/pejabat | proposal relations | `ReportController` | reports index/export | Admin Kepegawaian | source/route check | FULLY IMPLEMENTED |
| Monitoring perjalanan usulan, bukan dashboard saja | proposal + history + approval + letter + forwarding + result | repository/controllers | proposal detail/timeline | object-level policy | view/source check | FULLY IMPLEMENTED |
| Empat role terpisah | `users.role`, `UserRole` | middleware/controllers | route groups | middleware + policies | `RoleAuthorizationTest` | FULLY IMPLEMENTED |
| Sistem tetap internal dan tidak menggantikan SIASN/BKN | scope arsitektur | tidak ada clone/integrasi paksa | UI internal | n/a | scope review | FULLY IMPLEMENTED |
| TTE tersertifikasi resmi | dependency eksternal instansi | aplikasi hanya mencatat/finalisasi dokumen internal | letter module | authorized official | n/a | NOT APPLICABLE |

## Batas sumber kebutuhan

Wawancara tidak memberikan daftar legal dokumen wajib yang lengkap untuk setiap layanan. Karena itu sistem menyediakan master persyaratan yang fleksibel. Seeder hanya memberi baseline umum/opsional untuk layanan yang belum mempunyai daftar khusus; Admin Kepegawaian harus menyesuaikannya dengan SOP/regulasi resmi sebelum penggunaan operasional. Hal ini sengaja dilakukan agar source tidak mengarang persyaratan hukum.


## Catatan konfigurasi layanan

Konfigurasi tahapan layanan bersifat dapat disesuaikan dengan SOP/kewenangan yang berlaku. Nilai awal seeder hanya baseline demonstrasi konservatif dan tetap dapat diubah Admin Kepegawaian tanpa mengubah kode aplikasi.

