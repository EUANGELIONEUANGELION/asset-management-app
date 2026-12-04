<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AssetAssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistributionController;
use App\Http\Controllers\LaptopLendingController;
use App\Http\Controllers\MasterAssetController;
use App\Http\Controllers\MasterBrandController;
use App\Http\Controllers\MasterOrganisasiController;
use App\Http\Controllers\MasterPreventiveController;
use App\Http\Controllers\MasterPtPemilikController;
use App\Http\Controllers\MasterRuanganController;
use App\Http\Controllers\MasterSpekController;
use App\Http\Controllers\PindahAsetController;
use App\Http\Controllers\PreventifController;
use App\Http\Controllers\PublicSearchAsetController;
use App\Http\Controllers\PublicServisController;
use App\Http\Controllers\QrPoolController;
use App\Http\Controllers\ServisController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// ─── ROOT ─────────────────────────────────────────────────────────────────────
Route::get('/', fn() => redirect('/login'));

// ─── PORTAL PUBLIK PENGAJUAN SERVIS (TANPA LOGIN) ─────────────────────────────
Route::prefix('permohonan-servis')->name('public.servis.')->group(function () {
    Route::get('/', [PublicServisController::class, 'index'])->name('index');
    Route::get('/search-aset', [PublicServisController::class, 'searchAset'])->name('search-aset');
    Route::post('/', [PublicServisController::class, 'store'])->name('store');
    Route::get('/sukses', [PublicServisController::class, 'sukses'])->name('sukses');
    Route::get('/sub-departemen', [PublicServisController::class, 'getSubDepartemenByDept'])->name('sub-dept');
});

// ─── PENCARIAN ASET PUBLIK (TANPA LOGIN) ──────────────────────────────────────
Route::prefix('public/search-aset')->name('public.search_aset.')->group(function () {
    Route::get('/', [PublicSearchAsetController::class, 'index'])->name('index');
    Route::get('/query', [PublicSearchAsetController::class, 'search'])->name('query');
    Route::get('/detail/{id}', [PublicSearchAsetController::class, 'detail'])->name('detail');
});

