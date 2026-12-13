<?php

/*
|--------------------------------------------------------------------------
| Worlden Settlers ERP routes
|--------------------------------------------------------------------------
|
| Loaded from bootstrap/app.php with the "web" middleware, the /erp prefix
| and the "erp." route-name prefix. Staff sign in with the "erp" guard,
| which is completely separate from the website's admin login.
|
*/

use App\Http\Controllers\Erp\AccountController;
use App\Http\Controllers\Erp\AttendanceController;
use App\Http\Controllers\Erp\AuthController;
use App\Http\Controllers\Erp\BroadcastController;
use App\Http\Controllers\Erp\ClientController;
use App\Http\Controllers\Erp\DashboardController;
use App\Http\Controllers\Erp\DocumentController;
use App\Http\Controllers\Erp\EstateController;
use App\Http\Controllers\Erp\HrController;
use App\Http\Controllers\Erp\PaymentController;
use App\Http\Controllers\Erp\PlotController;
use App\Http\Controllers\Erp\PurchaseController;
use App\Http\Controllers\Erp\ReportController;
use App\Http\Controllers\Erp\SiteController;
use App\Http\Controllers\Erp\StaffController;
use App\Http\Controllers\Erp\StaffQueryController;
use App\Http\Controllers\Erp\StaffReportController;
use App\Http\Controllers\Erp\VerificationController;
use Illuminate\Support\Facades\Route;

// Sign in / out
Route::middleware('guest:erp')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

// Public QR verification pages (scanned from receipts and documents)
Route::middleware('throttle:60,1')->group(function () {
    Route::get('verify/receipt/{token}', [VerificationController::class, 'receipt'])->name('verify.receipt');
    Route::get('verify/document/{token}', [VerificationController::class, 'document'])->name('verify.document');
});

