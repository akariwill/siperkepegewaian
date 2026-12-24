<?php

use App\Enums\UserRole;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeLookupController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\Master\AuthorityAssignmentController;
use App\Http\Controllers\Master\EmployeeController;
use App\Http\Controllers\Master\EmployeeImportController;
use App\Http\Controllers\Master\HolidayController;
use App\Http\Controllers\Master\LeaveTypeController;
use App\Http\Controllers\Master\PositionController;
use App\Http\Controllers\Master\PromotionPeriodController;
use App\Http\Controllers\Master\ProposalRequirementController;
use App\Http\Controllers\Master\ProposalTypeController;
use App\Http\Controllers\Master\WorkUnitController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PerformanceAssessmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\ProposalDocumentController;
use App\Http\Controllers\ProposalForwardingController;
use App\Http\Controllers\ProposalResultController;
use App\Http\Controllers\ProposalReviewController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\System\AuditLogController;
use App\Http\Controllers\System\SettingController;
use App\Http\Controllers\System\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pegawai/dashboard', [DashboardController::class, 'pegawai'])->middleware('role:'.UserRole::Pegawai->value)->name('dashboard.pegawai');
    Route::get('/admin-kepegawaian/dashboard', [DashboardController::class, 'adminKepegawaian'])->middleware('role:'.UserRole::AdminKepegawaian->value)->name('dashboard.admin-kepegawaian');
    Route::get('/pejabat-berwenang/dashboard', [DashboardController::class, 'pejabatBerwenang'])->middleware('role:'.UserRole::PejabatBerwenang->value)->name('dashboard.pejabat-berwenang');
    Route::get('/system-admin/dashboard', [DashboardController::class, 'systemAdmin'])->middleware('role:'.UserRole::SystemAdmin->value)->name('dashboard.system-admin');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profil/password', [PasswordController::class, 'update'])->name('profile.password.update');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifikasi/{notification}', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/usulan', [ProposalController::class, 'index'])->name('proposals.index');
    Route::get('/usulan/{proposal}', [ProposalController::class, 'show'])->name('proposals.show');
    Route::post('/usulan/{proposal}/dokumen', [ProposalDocumentController::class, 'store'])->name('proposal-documents.store');
    Route::get('/dokumen-usulan/{document}/unduh', [ProposalDocumentController::class, 'download'])->name('proposal-documents.download');
    Route::get('/usulan/{proposal}/surat/cetak', [LetterController::class, 'print'])->name('letters.print');
    Route::get('/usulan/{proposal}/surat/versi/{version}/unduh', [LetterController::class, 'versionDownload'])->whereNumber('version')->name('letters.versions.download');
    Route::get('/usulan/{proposal}/surat/unduh', [LetterController::class, 'download'])->name('letters.download');
    Route::get('/penilaian-kinerja', [PerformanceAssessmentController::class, 'index'])->name('performance-assessments.index');
    Route::get('/penilaian-kinerja/{performanceAssessment}/unduh', [PerformanceAssessmentController::class, 'download'])->name('performance-assessments.download');

    Route::get('/pegawai/lookup', EmployeeLookupController::class)
        ->middleware('role:'.UserRole::AdminKepegawaian->value.','.UserRole::SystemAdmin->value)
        ->name('employees.lookup');

    Route::post('/pegawai/quick-add', \App\Http\Controllers\EmployeeQuickAddController::class)
        ->middleware('role:'.UserRole::AdminKepegawaian->value.','.UserRole::SystemAdmin->value)
        ->name('employees.quick-add');

    Route::get('/pegawai/quick-add/meta', [\App\Http\Controllers\EmployeeQuickAddController::class, 'meta'])
        ->middleware('role:'.UserRole::AdminKepegawaian->value.','.UserRole::SystemAdmin->value)
        ->name('employees.quick-add.meta');

    Route::get('/penerusan/{forwarding}/unduh', [ProposalForwardingController::class, 'download'])->name('proposals.forwarding.download');
    Route::get('/hasil-eksternal/{result}/unduh', [ProposalResultController::class, 'download'])->name('proposals.result.download');
    Route::get('/persetujuan/{approval}/dokumen', [ApprovalController::class, 'download'])->name('approvals.download');

    Route::middleware('role:'.UserRole::Pegawai->value)->group(function (): void {
        Route::get('/usulan-baru', [ProposalController::class, 'create'])->name('proposals.create');
        Route::post('/usulan', [ProposalController::class, 'store'])->name('proposals.store');
        Route::get('/usulan/{proposal}/ubah', [ProposalController::class, 'edit'])->name('proposals.edit');
        Route::put('/usulan/{proposal}', [ProposalController::class, 'update'])->name('proposals.update');
        Route::post('/usulan/{proposal}/ajukan', [ProposalController::class, 'submit'])->name('proposals.submit');
    });

    Route::middleware('role:'.UserRole::AdminKepegawaian->value)->group(function (): void {
        Route::get('/usulan/{proposal}/verifikasi', [ProposalReviewController::class, 'edit'])->name('proposals.review.edit');
        Route::put('/usulan/{proposal}/verifikasi', [ProposalReviewController::class, 'update'])->name('proposals.review.update');
        Route::put('/usulan/{proposal}/proses', [ProposalReviewController::class, 'progress'])->name('proposals.progress');
        Route::post('/usulan/{proposal}/penerusan', [ProposalForwardingController::class, 'store'])->name('proposals.forwarding.store');
        Route::post('/usulan/{proposal}/hasil-eksternal', [ProposalResultController::class, 'store'])->name('proposals.result.store');
        Route::put('/dokumen-usulan/{document}/verifikasi', [ProposalDocumentController::class, 'verify'])->name('proposal-documents.verify');
        Route::get('/finalisasi-surat', [LetterController::class, 'index'])->name('letters.index');
        Route::post('/usulan/{proposal}/surat/generate', [LetterController::class, 'generate'])->name('letters.generate');
        Route::post('/usulan/{proposal}/surat/upload', [LetterController::class, 'upload'])->name('letters.upload');
        Route::post('/usulan/{proposal}/surat/pdf', [LetterController::class, 'attachPdf'])->name('letters.pdf');
        Route::post('/usulan/{proposal}/surat/ready', [LetterController::class, 'ready'])->name('letters.ready');
        Route::get('/usulan/{proposal}/surat', [LetterController::class, 'edit'])->name('letters.edit');
        Route::put('/usulan/{proposal}/surat', [LetterController::class, 'update'])->name('letters.update');

        Route::prefix('master')->name('master.')->group(function (): void {
            Route::prefix('employees/import')->name('employees.import.')->group(function (): void {
                Route::get('/', [EmployeeImportController::class, 'index'])->name('index');
                Route::get('/template', [EmployeeImportController::class, 'template'])->name('template');
                Route::post('/preview', [EmployeeImportController::class, 'preview'])->name('preview');
                Route::post('/confirm', [EmployeeImportController::class, 'confirm'])->name('confirm');
                Route::post('/cancel', [EmployeeImportController::class, 'cancel'])->name('cancel');
            });

            Route::resource('employees', EmployeeController::class);
        });

        Route::resource('performance-assessments', PerformanceAssessmentController::class)->except(['index', 'show']);

        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/export', [ReportController::class, 'export'])->name('reports.export');
    });

    Route::middleware('role:'.UserRole::PejabatBerwenang->value)->group(function (): void {
        Route::post('/usulan/{proposal}/keputusan', [ApprovalController::class, 'store'])->name('approvals.store');
        Route::post('/usulan/{proposal}/surat/finalisasi', [LetterController::class, 'finalize'])->name('letters.finalize');
    });

    Route::middleware('role:'.UserRole::AdminKepegawaian->value.','.UserRole::SystemAdmin->value)
        ->prefix('master')
        ->name('master.')
        ->group(function (): void {
            Route::resource('work-units', WorkUnitController::class)
                ->parameters(['work-units' => 'workUnit'])
                ->except(['show', 'destroy']);

            Route::resource('positions', PositionController::class)
                ->except(['show', 'destroy']);

            Route::resource('proposal-types', ProposalTypeController::class)
                ->parameters(['proposal-types' => 'proposalType'])
                ->except(['show']);

            Route::post('proposal-types/{proposalType}/requirements', [ProposalRequirementController::class, 'store'])
                ->name('requirements.store');

            Route::put('proposal-types/{proposalType}/requirements/{requirement}', [ProposalRequirementController::class, 'update'])
                ->name('requirements.update');

            Route::delete('proposal-types/{proposalType}/requirements/{requirement}', [ProposalRequirementController::class, 'destroy'])
                ->name('requirements.destroy');

            Route::resource('leave-types', LeaveTypeController::class)
                ->parameters(['leave-types' => 'leaveType'])
                ->except(['show', 'destroy']);

            Route::resource('holidays', HolidayController::class)
                ->except(['show', 'destroy']);

            Route::resource('promotion-periods', PromotionPeriodController::class)
                ->parameters(['promotion-periods' => 'promotionPeriod'])
                ->except(['show', 'destroy']);

            Route::resource('authorities', AuthorityAssignmentController::class)
                ->parameters(['authorities' => 'authority'])
                ->except(['show', 'destroy']);
        });

    Route::middleware('role:'.UserRole::SystemAdmin->value)
        ->prefix('system')
        ->name('system.')
        ->group(function (): void {
            Route::resource('users', UserController::class)
                ->except(['show', 'destroy']);

            Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
        });
});