// ─── GUEST ONLY (HALAMAN LOGIN) ───────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// ─── AUTH ONLY (SISTEM INTERNAL / PERLU LOGIN) ────────────────────────────────
Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

    // ── MASTER BRAND ──────────────────────────────────────────────────────────
    Route::resource('master-brand', MasterBrandController::class)->names('master_brand');

    // ── MASTER ASET / MONITORING & APPROVAL ───────────────────────────────────
    Route::prefix('master-aset')->name('master_aset.')->group(function () {
        Route::get('/', [AssetAssignmentController::class, 'index'])->name('index');
        Route::get('/live-search', [AssetAssignmentController::class, 'liveSearch'])->name('liveSearch');

        // Input & Edit Data Officer
        Route::get('/input/{id?}', [AssetAssignmentController::class, 'formInput'])->name('formInput');
        Route::post('/store-input', [AssetAssignmentController::class, 'storeInput'])->name('storeInput');

        // Approval Supervisor
        Route::get('/approval/{id}', [AssetAssignmentController::class, 'formApproval'])->name('formApproval');
        Route::post('/proses-approval/{id}', [AssetAssignmentController::class, 'prosesApproval'])->name('prosesApproval');

        // Edit Penugasan Tim
        Route::post('/{id}/edit-penugasan', [AssetAssignmentController::class, 'editPenugasan'])->name('editPenugasan');

        // Checkpoint Teknisi
        Route::get('/checkpoint/{id}', [AssetAssignmentController::class, 'formCheckpoint'])->name('formCheckpoint');
        Route::post('/submit-checkpoint/{id}', [AssetAssignmentController::class, 'submitCheckpoint'])->name('submitCheckpoint');

        // Verifikasi Akhir Supervisor
        Route::get('/{id}/verifikasi-akhir', [AssetAssignmentController::class, 'formVerifikasiAkhir'])->name('formVerifikasiAkhir');
        Route::post('/{id}/verifikasi-final', [AssetAssignmentController::class, 'verifikasiFinal'])->name('verifikasiFinal');

        // Konfirmasi pengiriman unit terdistribusi
        Route::post('/{id}/konfirmasi-terkirim', [AssetAssignmentController::class, 'konfirmasiTerkirim'])->name('konfirmasiTerkirim');

        // Hapus Aset (mendukung /master-aset/destroy/{id} dan /master-aset/{id})
        Route::delete('/destroy/{id}', [AssetAssignmentController::class, 'destroy'])->name('destroy');
        Route::delete('/{id}', [AssetAssignmentController::class, 'destroy']);
    });

    // ── API HELPER MASTER ASET ────────────────────────────────────────────────
    Route::get('/api/generate-hostname', [AssetAssignmentController::class, 'generateHostname'])->name('api.generateHostname');
    Route::get('/api/task-history/{id}', [AssetAssignmentController::class, 'getHistory'])->name('api.taskHistory');
    Route::get('/api/get-spesifikasi/{id}', [AssetAssignmentController::class, 'getSpesifikasi'])->name('api.getSpesifikasi');
    Route::get('/api/asset-specs/{id}', [AssetAssignmentController::class, 'getSpesifikasi'])->name('api.assetSpecs');

    // ── PREVENTIF ─────────────────────────────────────────────────────────────
    Route::prefix('preventif')->name('master_aset.preventif.')->group(function () {
        Route::get('/', [PreventifController::class, 'index'])->name('index');
        Route::get('/search-terdistribusi', [PreventifController::class, 'searchAsetTerdistribusi'])->name('search-terdistribusi');
        Route::get('/checklist/{asetId}', [PreventifController::class, 'formChecklist'])->name('checklist');
        Route::post('/store-checklist', [PreventifController::class, 'storeChecklist'])->name('store_checklist');
        Route::get('/detail-rincian/{id}', [PreventifController::class, 'getDetailRincian'])->name('detail-rincian');
        Route::get('/download/{id}', [PreventifController::class, 'downloadPdf'])->name('download');
        Route::post('/download-bulk-pdf', [PreventifController::class, 'downloadBulkPdf'])->name('download_bulk');

        // Pembatalan Preventive
        Route::post('/{id}/ajukan-batal', [PreventifController::class, 'ajukanBatal'])->name('ajukan_batal');
        Route::post('/{id}/konfirmasi-batal', [PreventifController::class, 'konfirmasiBatal'])->name('konfirmasi_batal');
    });

    // ── PINDAH ASET / MUTASI GUDANG ───────────────────────────────────────────
    Route::prefix('master-aset/pindah-aset')->name('pindah_aset.')->group(function () {
        Route::get('/', [PindahAsetController::class, 'index'])->name('index');
        Route::get('/datatable', [PindahAsetController::class, 'datatable'])->name('datatable');

        Route::get('/search-aset-boleh-pindah', [PindahAsetController::class, 'searchAsetBolehPindah'])->name('search_aset');
        Route::get('/get-aset-detail/{id?}', [PindahAsetController::class, 'getAsetDetail'])->name('aset_detail');
        Route::get('/history/{id}', [PindahAsetController::class, 'getTaskHistory'])->name('history');

        // Tahap 1: Pencatatan pindah aset ke Storage TS
        Route::post('/catat-pindah', [PindahAsetController::class, 'catatPenarikan'])->name('assign');

        // Tahap 2: Tindak lanjut kondisi, pembatalan final & persetujuan rollback
        Route::post('/tindak-lanjut/{asetId}', [PindahAsetController::class, 'tindakLanjut'])->name('tindak_lanjut');
        Route::post('/batalkan-final/{asetId}', [PindahAsetController::class, 'batalkanDisposisiFinal'])->name('batalkan_final');
        Route::post('/approve-rollback/{asetId}', [PindahAsetController::class, 'approveRollback'])->name('approve_rollback');

        // Pembatalan tiket pindah
        Route::post('/batalkan-tiket/{id}', [PindahAsetController::class, 'batalkanTiket'])->name('batalkan_tiket');
    });

    // ── DISTRIBUSI DIVISI ─────────────────────────────────────────────────────
    Route::prefix('distribution')->name('distribution.')->group(function () {
        Route::get('/', [DistributionController::class, 'index'])->name('index');
        Route::get('/datatable', [DistributionController::class, 'datatable'])->name('datatable');
        Route::get('/task-history/{id}', [DistributionController::class, 'getTaskHistory'])->whereNumber('id')->name('taskHistory');
        Route::post('/assign', [DistributionController::class, 'tugaskanDistribusi'])->name('assign');
        Route::put('/update/{id}', [DistributionController::class, 'updateDistribusi'])->whereNumber('id')->name('update');
    });

    // ── MASTER SPESIFIKASI ────────────────────────────────────────────────────
    Route::prefix('master-spesifikasi')->name('master_spek.')->group(function () {
        Route::get('/', [MasterSpekController::class, 'index'])->name('index');
        Route::post('/kategori', [MasterSpekController::class, 'storeKategori'])->name('kategori.store');
        Route::put('/kategori/{id}', [MasterSpekController::class, 'updateKategori'])->name('kategori.update');
        Route::delete('/kategori/{id}', [MasterSpekController::class, 'destroyKategori'])->name('kategori.destroy');

        Route::get('/kategori/{id}/fields', [MasterSpekController::class, 'manageFields'])->name('fields.manage');
        Route::post('/kategori/{id}/fields', [MasterSpekController::class, 'storeField'])->name('fields.store');
        Route::put('/fields/{id}', [MasterSpekController::class, 'updateField'])->name('fields.update');
        Route::delete('/fields/{id}', [MasterSpekController::class, 'destroyField'])->name('fields.destroy');

        Route::post('/fields/{id}/options', [MasterSpekController::class, 'storeOption'])->name('options.store');
        Route::put('/options/{id}', [MasterSpekController::class, 'updateOption'])->name('options.update');
        Route::delete('/options/{id}', [MasterSpekController::class, 'destroyOption'])->name('options.destroy');
    });

    // ── LENDING LAPTOP ────────────────────────────────────────────────────────
    Route::prefix('lending')->name('lending.')->group(function () {
        Route::get('/', [LaptopLendingController::class, 'index'])->name('index');
        Route::post('/store', [LaptopLendingController::class, 'store'])->name('store');
        Route::post('/pengembalian/{id}', [LaptopLendingController::class, 'ajukanPengembalian'])->name('pengembalian');
        Route::post('/batal/{id}', [LaptopLendingController::class, 'batalPeminjaman'])->name('batal');
        Route::get('/task-history/{id}', [LaptopLendingController::class, 'getTaskHistory'])->name('task_history');

        // Manajemen unit pool
        Route::get('/unit-master/cari-pool', [LaptopLendingController::class, 'cariAsetTersedia'])->name('unit.cari_pool');
        Route::post('/unit-master/daftarkan', [LaptopLendingController::class, 'daftarkanUnit'])->name('unit.daftarkan');
        Route::put('/unit-master/ubah-site/{id}', [LaptopLendingController::class, 'ubahSite'])->name('unit.ubah_site');
        Route::delete('/unit-master/lepas/{id}', [LaptopLendingController::class, 'lepasUnit'])->name('unit.lepas');
    });

    // ── USER MANAGEMENT ───────────────────────────────────────────────────────
    Route::get('/user-management', [UserManagementController::class, 'index'])->name('user_management.index');
    Route::put('/user-management/update/{id}', [UserManagementController::class, 'update'])->name('user_management.update');

    Route::middleware('can:isAdmin')->group(function () {
        Route::post('/user-management/store', [UserManagementController::class, 'store'])->name('user_management.store');
        Route::delete('/user-management/delete/{id}', [UserManagementController::class, 'destroy'])->name('user_management.destroy');
    });

    // ── INVENTORY ASSETS ──────────────────────────────────────────────────────
    Route::prefix('inventory-assets')->name('inventory_aset.')->group(function () {
        Route::get('/', [MasterAssetController::class, 'index'])->name('index');
        Route::get('/generate-hostname', [MasterAssetController::class, 'generateHostname'])->name('generate_hostname');

        // Export Excel: wajib sebelum /{id} agar tidak tertelan sebagai parameter ID
        Route::get('/export-excel', [MasterAssetController::class, 'exportExcel'])->name('export_excel');

        Route::get('/{id}', [MasterAssetController::class, 'show'])->name('show');
        Route::put('/update/{id}', [MasterAssetController::class, 'update'])->name('update');

        // Siklus disposisi aset
        Route::post('/{id}/tandai-liquidated', [MasterAssetController::class, 'tandaiLiquidated'])->name('tandai_liquidated');
        Route::post('/{id}/tandai-terjual', [MasterAssetController::class, 'tandaiTerjual'])->name('tandai_terjual');

        // Workflow rollback bertingkat
        Route::post('/{id}/proses-rollback', [MasterAssetController::class, 'prosesRollback'])->name('proses_rollback');
        Route::post('/{id}/approve-rollback', [MasterAssetController::class, 'approveRollback'])->name('approve_rollback');
    });

    // ── QR POOL ───────────────────────────────────────────────────────────────
    Route::prefix('qr-pool')->name('qr_pool.')->group(function () {
        Route::get('/', [QrPoolController::class, 'index'])->name('index');
        Route::post('/', [QrPoolController::class, 'store'])->name('store');
        Route::delete('/batch', [QrPoolController::class, 'destroyBatch'])->name('destroyBatch');
        Route::post('/download-pdf', [QrPoolController::class, 'downloadPdf'])->name('downloadPdf');
        Route::get('/api/kosong', [QrPoolController::class, 'apiKosong'])->name('apiKosong');
        Route::get('/aset-spec/{asetId}', [QrPoolController::class, 'asetDetail'])->name('asetDetail');
        Route::delete('/{id}', [QrPoolController::class, 'destroy'])->name('destroy');
    });

    // ── ACTIVITY LOGS ─────────────────────────────────────────────────────────
    Route::prefix('activity-logs')->name('activity-logs.')->group(function () {
        Route::get('/', [ActivityLogController::class, 'index'])->name('index');
        Route::get('/live-search', [ActivityLogController::class, 'liveSearch'])->name('liveSearch');
        Route::get('/export-csv', [ActivityLogController::class, 'exportCsv'])->name('export');
        Route::get('/{id}', [ActivityLogController::class, 'show'])->name('show');
    });

    // ── MASTER ORGANISASI (LOKASI & DEPARTEMEN) ───────────────────────────────
    Route::get('/master-organisasi', [MasterOrganisasiController::class, 'index'])->name('master-organisasi.index');
    Route::post('/master-organisasi/lokasi', [MasterOrganisasiController::class, 'storeLokasi'])->name('master-organisasi.lokasi.store');
    Route::put('/master-organisasi/lokasi/{id}', [MasterOrganisasiController::class, 'updateLokasi'])->name('master-organisasi.lokasi.update');
    Route::post('/master-organisasi/departemen', [MasterOrganisasiController::class, 'storeDepartemen'])->name('master-organisasi.departemen.store');
    Route::put('/master-organisasi/departemen/{id}', [MasterOrganisasiController::class, 'updateDepartemen'])->name('master-organisasi.departemen.update');
    Route::post('/master-organisasi/sub-departemen', [MasterOrganisasiController::class, 'storeSubDepartemen'])->name('master-organisasi.sub-departemen.store');
    Route::put('/master-organisasi/sub-departemen/{id}', [MasterOrganisasiController::class, 'updateSubDepartemen'])->name('master-organisasi.sub-departemen.update');
    Route::delete('/master-organisasi/sub-departemen/{id}', [MasterOrganisasiController::class, 'deleteSubDepartemen'])->name('master-organisasi.sub-departemen.delete');
    Route::get('/api/sub-departemen', [MasterOrganisasiController::class, 'getSubDepartemenByDept'])->name('api.sub-departemen');

    // ── MASTER PT PEMILIK ─────────────────────────────────────────────────────
    Route::resource('master-pt', MasterPtPemilikController::class)->names([
        'index' => 'master_pt.index',
        'store' => 'master_pt.store',
        'update' => 'master_pt.update',
        'destroy' => 'master_pt.destroy',
    ]);

    // ── MODUL SERVIS INTERNAL IT ──────────────────────────────────────────────
    Route::prefix('servis')->name('servis.')->group(function () {
        Route::get('/', [ServisController::class, 'index'])->name('index');
        Route::get('/datatable', [ServisController::class, 'datatable'])->name('datatable');
        Route::get('/detail-log/{id}', [ServisController::class, 'detailLog'])->name('detail-log');
        Route::post('/store-mandiri', [ServisController::class, 'storeMandiri'])->name('store-mandiri');

        // Penugasan (POST) & fallback GET
        Route::post('/assign/{id}', [ServisController::class, 'assignPetugas'])->name('assign');
        Route::get('/assign/{id}', fn() => redirect()->route('servis.index'));

        // Submit hasil (POST) & fallback GET
        Route::post('/submit-hasil/{id}', [ServisController::class, 'submitHasilKerja'])->name('submit-hasil');
        Route::get('/submit-hasil/{id}', fn() => redirect()->route('servis.index'));

        // Verifikasi (POST) & fallback GET
        Route::post('/verifikasi/{id}', [ServisController::class, 'verifikasiFinal'])->name('verifikasi');
        Route::get('/verifikasi/{id}', fn() => redirect()->route('servis.index'));

        Route::get('/aset-info/{id}', [ServisController::class, 'getAsetInfo'])->name('aset-info');
        Route::get('/checkpoint-templates', [ServisController::class, 'getCheckpointTemplates'])->name('checkpoint-templates');
        Route::post('/master-checkpoint', [ServisController::class, 'storeMasterCheckpoint'])->name('master-checkpoint.store');
        Route::delete('/master-checkpoint/{id}', [ServisController::class, 'deleteMasterCheckpoint'])->name('master-checkpoint.delete');
        Route::get('/search-aset', [PublicServisController::class, 'searchAset'])->name('search-aset');
    });

    // ── MASTER PREVENTIVE ─────────────────────────────────────────────────────
    Route::prefix('master-preventive')->name('master_preventive.')->group(function () {
        Route::get('/', [MasterPreventiveController::class, 'index'])->name('index');
        Route::post('/item', [MasterPreventiveController::class, 'storeItem'])->name('item.store');
        Route::put('/item/{id}', [MasterPreventiveController::class, 'updateItem'])->name('item.update');
        Route::delete('/item/{id}', [MasterPreventiveController::class, 'destroyItem'])->name('item.destroy');
        Route::post('/update-order', [MasterPreventiveController::class, 'updateOrder'])->name('update-order');
        Route::get('/api/template', [MasterPreventiveController::class, 'getTemplateChecklist'])->name('api.template');
    });

    // ── MASTER RUANGAN ────────────────────────────────────────────────────────
    Route::prefix('master-ruangan')->name('master_ruangan.')->group(function () {
        Route::get('/', [MasterRuanganController::class, 'index'])->name('index');
        Route::post('/', [MasterRuanganController::class, 'store'])->name('store');
        Route::put('/{id}', [MasterRuanganController::class, 'update'])->name('update');
        Route::delete('/{id}', [MasterRuanganController::class, 'destroy'])->name('destroy');
    });
});