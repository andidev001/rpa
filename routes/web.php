<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupRestoreController;
use App\Http\Controllers\CashierController;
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
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SlaughterProcessController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WeighingInspectionController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Protected RPA Application Routes (Full CRUD untuk seluruh 14 Modul)
Route::middleware('auth')->group(function () {
    // 1. Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Data Supplier (CRUD)
    Route::get('/supplier', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/supplier', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::patch('/supplier/{supplier}/toggle', [SupplierController::class, 'toggleActive'])->name('suppliers.toggle');
    Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

    // 3. Data Pelanggan (CRUD)
    Route::get('/pelanggan', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/pelanggan', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/pelanggan/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/pelanggan/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

    // 4. Pembelian Ayam (CRUD)
    Route::get('/pembelian', [LiveBirdPurchaseController::class, 'index'])->name('purchases.index');
    Route::post('/pembelian', [LiveBirdPurchaseController::class, 'store'])->name('purchases.store');
    Route::put('/pembelian/{purchase}', [LiveBirdPurchaseController::class, 'update'])->name('purchases.update');
    Route::delete('/pembelian/{purchase}', [LiveBirdPurchaseController::class, 'destroy'])->name('purchases.destroy');

    // 5. Penerimaan Ayam (CRUD)
    Route::get('/penimbangan-pemeriksaan', [WeighingInspectionController::class, 'index'])->name('inspections.index');
    Route::post('/penimbangan-pemeriksaan', [WeighingInspectionController::class, 'store'])->name('inspections.store');
    Route::put('/penimbangan-pemeriksaan/{inspection}', [WeighingInspectionController::class, 'update'])->name('inspections.update');
    Route::delete('/penimbangan-pemeriksaan/{inspection}', [WeighingInspectionController::class, 'destroy'])->name('inspections.destroy');

    // 6. Produksi: Pemotongan & Pembersihan/Pengolahan (CRUD)
    Route::get('/pemotongan', [SlaughterProcessController::class, 'index'])->name('slaughters.index');
    Route::post('/pemotongan', [SlaughterProcessController::class, 'store'])->name('slaughters.store');
    Route::put('/pemotongan/{slaughter}', [SlaughterProcessController::class, 'update'])->name('slaughters.update');
    Route::delete('/pemotongan/{slaughter}', [SlaughterProcessController::class, 'destroy'])->name('slaughters.destroy');

    Route::get('/pembersihan-pengolahan', [CleaningProcessingController::class, 'index'])->name('cleanings.index');
    Route::post('/pembersihan-pengolahan', [CleaningProcessingController::class, 'store'])->name('cleanings.store');
    Route::put('/pembersihan-pengolahan/{cleaning}', [CleaningProcessingController::class, 'update'])->name('cleanings.update');
    Route::delete('/pembersihan-pengolahan/{cleaning}', [CleaningProcessingController::class, 'destroy'])->name('cleanings.destroy');

    // 7. Hasil Produksi (CRUD)
    Route::get('/penimbangan-produksi', [ProductionWeighingController::class, 'index'])->name('production-weighings.index');
    Route::post('/penimbangan-produksi', [ProductionWeighingController::class, 'store'])->name('production-weighings.store');
    Route::put('/penimbangan-produksi/{weighing}', [ProductionWeighingController::class, 'update'])->name('production-weighings.update');
    Route::delete('/penimbangan-produksi/{weighing}', [ProductionWeighingController::class, 'destroy'])->name('production-weighings.destroy');

    // 8. Gudang / Stok (CRUD)
    Route::get('/stok-penyimpanan', [StockController::class, 'index'])->name('stocks.index');
    Route::post('/stok-penyimpanan/penyesuaian', [StockController::class, 'adjust'])->name('stocks.adjust');
    Route::put('/stok-penyimpanan/{stock}', [StockController::class, 'update'])->name('stocks.update');
    Route::delete('/stok-penyimpanan/{stock}', [StockController::class, 'destroy'])->name('stocks.destroy');

    // 9. Penjualan (CRUD)
    Route::get('/penjualan-pengiriman', [SalesOrderController::class, 'index'])->name('sales.index');
    Route::post('/penjualan-pengiriman', [SalesOrderController::class, 'store'])->name('sales.store');
    Route::put('/penjualan-pengiriman/{sale}', [SalesOrderController::class, 'update'])->name('sales.update');
    Route::patch('/penjualan-pengiriman/{sale}/status', [SalesOrderController::class, 'updateStatus'])->name('sales.update-status');
    Route::delete('/penjualan-pengiriman/{sale}', [SalesOrderController::class, 'destroy'])->name('sales.destroy');
    Route::get('/penjualan-pengiriman/{sale}/surat-jalan', [SalesOrderController::class, 'deliveryNote'])->name('sales.delivery-note');

    // 10. Kasir (CRUD Pembayaran)
    Route::get('/kasir', [CashierController::class, 'index'])->name('cashier.index');
    Route::post('/kasir/pembayaran', [CashierController::class, 'storePayment'])->name('cashier.pay');
    Route::put('/kasir/pembayaran/{payment}', [CashierController::class, 'updatePayment'])->name('cashier.update-payment');
    Route::delete('/kasir/pembayaran/{payment}', [CashierController::class, 'destroyPayment'])->name('cashier.destroy-payment');

    // 11. Pengiriman (CRUD Surat Jalan)
    Route::get('/pengiriman', [DeliveryController::class, 'index'])->name('deliveries.index');
    Route::put('/pengiriman/{delivery}', [DeliveryController::class, 'update'])->name('deliveries.update');
    Route::patch('/pengiriman/{delivery}/status', [DeliveryController::class, 'updateStatus'])->name('deliveries.update-status');
    Route::delete('/pengiriman/{delivery}', [DeliveryController::class, 'destroy'])->name('deliveries.destroy');

    // 12. Keuangan (CRUD Biaya Operasional)
    Route::get('/keuangan', [FinanceController::class, 'index'])->name('finance.index');
    Route::post('/laporan-keuangan/biaya', [ReportController::class, 'storeCost'])->name('reports.store-cost');
    Route::put('/keuangan/biaya/{cost}', [ReportController::class, 'updateCost'])->name('finance.costs.update');
    Route::delete('/keuangan/biaya/{cost}', [ReportController::class, 'destroyCost'])->name('finance.costs.destroy');

    // 13. Laporan (Sub-Menu: Harian, Bulanan & Tahunan)
    Route::get('/laporan', [PeriodicReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/harian', [PeriodicReportController::class, 'harian'])->name('reports.harian');
    Route::get('/laporan/bulanan', [PeriodicReportController::class, 'bulanan'])->name('reports.bulanan');
    Route::get('/laporan/tahunan', [PeriodicReportController::class, 'tahunan'])->name('reports.tahunan');

    // 14. Pengaturan (Sub-Menu: Aplikasi, Pengguna, Produk, Lokasi)
    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::get('/pengaturan/aplikasi', [SettingsController::class, 'app'])->name('settings.app');
    Route::put('/pengaturan/aplikasi', [SettingsController::class, 'updateApp'])->name('settings.app.update');

    Route::get('/pengaturan/pengguna', [SettingsController::class, 'users'])->name('settings.users');
    Route::post('/pengaturan/pengguna', [SettingsController::class, 'storeUser'])->name('settings.users.store');
    Route::put('/pengaturan/pengguna/{user}', [SettingsController::class, 'updateUser'])->name('settings.users.update');
    Route::patch('/pengaturan/pengguna/{user}/role', [SettingsController::class, 'updateUserRole'])->name('settings.users.role');
    Route::delete('/pengaturan/pengguna/{user}', [SettingsController::class, 'destroyUser'])->name('settings.users.destroy');

    Route::get('/pengaturan/produk', [SettingsController::class, 'products'])->name('settings.products');
    Route::patch('/pengaturan/produk/{product}', [SettingsController::class, 'updateProductPrice'])->name('settings.products.update');
    Route::delete('/pengaturan/produk/{product}', [SettingsController::class, 'destroyProduct'])->name('settings.products.destroy');
    Route::post('/master-data/produk', [MasterDataController::class, 'storeProduct'])->name('master.products.store');

    Route::get('/pengaturan/lokasi', [SettingsController::class, 'locations'])->name('settings.locations');
    Route::post('/master-data/lokasi', [MasterDataController::class, 'storeLocation'])->name('master.locations.store');
    Route::put('/pengaturan/lokasi/{location}', [SettingsController::class, 'updateLocation'])->name('settings.locations.update');
    Route::delete('/pengaturan/lokasi/{location}', [SettingsController::class, 'destroyLocation'])->name('settings.locations.destroy');

    // Backup & Restore Database
    Route::get('/pengaturan/backup', [BackupRestoreController::class, 'index'])->name('settings.backup');
    Route::post('/pengaturan/backup/create', [BackupRestoreController::class, 'create'])->name('settings.backup.create');
    Route::get('/pengaturan/backup/download/{filename}', [BackupRestoreController::class, 'download'])->name('settings.backup.download');
    Route::post('/pengaturan/backup/restore-file/{filename}', [BackupRestoreController::class, 'restoreFromFile'])->name('settings.backup.restore-file');
    Route::post('/pengaturan/backup/restore-chunk', [BackupRestoreController::class, 'restoreChunk'])->name('settings.backup.restore-chunk');
    Route::post('/pengaturan/backup/restore-upload', [BackupRestoreController::class, 'restoreFromUpload'])->name('settings.backup.restore-upload');
    Route::delete('/pengaturan/backup/{filename}', [BackupRestoreController::class, 'destroy'])->name('settings.backup.destroy');

    // Yajra Server-Side DataTables JSON Endpoints
    Route::prefix('dt')->name('dt.')->group(function () {
        Route::get('/suppliers', [DataTableController::class, 'suppliers'])->name('suppliers');
        Route::get('/customers', [DataTableController::class, 'customers'])->name('customers');
        Route::get('/purchases', [DataTableController::class, 'purchases'])->name('purchases');
        Route::get('/inspections', [DataTableController::class, 'inspections'])->name('inspections');
        Route::get('/slaughters', [DataTableController::class, 'slaughters'])->name('slaughters');
        Route::get('/cleanings', [DataTableController::class, 'cleanings'])->name('cleanings');
        Route::get('/production-weighings', [DataTableController::class, 'productionWeighings'])->name('production-weighings');
        Route::get('/stocks', [DataTableController::class, 'stocks'])->name('stocks');
        Route::get('/stock-movements', [DataTableController::class, 'stockMovements'])->name('stock-movements');
        Route::get('/sales', [DataTableController::class, 'sales'])->name('sales');
        Route::get('/cashier-unpaid', [DataTableController::class, 'cashierUnpaid'])->name('cashier-unpaid');
        Route::get('/cashier-payments', [DataTableController::class, 'cashierPayments'])->name('cashier-payments');
        Route::get('/deliveries', [DataTableController::class, 'deliveries'])->name('deliveries');
        Route::get('/finance-costs', [DataTableController::class, 'financeCosts'])->name('finance-costs');
        Route::get('/report-sales', [DataTableController::class, 'reportSales'])->name('report-sales');
        Route::get('/settings-users', [DataTableController::class, 'settingsUsers'])->name('settings-users');
        Route::get('/settings-products', [DataTableController::class, 'settingsProducts'])->name('settings-products');
        Route::get('/settings-locations', [DataTableController::class, 'settingsLocations'])->name('settings-locations');
        Route::get('/settings-backups', [BackupRestoreController::class, 'datatable'])->name('settings-backups');
    });

    // PDF Modal Stream & Download Endpoints
    Route::prefix('pdf')->name('pdf.')->group(function () {
        Route::get('/surat-jalan/{sale}', [PdfController::class, 'deliveryNote'])->name('delivery-note');
        Route::get('/laporan', [PdfController::class, 'report'])->name('report');
        Route::get('/keuangan', [PdfController::class, 'finance'])->name('finance');
        Route::get('/panduan', [PdfController::class, 'userGuide'])->name('user-guide');
    });
});
