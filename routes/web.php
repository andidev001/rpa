<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupRestoreController;
use App\Http\Controllers\CashBookController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\ChangeApprovalController;
use App\Http\Controllers\CleaningProcessingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataTableController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\LiveBirdPurchaseController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\PeriodicReportController;
use App\Http\Controllers\ProductionWeighingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SalesReturnController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SlaughterProcessController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WeighingInspectionController;
use Illuminate\Support\Facades\Route;

// Authentication Routes (Registrasi publik dinonaktifkan — akun dikelola Admin di Pengaturan)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Protected RPA Application Routes dengan Pembatasan Role (RBAC)
Route::middleware('auth')->group(function () {
    // 1. Dashboard, Panduan PDF, Notifikasi & Status Pengajuan (Semua Role)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pdf/panduan', [PdfController::class, 'userGuide'])->name('pdf.user-guide');
    Route::get('/notifikasi/tagihan-belum-lunas', [DashboardController::class, 'dueNotifications'])->name('notifications.due-bills');
    Route::get('/persetujuan', [ChangeApprovalController::class, 'index'])->name('approvals.index');

    // === HULU & PRODUKSI: Super Admin, Admin & Operator (Edit/Hapus wajib persetujuan Super Admin) ===
    Route::middleware(['role:admin,operator', 'approval'])->group(function () {
        // 2. Data Supplier
        Route::get('/supplier', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/supplier', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::patch('/supplier/{supplier}/toggle', [SupplierController::class, 'toggleActive'])->name('suppliers.toggle');
        Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        // 4. Pembelian Ayam
        Route::get('/pembelian', [LiveBirdPurchaseController::class, 'index'])->name('purchases.index');
        Route::post('/pembelian', [LiveBirdPurchaseController::class, 'store'])->name('purchases.store');
        Route::put('/pembelian/{purchase}', [LiveBirdPurchaseController::class, 'update'])->name('purchases.update');
        Route::delete('/pembelian/{purchase}', [LiveBirdPurchaseController::class, 'destroy'])->name('purchases.destroy');

        // 5. Penerimaan Ayam
        Route::get('/penimbangan-pemeriksaan', [WeighingInspectionController::class, 'index'])->name('inspections.index');
        Route::post('/penimbangan-pemeriksaan', [WeighingInspectionController::class, 'store'])->name('inspections.store');
        Route::put('/penimbangan-pemeriksaan/{inspection}', [WeighingInspectionController::class, 'update'])->name('inspections.update');
        Route::delete('/penimbangan-pemeriksaan/{inspection}', [WeighingInspectionController::class, 'destroy'])->name('inspections.destroy');

        // 6. Produksi: Pemotongan & Pembersihan/Pengolahan
        Route::get('/pemotongan', [SlaughterProcessController::class, 'index'])->name('slaughters.index');
        Route::post('/pemotongan', [SlaughterProcessController::class, 'store'])->name('slaughters.store');
        Route::put('/pemotongan/{slaughter}', [SlaughterProcessController::class, 'update'])->name('slaughters.update');
        Route::delete('/pemotongan/{slaughter}', [SlaughterProcessController::class, 'destroy'])->name('slaughters.destroy');

        Route::get('/pembersihan-pengolahan', [CleaningProcessingController::class, 'index'])->name('cleanings.index');
        Route::post('/pembersihan-pengolahan', [CleaningProcessingController::class, 'store'])->name('cleanings.store');
        Route::put('/pembersihan-pengolahan/{cleaning}', [CleaningProcessingController::class, 'update'])->name('cleanings.update');
        Route::delete('/pembersihan-pengolahan/{cleaning}', [CleaningProcessingController::class, 'destroy'])->name('cleanings.destroy');

        Route::get('/dt/suppliers', [DataTableController::class, 'suppliers'])->name('dt.suppliers');
        Route::get('/dt/purchases', [DataTableController::class, 'purchases'])->name('dt.purchases');
        Route::get('/dt/inspections', [DataTableController::class, 'inspections'])->name('dt.inspections');
        Route::get('/dt/slaughters', [DataTableController::class, 'slaughters'])->name('dt.slaughters');
        Route::get('/dt/cleanings', [DataTableController::class, 'cleanings'])->name('dt.cleanings');
    });

    // === HASIL PRODUKSI: Super Admin, Admin, Operator & Gudang ===
    Route::middleware(['role:admin,operator,gudang', 'approval'])->group(function () {
        Route::get('/penimbangan-produksi', [ProductionWeighingController::class, 'index'])->name('production-weighings.index');
        Route::post('/penimbangan-produksi', [ProductionWeighingController::class, 'store'])->name('production-weighings.store');
        Route::put('/penimbangan-produksi/{weighing}', [ProductionWeighingController::class, 'update'])->name('production-weighings.update');
        Route::delete('/penimbangan-produksi/{weighing}', [ProductionWeighingController::class, 'destroy'])->name('production-weighings.destroy');
        Route::get('/dt/production-weighings', [DataTableController::class, 'productionWeighings'])->name('dt.production-weighings');
    });

    // === GUDANG / STOK: Semua Role (Kasir perlu cek stok) ===
    Route::middleware(['role:admin,operator,kasir,gudang', 'approval'])->group(function () {
        Route::get('/stok-penyimpanan', [StockController::class, 'index'])->name('stocks.index');
        Route::post('/stok-penyimpanan/penyesuaian', [StockController::class, 'adjust'])->name('stocks.adjust');
        Route::put('/stok-penyimpanan/{stock}', [StockController::class, 'update'])->name('stocks.update');
        Route::delete('/stok-penyimpanan/{stock}', [StockController::class, 'destroy'])->name('stocks.destroy');
        Route::get('/dt/stocks', [DataTableController::class, 'stocks'])->name('dt.stocks');
        Route::get('/dt/stock-movements', [DataTableController::class, 'stockMovements'])->name('dt.stock-movements');
    });

    // === PENGIRIMAN & SURAT JALAN: Super Admin, Admin, Kasir & Gudang ===
    Route::middleware(['role:admin,kasir,gudang', 'approval'])->group(function () {
        Route::get('/pengiriman', [DeliveryController::class, 'index'])->name('deliveries.index');
        Route::put('/pengiriman/{delivery}', [DeliveryController::class, 'update'])->name('deliveries.update');
        Route::patch('/pengiriman/{delivery}/status', [DeliveryController::class, 'updateStatus'])->name('deliveries.update-status');
        Route::delete('/pengiriman/{delivery}', [DeliveryController::class, 'destroy'])->name('deliveries.destroy');
        Route::get('/penjualan-pengiriman/{sale}/surat-jalan', [SalesOrderController::class, 'deliveryNote'])->name('sales.delivery-note');
        Route::get('/pdf/surat-jalan/{sale}', [PdfController::class, 'deliveryNote'])->name('pdf.delivery-note');
        Route::get('/dt/deliveries', [DataTableController::class, 'deliveries'])->name('dt.deliveries');
    });

    // === PENJUALAN, KASIR, PELANGGAN, KEUANGAN & LAPORAN: Super Admin, Admin & Kasir ===
    Route::middleware(['role:admin,kasir', 'approval'])->group(function () {
        // 3. Data Pelanggan
        Route::get('/pelanggan', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/pelanggan', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/pelanggan/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/pelanggan/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        // 9. Penjualan & Retur Penjualan
        Route::get('/penjualan-pengiriman', [SalesOrderController::class, 'index'])->name('sales.index');
        Route::post('/penjualan-pengiriman', [SalesOrderController::class, 'store'])->name('sales.store');
        Route::put('/penjualan-pengiriman/{sale}', [SalesOrderController::class, 'update'])->name('sales.update');
        Route::patch('/penjualan-pengiriman/{sale}/status', [SalesOrderController::class, 'updateStatus'])->name('sales.update-status');
        Route::delete('/penjualan-pengiriman/{sale}', [SalesOrderController::class, 'destroy'])->name('sales.destroy');

        Route::get('/retur-penjualan', [SalesReturnController::class, 'index'])->name('returns.index');
        Route::post('/retur-penjualan', [SalesReturnController::class, 'store'])->name('returns.store');
        Route::delete('/retur-penjualan/{salesReturn}', [SalesReturnController::class, 'destroy'])->name('returns.destroy');

        // 10. Kasir
        Route::get('/kasir', [CashierController::class, 'index'])->name('cashier.index');
        Route::post('/kasir/pembayaran', [CashierController::class, 'storePayment'])->name('cashier.pay');
        Route::put('/kasir/pembayaran/{payment}', [CashierController::class, 'updatePayment'])->name('cashier.update-payment');
        Route::delete('/kasir/pembayaran/{payment}', [CashierController::class, 'destroyPayment'])->name('cashier.destroy-payment');

        // 12. Keuangan & Buku Kas Umum
        Route::get('/keuangan', [FinanceController::class, 'index'])->name('finance.index');
        Route::put('/keuangan/pajak', [FinanceController::class, 'updateTaxSetting'])->name('finance.tax.update');
        Route::post('/laporan-keuangan/biaya', [ReportController::class, 'storeCost'])->name('reports.store-cost');
        Route::put('/keuangan/biaya/{cost}', [ReportController::class, 'updateCost'])->name('finance.costs.update');
        Route::delete('/keuangan/biaya/{cost}', [ReportController::class, 'destroyCost'])->name('finance.costs.destroy');

        Route::get('/buku-kas-umum', [CashBookController::class, 'index'])->name('cashbook.index');
        Route::post('/buku-kas-umum', [CashBookController::class, 'store'])->name('cashbook.store');
        Route::put('/buku-kas-umum/{entry}', [CashBookController::class, 'update'])->name('cashbook.update');
        Route::delete('/buku-kas-umum/{entry}', [CashBookController::class, 'destroy'])->name('cashbook.destroy');

        // 13. Laporan
        Route::get('/laporan', [PeriodicReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/harian', [PeriodicReportController::class, 'harian'])->name('reports.harian');
        Route::get('/laporan/bulanan', [PeriodicReportController::class, 'bulanan'])->name('reports.bulanan');
        Route::get('/laporan/tahunan', [PeriodicReportController::class, 'tahunan'])->name('reports.tahunan');

        Route::get('/pdf/invoice/{sale}', [PdfController::class, 'invoice'])->name('pdf.invoice');
        Route::get('/pdf/retur/{salesReturn}', [PdfController::class, 'salesReturn'])->name('pdf.sales-return');
        Route::get('/pdf/laporan', [PdfController::class, 'report'])->name('pdf.report');
        Route::get('/pdf/keuangan', [PdfController::class, 'finance'])->name('pdf.finance');
        Route::get('/pdf/buku-kas-umum', [PdfController::class, 'cashBook'])->name('pdf.cashbook');

        Route::get('/dt/customers', [DataTableController::class, 'customers'])->name('dt.customers');
        Route::get('/dt/sales', [DataTableController::class, 'sales'])->name('dt.sales');
        Route::get('/dt/sales-returns', [DataTableController::class, 'salesReturns'])->name('dt.sales-returns');
        Route::get('/dt/cashier-unpaid', [DataTableController::class, 'cashierUnpaid'])->name('dt.cashier-unpaid');
        Route::get('/dt/cashier-payments', [DataTableController::class, 'cashierPayments'])->name('dt.cashier-payments');
        Route::get('/dt/finance-costs', [DataTableController::class, 'financeCosts'])->name('dt.finance-costs');
        Route::get('/dt/report-sales', [DataTableController::class, 'reportSales'])->name('dt.report-sales');
    });

    // === IDENTITAS APLIKASI: Super Admin & Admin (Langsung tersimpan, termasuk upload logo) ===
    Route::middleware('role:admin')->group(function () {
        Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
        Route::get('/pengaturan/aplikasi', [SettingsController::class, 'app'])->name('settings.app');
        Route::put('/pengaturan/aplikasi', [SettingsController::class, 'updateApp'])->name('settings.app.update');
    });

    // === PENGATURAN OPERASIONAL (Produk, Lokasi, Backup): Super Admin & Admin (Edit/Hapus wajib persetujuan Super Admin) ===
    Route::middleware(['role:admin', 'approval'])->group(function () {

        Route::get('/pengaturan/produk', [SettingsController::class, 'products'])->name('settings.products');
        Route::patch('/pengaturan/produk/{product}', [SettingsController::class, 'updateProductPrice'])->name('settings.products.update');
        Route::delete('/pengaturan/produk/{product}', [SettingsController::class, 'destroyProduct'])->name('settings.products.destroy');
        Route::post('/master-data/produk', [MasterDataController::class, 'storeProduct'])->name('master.products.store');

        Route::get('/pengaturan/lokasi', [SettingsController::class, 'locations'])->name('settings.locations');
        Route::post('/master-data/lokasi', [MasterDataController::class, 'storeLocation'])->name('master.locations.store');
        Route::put('/pengaturan/lokasi/{location}', [SettingsController::class, 'updateLocation'])->name('settings.locations.update');
        Route::delete('/pengaturan/lokasi/{location}', [SettingsController::class, 'destroyLocation'])->name('settings.locations.destroy');

        Route::get('/pengaturan/backup', [BackupRestoreController::class, 'index'])->name('settings.backup');
        Route::post('/pengaturan/backup/create', [BackupRestoreController::class, 'create'])->name('settings.backup.create');
        Route::get('/pengaturan/backup/unduh', [BackupRestoreController::class, 'downloadByQuery'])->name('settings.backup.download-safe');
        Route::get('/pengaturan/backup/download/{filename}', [BackupRestoreController::class, 'download'])->name('settings.backup.download');
        Route::post('/pengaturan/backup/restore-file/{filename}', [BackupRestoreController::class, 'restoreFromFile'])->name('settings.backup.restore-file');
        Route::post('/pengaturan/backup/restore-chunk', [BackupRestoreController::class, 'restoreChunk'])->name('settings.backup.restore-chunk');
        Route::post('/pengaturan/backup/restore-upload', [BackupRestoreController::class, 'restoreFromUpload'])->name('settings.backup.restore-upload');
        Route::delete('/pengaturan/backup/{filename}', [BackupRestoreController::class, 'destroy'])->name('settings.backup.destroy');

        Route::get('/dt/settings-products', [DataTableController::class, 'settingsProducts'])->name('dt.settings-products');
        Route::get('/dt/settings-locations', [DataTableController::class, 'settingsLocations'])->name('dt.settings-locations');
        Route::get('/dt/settings-backups', [BackupRestoreController::class, 'datatable'])->name('dt.settings-backups');
    });

    // === PERSETUJUAN & PENGGUNA/HAK AKSES: Khusus Super Admin (Owner / CEO) ===
    Route::middleware('role:super_admin')->group(function () {
        Route::post('/persetujuan/{approval}/setujui', [ChangeApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/persetujuan/{approval}/tolak', [ChangeApprovalController::class, 'reject'])->name('approvals.reject');

        Route::get('/pengaturan/pengguna', [SettingsController::class, 'users'])->name('settings.users');
        Route::post('/pengaturan/pengguna', [SettingsController::class, 'storeUser'])->name('settings.users.store');
        Route::put('/pengaturan/pengguna/{user}', [SettingsController::class, 'updateUser'])->name('settings.users.update');
        Route::patch('/pengaturan/pengguna/{user}/role', [SettingsController::class, 'updateUserRole'])->name('settings.users.role');
        Route::delete('/pengaturan/pengguna/{user}', [SettingsController::class, 'destroyUser'])->name('settings.users.destroy');
        Route::get('/dt/settings-users', [DataTableController::class, 'settingsUsers'])->name('dt.settings-users');
    });
});
