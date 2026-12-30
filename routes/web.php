<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CashTransactionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryOrderController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\HrisController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReimbursementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\EmployeeMobileController;
use App\Http\Middleware\EnsureEmployeeMobileAccess;
use Illuminate\Support\Facades\Route;

Route::domain(config('mobile.domain'))->name('mobile.')->group(function () {
    Route::get('/login', [EmployeeMobileController::class, 'login'])->name('login');
    Route::post('/login', [EmployeeMobileController::class, 'authenticate'])->middleware('throttle:5,1')->name('authenticate');

    Route::middleware(EnsureEmployeeMobileAccess::class)->group(function () {
        Route::get('/', [EmployeeMobileController::class, 'dashboard'])->name('dashboard');
        Route::post('/logout', [EmployeeMobileController::class, 'logout'])->name('logout');
        Route::get('/presensi', [EmployeeMobileController::class, 'attendance'])->name('attendance');
        Route::post('/presensi/masuk', [EmployeeMobileController::class, 'checkIn'])->name('attendance.check-in');
        Route::post('/presensi/pulang', [EmployeeMobileController::class, 'checkOut'])->name('attendance.check-out');
        Route::get('/izin', [EmployeeMobileController::class, 'leaveRequests'])->name('leave-requests');
        Route::post('/izin', [EmployeeMobileController::class, 'storeLeaveRequest'])->name('leave-requests.store');
        Route::get('/reimbursement', [EmployeeMobileController::class, 'reimbursements'])->name('reimbursements');
        Route::get('/reimbursement/{claim}/receipt', [EmployeeMobileController::class, 'reimbursementReceipt'])->name('reimbursements.receipt');
        Route::post('/reimbursement', [EmployeeMobileController::class, 'storeReimbursement'])->name('reimbursements.store');
    });
});