Route::middleware(['auth:erp', 'erp.active', 'erp.password'])->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('account/password', [AccountController::class, 'edit'])->name('account.password');
    Route::put('account/password', [AccountController::class, 'update'])->name('account.password.update');

    // Broadcast messages to all staff
    Route::post('broadcasts', [BroadcastController::class, 'store'])->middleware('erp.can:broadcasts.send')->name('broadcasts.store');
    Route::delete('broadcasts/{broadcast}', [BroadcastController::class, 'destroy'])->middleware('erp.can:broadcasts.send')->name('broadcasts.destroy');

    // Staff accounts (who can sign in to the ERP)
    Route::middleware('erp.can:staff.manage')->group(function () {
        Route::resource('staff', StaffController::class)->except(['show', 'destroy'])->parameters(['staff' => 'staff']);
    });

    // Properties: estates and plots
    Route::middleware('erp.can:estates.view')->group(function () {
        Route::get('estates', [EstateController::class, 'index'])->name('estates.index');
        Route::get('plots', [PlotController::class, 'index'])->name('plots.index');
    });
    Route::middleware('erp.can:estates.manage')->group(function () {
        Route::get('estates/create', [EstateController::class, 'create'])->name('estates.create');
        Route::post('estates', [EstateController::class, 'store'])->name('estates.store');
        Route::get('estates/{estate}/edit', [EstateController::class, 'edit'])->name('estates.edit');
        Route::put('estates/{estate}', [EstateController::class, 'update'])->name('estates.update');
        Route::delete('estates/{estate}', [EstateController::class, 'destroy'])->name('estates.destroy');

        Route::post('estates/{estate}/plots', [PlotController::class, 'store'])->name('plots.store');
        Route::post('estates/{estate}/plots/bulk', [PlotController::class, 'bulkStore'])->name('plots.bulk');
        Route::put('plots/{plot}', [PlotController::class, 'update'])->name('plots.update');
        Route::delete('plots/{plot}', [PlotController::class, 'destroy'])->name('plots.destroy');
    });
    Route::get('estates/{estate}', [EstateController::class, 'show'])->middleware('erp.can:estates.view')->name('estates.show');

    // Clients
    Route::middleware('erp.can:clients.manage')->group(function () {
        Route::get('clients/create', [ClientController::class, 'create'])->name('clients.create');
        Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
        Route::get('clients/import', [ClientController::class, 'importForm'])->name('clients.import');
        Route::post('clients/import', [ClientController::class, 'import'])->name('clients.import.store');
        Route::get('clients/import/template', [ClientController::class, 'importTemplate'])->name('clients.import.template');
        Route::get('clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
        Route::put('clients/{client}', [ClientController::class, 'update'])->name('clients.update');

        Route::get('clients/{client}/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('clients/{client}/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::post('purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
    });
    Route::middleware('erp.can:clients.view')->group(function () {
        Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('clients/{client}', [ClientController::class, 'show'])->name('clients.show');
        Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
    });

    // Plot allocation
    Route::middleware('erp.can:plots.allocate')->group(function () {
        Route::post('purchases/{purchase}/allocate', [PurchaseController::class, 'allocate'])->name('purchases.allocate');
        Route::post('purchases/{purchase}/deallocate', [PurchaseController::class, 'deallocate'])->name('purchases.deallocate');
    });

    // Payments, bank tellers and receipts
    Route::middleware('erp.can:payments.record')->group(function () {
        Route::get('purchases/{purchase}/payments/create', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('purchases/{purchase}/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::post('payments/{payment}/email', [PaymentController::class, 'email'])->name('payments.email');
    });
    Route::middleware('erp.can:payments.view')->group(function () {
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('payments/{payment}/teller', [PaymentController::class, 'teller'])->name('payments.teller');
        Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    });

    // Documents: offer letter, allocation letter, deed of assignment, land agreement
    Route::middleware('erp.can:documents.manage')->group(function () {
        Route::post('purchases/{purchase}/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
        Route::post('documents/{document}/email', [DocumentController::class, 'email'])->name('documents.email');
    });

    // Reports
    Route::get('reports/defaulters', [ReportController::class, 'defaulters'])->middleware('erp.can:reports.defaulters')->name('reports.defaulters');
    Route::get('reports/emails', [ReportController::class, 'emails'])->middleware('erp.can:payments.view|documents.manage')->name('reports.emails');
    Route::get('reports/sales', [ReportController::class, 'sales'])->middleware('erp.can:reports.sales')->name('reports.sales');

    // ---- Phase 2 ----------------------------------------------------------

    // HR: staff records, managers and drivers
    Route::middleware('erp.can:hr.view')->group(function () {
        Route::get('hr/staff', [HrController::class, 'index'])->defaults('group', 'staff')->name('hr.staff');
        Route::get('hr/managers', [HrController::class, 'index'])->defaults('group', 'managers')->name('hr.managers');
        Route::get('hr/drivers', [HrController::class, 'index'])->defaults('group', 'drivers')->name('hr.drivers');
        Route::get('hr/staff/{staff}', [HrController::class, 'show'])->name('hr.show');
    });

    // Attendance
    Route::post('attendance/clock', [AttendanceController::class, 'clock'])->name('attendance.clock');
    Route::get('attendance', [AttendanceController::class, 'index'])->middleware('erp.can:attendance.view')->name('attendance.index');
    Route::middleware('erp.can:attendance.kiosk')->group(function () {
        Route::get('attendance/kiosk', [AttendanceController::class, 'kiosk'])->name('attendance.kiosk');
        Route::post('attendance/kiosk', [AttendanceController::class, 'kioskStore'])->middleware('throttle:30,1')->name('attendance.kiosk.store');
    });

    // Site stock inventory. Supervisors see only the sites they supervise (checked in the controller).
    Route::get('sites', [SiteController::class, 'index'])->name('sites.index')->middleware('erp.can:stock.record|stock.manage');
    Route::middleware('erp.can:stock.manage')->group(function () {
        Route::get('sites/create', [SiteController::class, 'create'])->name('sites.create');
        Route::post('sites', [SiteController::class, 'store'])->name('sites.store');
        Route::get('sites/{site}/edit', [SiteController::class, 'edit'])->name('sites.edit');
        Route::put('sites/{site}', [SiteController::class, 'update'])->name('sites.update');
        Route::put('materials/{material}', [SiteController::class, 'updateMaterial'])->name('materials.update');
    });
    Route::middleware('erp.can:stock.record|stock.manage')->group(function () {
        Route::get('sites/{site}', [SiteController::class, 'show'])->name('sites.show');
        Route::post('sites/{site}/movements', [SiteController::class, 'storeMovement'])->name('sites.movements.store');
        Route::get('materials', [SiteController::class, 'materials'])->name('materials.index');
        Route::post('materials', [SiteController::class, 'storeMaterial'])->name('materials.store');
    });

    // Weekly staff reports
    Route::get('my-reports', [StaffReportController::class, 'mine'])->name('staff-reports.mine');
    Route::post('my-reports', [StaffReportController::class, 'store'])->name('staff-reports.store');
    Route::get('staff-reports', [StaffReportController::class, 'index'])->middleware('erp.can:staff_reports.review')->name('staff-reports.index');
    Route::get('staff-reports/{report}', [StaffReportController::class, 'show'])->name('staff-reports.show');
    Route::post('staff-reports/{report}/review', [StaffReportController::class, 'review'])->middleware('erp.can:staff_reports.review')->name('staff-reports.review');

    // Staff queries (everyone sees their own; HR and admin issue and see all)
    Route::get('queries', [StaffQueryController::class, 'index'])->name('queries.index');
    Route::middleware('erp.can:queries.issue')->group(function () {
        Route::get('queries/create', [StaffQueryController::class, 'create'])->name('queries.create');
        Route::post('queries', [StaffQueryController::class, 'store'])->name('queries.store');
        Route::post('queries/{query}/close', [StaffQueryController::class, 'close'])->name('queries.close');
    });
    Route::get('queries/{query}', [StaffQueryController::class, 'show'])->name('queries.show');
    Route::post('queries/{query}/respond', [StaffQueryController::class, 'respond'])->name('queries.respond');
});
