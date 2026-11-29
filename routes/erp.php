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
use App\Http\Controllers\Erp\AuthController;
use App\Http\Controllers\Erp\BroadcastController;
use App\Http\Controllers\Erp\ClientController;
use App\Http\Controllers\Erp\DashboardController;
use App\Http\Controllers\Erp\DocumentController;
use App\Http\Controllers\Erp\EstateController;
use App\Http\Controllers\Erp\PaymentController;
use App\Http\Controllers\Erp\PlotController;
use App\Http\Controllers\Erp\PurchaseController;
use App\Http\Controllers\Erp\ReportController;
use App\Http\Controllers\Erp\StaffController;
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

Route::middleware(['auth:erp', 'erp.active'])->group(function () {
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
    Route::get('reports/sales', [ReportController::class, 'sales'])->middleware('erp.can:reports.sales')->name('reports.sales');
});