Route::get('/', fn () => redirect()->route('login'));
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('master')->name('master.')->group(function () {
        Route::get('/barang/export', [MasterController::class, 'exportBarang'])->name('barang.export');
        foreach (['users', 'coa', 'kategori', 'lokasi', 'barang', 'supplier', 'customer', 'doctor', 'pegawai', 'rekening', 'erp'] as $type) {
            Route::get("/{$type}", [MasterController::class, 'index'])->defaults('type', $type)->name($type);
            Route::post("/{$type}", [MasterController::class, 'store'])->defaults('type', $type)->name("{$type}.store");
            Route::delete("/{$type}/{id}", [MasterController::class, 'destroy'])->defaults('type', $type)->name("{$type}.destroy");
        }
        Route::post('/users/roles', [MasterController::class, 'assignUserRoles'])->name('users.roles');
        Route::post('/users/password', [MasterController::class, 'resetUserPassword'])->name('users.password');
    });

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/roles', [SettingsController::class, 'roles'])->name('roles');
        Route::post('/roles', [SettingsController::class, 'storeRole'])->name('roles.store');
        Route::delete('/roles/{role}', [SettingsController::class, 'deleteRole'])->name('roles.delete');
        Route::get('/menus', [SettingsController::class, 'menus'])->name('menus');
        Route::get('/menus/data/{role}', [SettingsController::class, 'menuData'])->name('menus.data');
        Route::put('/menus/access', [SettingsController::class, 'updateMenuAccess'])->name('menus.access');
        Route::post('/menus', [SettingsController::class, 'storeMenu'])->name('menus.store');
        Route::delete('/menus/{menu}', [SettingsController::class, 'deleteMenu'])->name('menus.delete');
        Route::get('/company', [SettingsController::class, 'company'])->name('company');
        Route::post('/company', [SettingsController::class, 'updateCompany'])->name('company.update');
    });
    Route::prefix('setting')->name('setting.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');
        Route::post('/', [SettingController::class, 'update'])->name('update');
    });

    Route::prefix('pembelian')->name('purchases.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::get('/create', [PurchaseController::class, 'create'])->name('create');
        Route::post('/', [PurchaseController::class, 'store'])->name('store');
        Route::get('/{purchase}/print', [PurchaseController::class, 'print'])->name('print');
        Route::get('/{purchase}/logs', [PurchaseController::class, 'logs'])->name('logs');
    });
    Route::prefix('penjualan')->name('sales.')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->name('index');
        Route::get('/create', [SaleController::class, 'create'])->name('create');
        Route::post('/', [SaleController::class, 'store'])->name('store');
        Route::get('/{sale}/print', [SaleController::class, 'print'])->name('print');
        Route::get('/{sale}/logs', [SaleController::class, 'logs'])->name('logs');
    });
    Route::prefix('invoice')->name('invoices.')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('index');
        Route::get('/create', [InvoiceController::class, 'create'])->name('create');
        Route::post('/', [InvoiceController::class, 'store'])->name('store');
        Route::get('/{invoice}/edit', [InvoiceController::class, 'edit'])->name('edit');
        Route::put('/{invoice}', [InvoiceController::class, 'update'])->name('update');
        Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show');
        Route::get('/{invoice}/print', [InvoiceController::class, 'print'])->name('print');
        Route::post('/{invoice}/payment', [InvoiceController::class, 'payment'])->name('payment');
    });
    Route::prefix('surat-jalan')->name('delivery.')->group(function () {
        Route::get('/', [DeliveryOrderController::class, 'index'])->name('index');
        Route::get('/dari-stok', [DeliveryOrderController::class, 'createFromStock'])->name('stock.create');
        Route::post('/dari-stok', [DeliveryOrderController::class, 'storeFromStock'])->name('stock.store');
        Route::get('/from-invoice/{invoice}', [DeliveryOrderController::class, 'create'])->name('create');
        Route::post('/from-invoice/{invoice}', [DeliveryOrderController::class, 'store'])->name('store');
        Route::get('/{deliveryOrder}/edit', [DeliveryOrderController::class, 'editConsignment'])->name('edit');
        Route::put('/{deliveryOrder}/consignment', [DeliveryOrderController::class, 'updateConsignment'])->name('update');
        Route::patch('/{deliveryOrder}/cancel', [DeliveryOrderController::class, 'cancelConsignment'])->name('cancel');
        Route::get('/{deliveryOrder}/print', [DeliveryOrderController::class, 'print'])->name('print');
        Route::get('/{deliveryOrder}', [DeliveryOrderController::class, 'show'])->name('show');
    });
    Route::prefix('stok-opname')->name('stock-opname.')->group(function () {
        Route::get('/', [StockOpnameController::class, 'index'])->name('index');
        Route::post('/', [StockOpnameController::class, 'store'])->name('store');
        Route::get('/{stockOpname}/items/search', [StockOpnameController::class, 'searchItems'])->name('items.search');
        Route::post('/{stockOpname}/items', [StockOpnameController::class, 'addItem'])->name('items.store');
        Route::get('/{stockOpname}/export', [StockOpnameController::class, 'export'])->name('export');
        Route::get('/{stockOpname}', [StockOpnameController::class, 'show'])->name('show');
        Route::post('/{stockOpname}/actual', [StockOpnameController::class, 'updateActual'])->name('actual');
        Route::put('/{stockOpname}/close', [StockOpnameController::class, 'close'])->name('close');
    });
    Route::prefix('reimbursement')->name('reimbursements.')->group(function () {
        Route::get('/', [ReimbursementController::class, 'index'])->name('index');
        Route::post('/', [ReimbursementController::class, 'store'])->name('store');
        Route::get('/{claim}/receipt', [ReimbursementController::class, 'receipt'])->name('receipt');
        Route::patch('/{claim}/cancel', [ReimbursementController::class, 'cancel'])->name('cancel');
    });
    Route::prefix('hris')->name('hris.')->group(function () {
        Route::get('/jam-kerja', [HrisController::class, 'workHours'])->name('work-hours');
        Route::put('/jam-kerja', [HrisController::class, 'saveWorkHours'])->name('work-hours.save');
        Route::get('/absensi', [HrisController::class, 'attendance'])->name('attendance');
        Route::post('/absensi', [HrisController::class, 'saveAttendance'])->name('attendance.save');
        Route::delete('/absensi/{attendance}', [HrisController::class, 'deleteAttendance'])->name('attendance.delete');
        Route::get('/pengajuan-izin', [HrisController::class, 'leaveRequests'])->name('leave-requests');
        Route::post('/pengajuan-izin', [HrisController::class, 'storeLeaveRequest'])->name('leave-requests.store');
        Route::patch('/pengajuan-izin/{leaveRequest}/status', [HrisController::class, 'updateLeaveStatus'])->name('leave-requests.status');
        Route::delete('/pengajuan-izin/{leaveRequest}', [HrisController::class, 'deleteLeaveRequest'])->name('leave-requests.delete');
        Route::get('/master-gaji', [HrisController::class, 'salaryMaster'])->name('salary-master');
        Route::post('/master-gaji', [HrisController::class, 'saveSalaryMaster'])->name('salary-master.save');
        Route::delete('/master-gaji/{salaryMaster}', [HrisController::class, 'deleteSalaryMaster'])->name('salary-master.delete');
        Route::get('/bonus', [HrisController::class, 'bonuses'])->name('bonuses');
        Route::post('/bonus', [HrisController::class, 'saveBonus'])->name('bonuses.save');
        Route::delete('/bonus/{bonus}', [HrisController::class, 'deleteBonus'])->name('bonuses.delete');
        Route::get('/payroll', [HrisController::class, 'payroll'])->name('payroll');
        Route::post('/payroll/generate', [HrisController::class, 'generatePayroll'])->name('payroll.generate');
        Route::put('/payroll/{payroll}', [HrisController::class, 'updatePayroll'])->name('payroll.update');
        Route::get('/payroll/{payroll}/slip', [HrisController::class, 'payrollSlip'])->name('payroll.slip');
    });
    Route::get('/penerimaan', [CashTransactionController::class, 'index'])->defaults('direction', 'in')->name('cash.in');
    Route::get('/penerimaan/{transaction}/print', [CashTransactionController::class, 'print'])->defaults('direction', 'in')->name('cash.in.print');
    Route::post('/penerimaan', [CashTransactionController::class, 'store'])->defaults('direction', 'in')->name('cash.in.store');
    Route::get('/pengeluaran', [CashTransactionController::class, 'index'])->defaults('direction', 'out')->name('cash.out');
    Route::get('/pengeluaran/nomor', [CashTransactionController::class, 'number'])->name('cash.out.number');
    Route::get('/pengeluaran/{transaction}/edit', [CashTransactionController::class, 'edit'])->name('cash.out.edit');
    Route::get('/pengeluaran/{transaction}/print', [CashTransactionController::class, 'print'])->defaults('direction', 'out')->name('cash.out.print');
    Route::get('/pengeluaran/{transaction}/bukti', [CashTransactionController::class, 'attachment'])->name('cash.out.attachment');
    Route::post('/pengeluaran', [CashTransactionController::class, 'store'])->defaults('direction', 'out')->name('cash.out.store');
    Route::put('/pengeluaran/{transaction}', [CashTransactionController::class, 'update'])->name('cash.out.update');
    Route::delete('/pengeluaran/{transaction}', [CashTransactionController::class, 'destroy'])->name('cash.out.destroy');

    Route::prefix('laporan')->name('reports.')->group(function () {
        Route::get('/stok', [ReportController::class, 'stock'])->name('stock');
        Route::get('/kartu-stok', [ReportController::class, 'movements'])->name('movements');
        Route::get('/arus-kas', [ReportController::class, 'cashflow'])->name('cashflow');
        Route::get('/log-perubahan', [ReportController::class, 'logs'])->name('logs');
        Route::get('/laba-rugi', [ReportController::class, 'profitLoss'])->name('profit-loss');
        Route::get('/neraca', [ReportController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('/piutang', [ReportController::class, 'receivables'])->name('receivables');
        Route::get('/hutang', [ReportController::class, 'payables'])->name('payables');
        Route::get('/{report}/export/{format}', [ReportExportController::class, 'export'])->name('export');
    });
});
