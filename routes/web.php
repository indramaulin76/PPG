<?php

use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\JamaahController;
use App\Http\Controllers\KeluargaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicFormController;
use App\Http\Controllers\ShareLinkController;
use App\Http\Controllers\WilayahController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
require __DIR__.'/auth.php';

// Protected Routes
Route::middleware(['auth'])->group(function () {
    // Dashboard - all authenticated users
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware(['super-admin'])->prefix('attendance')->name('attendance.')->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::get('/display', [AttendanceController::class, 'display'])->name('display');
        Route::get('/display-data', [AttendanceController::class, 'displayData'])->name('display-data');
        Route::get('/jamaah-search', [AttendanceController::class, 'searchJamaah'])->name('jamaah-search');
        Route::post('/events', [AttendanceController::class, 'storeEvent'])->name('events.store');
        Route::put('/events/{attendanceEvent}/status', [AttendanceController::class, 'updateEventStatus'])->name('events.status');
        Route::post('/cards/{rfidCard}/assign', [AttendanceController::class, 'assignCard'])->name('cards.assign');
        Route::put('/cards/{rfidCard}/status', [AttendanceController::class, 'updateCardStatus'])->name('cards.status');
    });

    // Jamaah bulk delete (Super Admin & Developer)
    Route::middleware(['role:super_admin,developer'])->group(function () {
        Route::delete('jamaah/destroy-all', [JamaahController::class, 'destroyAll'])->name('jamaah.destroy-all');
    });

    // Jamaah CRUD - all admin levels can access
    Route::resource('jamaah', JamaahController::class);

    // Keluarga Management
    Route::resource('keluarga', KeluargaController::class);

    // Share Link Management
    Route::get('/share-link', [ShareLinkController::class, 'index'])->name('share-link.index');
    Route::get('/share-link/create', [ShareLinkController::class, 'create'])->name('share-link.create');
    Route::post('/share-link', [ShareLinkController::class, 'store'])->name('share-link.store');
    Route::put('/share-link/{shareLink}/toggle', [ShareLinkController::class, 'toggle'])->name('share-link.toggle');
    Route::delete('/share-link/{shareLink}', [ShareLinkController::class, 'destroy'])->name('share-link.destroy');

    // Wilayah Management
    Route::prefix('wilayah')->name('wilayah.')->group(function () {
        // Desa - Super Admin & Developer can modify
        Route::middleware(['role:super_admin,developer'])->group(function () {
            Route::get('/desa', [WilayahController::class, 'desaIndex'])->name('desa.index');
            Route::post('/desa', [WilayahController::class, 'desaStore'])->name('desa.store');
            Route::put('/desa/{desa}', [WilayahController::class, 'desaUpdate'])->name('desa.update');
            Route::delete('/desa/{desa}', [WilayahController::class, 'desaDestroy'])->name('desa.destroy');
        });

        // Kelompok - all can view
        Route::middleware(['auth'])->group(function () {
            Route::get('/kelompok', [WilayahController::class, 'kelompokIndex'])->name('kelompok.index');
        });

        // Kelompok - Super Admin & Developer can modify
        Route::middleware(['role:super_admin,developer'])->group(function () {
            Route::post('/kelompok', [WilayahController::class, 'kelompokStore'])->name('kelompok.store');
            Route::put('/kelompok/{kelompok}', [WilayahController::class, 'kelompokUpdate'])->name('kelompok.update');
            Route::delete('/kelompok/{kelompok}', [WilayahController::class, 'kelompokDestroy'])->name('kelompok.destroy');
        });
    });

    // Admin Management - Super Admin and Admin Desa (authorization handled in controller)
    Route::middleware(['auth'])->group(function () {
        Route::get('/admin', [AdminManagementController::class, 'index'])->name('admin.index');
        Route::put('/admin/{admin}', [AdminManagementController::class, 'update'])->name('admin.update');
    });

    Route::middleware(['role:super_admin,developer,admin_desa'])->group(function () {
        Route::post('/admin', [AdminManagementController::class, 'store'])->name('admin.store');
    });

    Route::middleware(['role:super_admin,developer'])->group(function () {
        Route::delete('/admin/{admin}', [AdminManagementController::class, 'destroy'])->name('admin.destroy');
    });

    // Profile - all authenticated users can edit their own profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Web Settings - Developer only
    Route::middleware(['role:developer'])->group(function () {
        Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.update');
    });

    // API: Get kelompoks by desa (for dynamic dropdown)
    Route::get('/api/desa/{desa}/kelompoks', [WilayahController::class, 'getKelompoksByDesa'])->name('api.kelompoks');

    // Import CSV - all admin levels
    Route::prefix('import')->name('import.')->group(function () {
        Route::get('/', [ImportController::class, 'index'])->name('index');
        Route::post('/', [ImportController::class, 'import'])->name('store');
        Route::get('/template', [ImportController::class, 'downloadTemplate'])->name('template');
        Route::get('/template/excel', [ImportController::class, 'downloadTemplateExcel'])->name('template.excel');
    });

    // Laporan page - all admin levels (buttons inside are role-gated)
    Route::get('/laporan', [ImportController::class, 'laporan'])->name('laporan.index');

    // Export Jamaah - all admin levels (scoped data)
    Route::get('/export/jamaah', [ImportController::class, 'export'])->name('export.jamaah');
    Route::get('/export/jamaah/excel', [ImportController::class, 'exportExcel'])->name('export.jamaah.excel');
    Route::get('/export/statistik', [ImportController::class, 'exportStatistik'])->name('export.statistik');

    // Laporan Per Desa - Super Admin, Admin Desa & Developer only
    Route::middleware(['role:super_admin,admin_desa'])->group(function () {
        Route::get('/export/laporan-desa', [ImportController::class, 'exportLaporanDesa'])->name('export.laporan-desa');
    });
}); // End of auth middleware group

// Public Form Routes (no auth required)
Route::get('/form/{token}', [PublicFormController::class, 'show'])->name('public-form.show');
Route::post('/form/{token}', [PublicFormController::class, 'store'])->name('public-form.store');
