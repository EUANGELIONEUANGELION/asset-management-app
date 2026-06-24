<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AssetAssignmentController;
use App\Http\Controllers\MasterAssetController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\DistributionController;
use App\Http\Controllers\LaptopLendingController;
use Illuminate\Support\Facades\Route;

// ─── ROOT ─────────────────────────────────────────────────────────────────────
Route::get('/', fn() => redirect('/login'));

// ─── GUEST ONLY ───────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// ─── AUTH ONLY ────────────────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', fn() => view('dashboard'))->name('dashboard');

    // ── Master Aset & Assignment ──────────────────────────────────────────────
    Route::get('/master-aset',                [AssetAssignmentController::class, 'index'])->name('master_aset.index');
    Route::get('/master-aset/input/{id}',     [AssetAssignmentController::class, 'formInput'])->name('master_aset.formInput');
    Route::get('/master-aset/approval/{id}',  [AssetAssignmentController::class, 'formApproval'])->name('master_aset.formApproval');

    Route::post('/aset/store',                [AssetAssignmentController::class, 'storeTask'])->name('aset.storeTask');
    Route::put('/aset/update/{id}',           [AssetAssignmentController::class, 'updateTask'])->name('aset.updateTask');
    Route::delete('/aset/delete/{id}',        [AssetAssignmentController::class, 'destroyTask'])->name('aset.destroyTask');
    Route::post('/aset/confirm/{id}',         [AssetAssignmentController::class, 'confirmTask']);
    Route::post('/aset/submit-data/{id}',     [AssetAssignmentController::class, 'submitAssetData']);
    Route::post('/aset/verify/{id}',          [AssetAssignmentController::class, 'verifyApproval'])->name('aset.verify');
    Route::get('/api/task-history/{id}',      [AssetAssignmentController::class, 'getTaskHistory'])->name('api.task_history');
    Route::get('/api/get-checkpoints/{assignment_id}', [AssetAssignmentController::class, 'getCheckpoints']);
    Route::post('/aset/submit/{id}',          [AssetAssignmentController::class, 'submitAssetData'])->name('master_aset.submitAssetData');

    // ── DISTRIBUSI & MUTASI ──
    Route::prefix('distribution')->name('distribution.')->group(function () {
        Route::get('/', [DistributionController::class, 'index'])->name('index');
        Route::post('/assign', [DistributionController::class, 'tugaskanDistribusi'])->name('assign');
        Route::put('/edit/{id}', [DistributionController::class, 'editPenugasan'])->name('edit');
        Route::delete('/hapus/{id}', [DistributionController::class, 'hapusPenugasan'])->name('hapus');
        Route::post('/confirm/{id}', [DistributionController::class, 'konfirmasiAmbilBarang'])->name('confirm');
        Route::post('/submit-penerima/{id}', [DistributionController::class, 'simpanInputPenerima'])->name('submitPenerima');
        Route::post('/validate/{id}', [DistributionController::class, 'validasiSupervisor'])->name('validate');
        Route::post('/submit-bast/{id}', [DistributionController::class, 'simpanBast'])->name('submitBast');
        Route::post('/validate-bast/{id}', [DistributionController::class, 'validasiBast'])->name('validateBast');
        Route::get('/task-history/{id}', [DistributionController::class, 'getTaskHistory'])->name('taskHistory');
        Route::post('/lending/resubmit-approval/{id}', [LaptopLendingController::class, 'resubmitApproval'])->name('lending.resubmitApproval');
        Route::post('/submit-serah-terima/{id}', [LaptopLendingController::class, 'submitSerahTerima'])->name('submitSerahTerima');
        Route::delete('/lending/destroy/{id}', [LaptopLendingController::class, 'destroy'])->name('lending.destroy');
    });

    // ── MODUL BARU: PEMINJAMAN LAPTOP (SESUAI BPMN) ──
// ── MODUL BARU: PEMINJAMAN LAPTOP (SESUAI BPMN) ──
// ── MODUL BARU: PEMINJAMAN LAPTOP (SESUAI BPMN) ──

// routes/web.php — Lending / Peminjaman Device

Route::prefix('lending')->name('lending.')->middleware(['auth'])->group(function () {

    Route::get('/',                               [LaptopLendingController::class, 'index'])->name('index');
    Route::post('/',                              [LaptopLendingController::class, 'store'])->name('store');

    Route::get('/aset-detail/{aset}',             [LaptopLendingController::class, 'getAsetDetail'])->name('aset.detail');
    Route::get('/task-history/{lending}',         [LaptopLendingController::class, 'getTaskHistory'])->name('task.history');

    Route::post('/submit-serah-terima/{lending}', [LaptopLendingController::class, 'submitSerahTerima'])->name('submit.serah.terima');
    Route::post('/confirm-barcode/{lending}',     [LaptopLendingController::class, 'confirmBarcode'])->name('confirmBarcode');
Route::post('/ajukan-pengembalian/{lending}', [LaptopLendingController::class, 'ajukanPengembalian'])->name('ajukan.pengembalian');

    Route::post('/validate-lending/{lending}',      [LaptopLendingController::class, 'validatePeminjaman'])->name('validate.lending');
    Route::post('/validate-bast-final/{lending}',   [LaptopLendingController::class, 'validateBastFinal'])->name('validate.bast.final');
    Route::post('/validate-pengembalian/{lending}', [LaptopLendingController::class, 'validatePengembalian'])->name('validate.pengembalian');
});

    // ── User Management ──
    Route::middleware(['auth', 'can:isAdmin'])->group(function () {
        Route::get('/user-management',                [UserManagementController::class, 'index'])->name('user_management.index');
        Route::post('/user-management/store',         [UserManagementController::class, 'store'])->name('user_management.store');
        Route::put('/user-management/update/{id}',    [UserManagementController::class, 'update'])->name('user_management.update');
        Route::delete('/user-management/delete/{id}', [UserManagementController::class, 'destroy'])->name('user_management.destroy');
    });

    // ── Inventory Aset ──
    Route::get('/inventory-assets',          [MasterAssetController::class, 'index'])->name('inventory_aset.index');
    Route::get('/inventory-assets/detail/{id}', [MasterAssetController::class, 'show'])->name('inventory_aset.show');
    Route::delete('/inventory-assets/delete/{id}',[MasterAssetController::class, 'destroy'])->name('inventory_aset.destroy');
});