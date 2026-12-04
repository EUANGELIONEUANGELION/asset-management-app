<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\QrPoolController;
use App\Http\Controllers\Api\PreventifController;
use App\Http\Controllers\Api\UserManagementController;
use App\Http\Controllers\Api\AssetAssignmentController;
use App\Http\Controllers\Api\InventoryAssetController;
use App\Http\Controllers\Api\ServisController;
use App\Http\Controllers\Api\PindahAsetController;
use App\Http\Controllers\Api\LaptopLendingController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', [AuthController::class, 'checkStatus']);
Route::get('/check-status', [AuthController::class, 'checkStatus']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes (Perlu Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::get('/user', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Dashboard Mobile
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // QR Pool Mobile API
    Route::prefix('qr-pool')->group(function () {
        Route::get('/', [QrPoolController::class, 'index']);
        Route::post('/store', [QrPoolController::class, 'store']);
        Route::delete('/{id}', [QrPoolController::class, 'destroy']);
        Route::get('/aset-detail/{asetId}', [QrPoolController::class, 'asetDetail']);
    });

    // User Management API
    Route::prefix('user-management')->group(function () {
        Route::get('/', [UserManagementController::class, 'index']);
        Route::post('/', [UserManagementController::class, 'store']);
        Route::put('/{id}', [UserManagementController::class, 'update']);
        Route::delete('/{id}', [UserManagementController::class, 'destroy']);
    });

    Route::prefix('inventory-asset')->group(function () {
        Route::get('/', [InventoryAssetController::class, 'index']);
        Route::get('/filter-options', [InventoryAssetController::class, 'filterOptions']);
        Route::get('/generate-hostname', [InventoryAssetController::class, 'generateHostname']);
        Route::get('/{id}', [InventoryAssetController::class, 'show'])->whereNumber('id');

        // Disposisi & rollback
        Route::post('/{id}/tandai-terjual', [InventoryAssetController::class, 'tandaiTerjual'])->whereNumber('id');
        Route::post('/{id}/tandai-liquidated', [InventoryAssetController::class, 'tandaiLiquidated'])->whereNumber('id');
        Route::post('/{id}/rollback', [InventoryAssetController::class, 'prosesRollback'])->whereNumber('id');
        Route::post('/{id}/rollback/approve', [InventoryAssetController::class, 'approveRollback'])->whereNumber('id');
    });

    Route::prefix('servis')->group(function () {
        Route::get('/master-data', [ServisController::class, 'getMasterData']);
        Route::post('/master-checkpoint', [ServisController::class, 'storeMasterCheckpoint']);
        Route::get('/search-aset', [ServisController::class, 'searchAset']);
        Route::get('/aset-info/{id}', [ServisController::class, 'getAsetInfo']);
        Route::get('/list', [ServisController::class, 'listServis']);
        Route::get('/{id}/detail-log', [ServisController::class, 'detailLog']);
        Route::post('/store-mandiri', [ServisController::class, 'storeMandiri']);
        Route::post('/{id}/assign', [ServisController::class, 'assignPetugas']);
        Route::post('/{id}/submit-hasil', [ServisController::class, 'submitHasilKerja']);
        Route::post('/{id}/verifikasi-final', [ServisController::class, 'verifikasiFinal']);
    });

    // Di dalam Route::middleware('auth:sanctum')->group(function () { ...
    Route::prefix('preventif')->group(function () {
        Route::get('/riwayat', [PreventifController::class, 'index']);
        Route::get('/search-terdistribusi', [PreventifController::class, 'searchTerdistribusi']);
        Route::get('/form-master/{asetId}', [PreventifController::class, 'formMaster']);
        Route::post('/store', [PreventifController::class, 'store']);
        Route::get('/detail/{id}', [PreventifController::class, 'getDetail']);

        // Route Workflow Pembatalan Preventive (tambahkan 2 baris ini)
        Route::post('/{id}/ajukan-batal', [PreventifController::class, 'ajukanBatal']);
        Route::post('/{id}/konfirmasi-batal', [PreventifController::class, 'konfirmasiBatal']);
    });

    Route::prefix('lending')->group(function () {
        Route::get('/', [LaptopLendingController::class, 'index']);
        Route::get('/cari-pool', [LaptopLendingController::class, 'cariAsetTersedia']);
        Route::post('/unit/daftarkan', [LaptopLendingController::class, 'daftarkanUnit']);
        Route::put('/unit/{id}/ubah-site', [LaptopLendingController::class, 'ubahSite']);
        Route::delete('/unit/{id}/lepas', [LaptopLendingController::class, 'lepasUnit']);

        Route::post('/store', [LaptopLendingController::class, 'store']);
        Route::post('/pengembalian/{id}', [LaptopLendingController::class, 'ajukanPengembalian']);
        Route::post('/batal/{id}', [LaptopLendingController::class, 'batalPeminjaman']);
        Route::get('/history/{id}', [LaptopLendingController::class, 'getTaskHistory']);
    });

    // Asset Assignment (Aset Masuk) Workflow Mobile API
    Route::prefix('asset-assignment')->group(function () {
        // Dropdown & Master Data
        Route::get('/master-data', [AssetAssignmentController::class, 'getMasterFormData']);
        Route::get('/generate-hostname', [AssetAssignmentController::class, 'generateHostname']);
        Route::get('/live-search', [AssetAssignmentController::class, 'liveSearch']);
        Route::get('/{id}/spec', [AssetAssignmentController::class, 'getSpesifikasi']);
        Route::get('/{id}/history', [AssetAssignmentController::class, 'getHistory']);

        // Transaksi Alur Tugas
        Route::post('/store-input', [AssetAssignmentController::class, 'storeInput']);
        Route::post('/{id}/approval', [AssetAssignmentController::class, 'prosesApproval']);
        Route::post('/{id}/checkpoint', [AssetAssignmentController::class, 'submitCheckpoint']);
        Route::post('/{id}/verifikasi-final', [AssetAssignmentController::class, 'verifikasiFinal']);
        Route::delete('/{id}', [AssetAssignmentController::class, 'destroy']);
    });

Route::prefix('pindah-aset')->group(function () {
    Route::get('/', [PindahAsetController::class, 'index']);
    Route::get('/storage', [PindahAsetController::class, 'storage']);                       // BARU
    Route::get('/search-aset', [PindahAsetController::class, 'searchAsetBolehPindah']);
    Route::get('/aset-detail/{id?}', [PindahAsetController::class, 'getAsetDetail']);
    Route::get('/history/{id}', [PindahAsetController::class, 'getTaskHistory']);

    Route::post('/catat-penarikan', [PindahAsetController::class, 'catatPenarikan']);
    Route::post('/tindak-lanjut/{asetId}', [PindahAsetController::class, 'tindakLanjut']);
    Route::post('/batalkan-disposisi/{asetId}', [PindahAsetController::class, 'batalkanDisposisiFinal']);
    Route::post('/approve-rollback/{asetId}', [PindahAsetController::class, 'approveRollback']); // BARU
    Route::post('/batalkan-tiket/{id}', [PindahAsetController::class, 'batalkanTiket']);
});

// Scan & Manajemen Aset (Selaras dengan MasterAssetController)
Route::get('/inventory/scan', [App\Http\Controllers\Api\AssetScanApiController::class, 'scan']);
Route::get('/inventory/{id}', [App\Http\Controllers\Api\AssetScanApiController::class, 'show']);
Route::put('/inventory/{id}', [App\Http\Controllers\Api\AssetScanApiController::class, 'update']);
Route::post('/inventory/{id}/tandai-terjual', [App\Http\Controllers\Api\AssetScanApiController::class, 'tandaiTerjual']);
Route::post('/inventory/{id}/tandai-liquidated', [App\Http\Controllers\Api\AssetScanApiController::class, 'tandaiLiquidated']);
Route::post('/inventory/{id}/rollback', [App\Http\Controllers\Api\AssetScanApiController::class, 'prosesRollback']);
Route::post('/inventory/{id}/approve-rollback', [App\Http\Controllers\Api\AssetScanApiController::class, 'approveRollback']);

// Direct Preventive & PDF dari Hasil Scan
Route::get('/preventif/checklist/{asetId}', [App\Http\Controllers\Api\AssetScanApiController::class, 'getFormChecklist']);
Route::post('/preventif/store-checklist', [App\Http\Controllers\Api\AssetScanApiController::class, 'storeChecklist']);
Route::get('/preventif/download/{id}', [App\Http\Controllers\PreventifController::class, 'downloadPdf']);

Route::prefix('notifications')->group(function () {
    Route::get('/', [App\Http\Controllers\Api\NotificationController::class, 'index']);
    Route::post('/read-all', [App\Http\Controllers\Api\NotificationController::class, 'markAllRead']);
    Route::post('/{id}/read', [App\Http\Controllers\Api\NotificationController::class, 'markAsRead']);
});
});