<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RekapDataController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\KomoditasController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\ManagementTargetController;
use App\Http\Controllers\ManagementRealisasiController;
use App\Http\Controllers\ManagementExportController;
use App\Http\Controllers\MonevController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::prefix('dashboard')->name('dashboard.')->group(function () {

        Route::get('/map-data', [DashboardController::class, 'mapData'])
            ->name('mapData');

        Route::get('/get-kabupaten', [DashboardController::class, 'getKabupaten'])
            ->name('getKabupaten');

        Route::get('/get-kecamatan', [DashboardController::class, 'getKecamatan'])
            ->name('getKecamatan');

        Route::get('/get-desa', [DashboardController::class, 'getDesa'])
            ->name('getDesa');

        Route::get('/rekap-table', [DashboardController::class, 'filterTable'])
            ->name('filterTable');

        // compatibility route lama
        Route::get('/kabupaten', [DashboardController::class, 'getKabupaten'])
            ->name('kabupaten');
    });

    /*
    |--------------------------------------------------------------------------
    | Debug
    |--------------------------------------------------------------------------
    */

    // Route::get('/tes-direktorat', function () {
    //     dd(Auth::user()->direktorat);
    // });

    // Route::get('/tes-role', function () {
    //     dd(Auth::user()->role);
    // });

    // Route::get('/tes-helper', function () {
    //     dd(Auth::user()->isSuperAdmin());
    // });

    // Route::get('/cek-role', function () {

    //     dd(
    //         Auth::user()->role_id,
    //         Auth::user()->role,
    //         Auth::user()->role->name
    //     );
    // });

    // Route::get('/debug-user', function () {

    //     return [
    //         'role_id'            => Auth::user()->role_id,
    //         'nama_role'          => Auth::user()->role->name,
    //         'isSuperAdmin'       => Auth::user()->isSuperAdmin(),
    //         'isAdminDirektorat'  => Auth::user()->isAdminDirektorat(),
    //     ];
    // });

    /*
    |--------------------------------------------------------------------------
    | Komoditas
    |--------------------------------------------------------------------------
    */

    Route::get('/komoditas/{komoditas}', [KomoditasController::class, 'show'])
        ->name('komoditas.show');

    /*
    |--------------------------------------------------------------------------
    | Rekap Data
    |--------------------------------------------------------------------------
    */

    Route::get('/rekap-data', [RekapDataController::class, 'index'])
        ->name('rekap-data');

    Route::get('/rekap-data/get-kabupaten', [RekapDataController::class, 'getKabupaten'])
        ->name('rekap-data.getKabupaten');

    Route::get('/rekap-data/get-kecamatan-rows', [RekapDataController::class, 'getKecamatanRows'])
        ->name('rekap-data.getKecamatanRows');

    Route::get('/rekap-data/get-desa-rows', [RekapDataController::class, 'getDesaRows'])
        ->name('rekap-data.getDesaRows');

    Route::get('/rekap-data/export', [RekapDataController::class, 'export'])
        ->name('rekap-data.export');

    /*
    |--------------------------------------------------------------------------
    | User Management
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:Super Admin')
        ->resource('users', UserController::class);

    Route::middleware('role:Super Admin')
        ->get('/tes-superadmin', function () {
            return 'halo super admin';
        });

    /*
    |--------------------------------------------------------------------------
    | Management Data
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth')
        ->get('/data-management', [ManagementController::class, 'index'])
        ->name('data-management');

    Route::middleware('auth')
        ->prefix('data-management')
        ->group(function () {

            /*
            |--------------------------
            | Target (read - semua user login)
            |--------------------------
            */

            Route::get('/target', [ManagementTargetController::class, 'table'])
                ->name('management.target');

            /*
            |--------------------------
            | Realisasi (read - semua user login)
            |--------------------------
            */

            Route::get('/realisasi', [ManagementRealisasiController::class, 'table'])
                ->name('management.realisasi');

            /*
            |--------------------------
            | Export (read - semua user login)
            |--------------------------
            */

            Route::get('/export', [ManagementExportController::class, 'export'])
                ->name('management.export');

            Route::get('/export/target', [ManagementExportController::class, 'exportTarget'])
                ->name('management.export.target');

            Route::get('/export/realisasi', [ManagementExportController::class, 'exportRealisasi'])
                ->name('management.export.realisasi');
        });

    Route::middleware('role:Super Admin,Admin Direktorat')
        ->prefix('data-management')
        ->group(function () {

            /*
            |--------------------------
            | Target (write - Super Admin & Admin Direktorat)
            |--------------------------
            */

            Route::post('/target', [ManagementTargetController::class, 'store'])
                ->name('management.target.store');

            Route::get('/target/{target}', [ManagementTargetController::class, 'show'])
                ->name('management.target.show');

            Route::put('/target/{target}', [ManagementTargetController::class, 'update'])
                ->name('management.target.update');

            Route::delete('/target/{target}', [ManagementTargetController::class, 'destroy'])
                ->name('management.target.destroy');

            /*
            |--------------------------
            | Realisasi (write - Super Admin & Admin Direktorat)
            |--------------------------
            */

            Route::post('/realisasi', [ManagementRealisasiController::class, 'store'])
                ->name('management.realisasi.store');

            Route::get('/realisasi/{realisasi}', [ManagementRealisasiController::class, 'show'])
                ->name('management.realisasi.show');

            Route::put('/realisasi/{realisasi}', [ManagementRealisasiController::class, 'update'])
                ->name('management.realisasi.update');

            Route::delete('/realisasi/{realisasi}', [ManagementRealisasiController::class, 'destroy'])
                ->name('management.realisasi.destroy');
        });

    Route::middleware('role:Super Admin,Admin Direktorat')
        ->group(function () {

            // Dashboard Monev
            Route::get('/monev', [MonevController::class, 'index'])
                ->name('monev');
        });
});

require __DIR__ . '/auth.php';
