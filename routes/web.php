<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CreditNoteController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

use App\Http\Controllers\AuthController;

// Guest routes (public)
Route::middleware(['guest'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Inside your existing auth middleware group:
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {

    // 1. Dashboard (Retail/Wholesale KPIs, Alerts, Owner-only Profit)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. POS / New Billing (Both Owner & Staff)
    Route::get('/pos', [PosController::class, 'create'])->name('pos.create');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');

    // 3. Sales, Estimates & E-Way Bill
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('/estimates/{estimate}/convert', [InvoiceController::class, 'convertEstimate'])
        ->name('estimates.convert');
    Route::get('/invoices/{invoice}/eway-json', [InvoiceController::class, 'downloadEwayJson'])
        ->name('invoices.eway.json');
    Route::post('/invoices/{invoice}/eway-details', [InvoiceController::class, 'saveEwayDetails'])
        ->name('invoices.eway.save');

    // 4. Adaptive Multi-Printer & Offline Barcode Labels
    Route::get('/print/{invoice}', [PrintController::class, 'show'])->name('print.show');
    Route::post('/labels/print', [LabelController::class, 'printLabels'])->name('labels.print');

    // 5. Customers, Khata & Payments
    Route::resource('customers', CustomerController::class)->except(['destroy']);
    Route::get('/customers/{customer}/khata', [CustomerController::class, 'khata'])->name('customers.khata');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');

    // 6. Products & Categories (Staff can view; Owner manages write/cost prices)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');

    // 7. Credit Notes (Viewable by all, creation restricted to Owner)
    Route::get('/credit-notes', [CreditNoteController::class, 'index'])->name('credit-notes.index');

    // 8. Owner-Only Routes
    Route::middleware(['can:is-owner'])->group(function () {
        // Dynamic Categories CRUD
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Products CRUD
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        // Purchases & GSTR-2B ITC
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);

        // Credit Notes (Sales Returns)
        Route::post('/invoices/{invoice}/credit-notes', [CreditNoteController::class, 'store'])
            ->name('credit-notes.store');

        // GST Reports & CSV Exports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/gstr1/csv', [ReportController::class, 'exportGstr1Csv'])->name('reports.gstr1.csv');
        Route::get('/reports/gstr2b/csv', [ReportController::class, 'exportGstr2bCsv'])->name('reports.gstr2b.csv');

        // Shop, E-Way & Multi-Printer Settings
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    Route::get('/print/{invoice}', [PrintController::class, 'show'])->name('print.show');
    Route::post('/labels/print', [LabelController::class, 'printLabels'])->name('labels.print');

    Route::post('/customers/quick-store', [CustomerController::class, 'quickStore'])
    ->name('customers.quickStore');

    Route::patch('/invoices/{invoice}/eway-bill', [InvoiceController::class, 'updateEwayBill'])
    ->name('invoices.eway-update');

    Route::get('/credit-notes/create/{invoice?}', [CreditNoteController::class, 'create'])
        ->name('credit-notes.create');
    Route::post('/credit-notes', [CreditNoteController::class, 'store'])
        ->name('credit-notes.store');
    Route::get('/credit-notes/{creditNote}/print', [CreditNoteController::class, 'print'])
        ->name('credit-notes.print');
    Route::get('/customers/{customer}/khata/print', [CustomerController::class, 'printKhata'])
        ->name('customers.khata.print');

    // Dedicated Stock Ledger & Damage Adjustments
    Route::get('/stock-ledger', [StockMovementController::class, 'index'])
        ->name('stock-ledger.index');
    Route::post('/stock-ledger/adjust', [StockMovementController::class, 'storeAdjustment'])
        ->name('stock-ledger.adjust');

    // Vendor Damaged Goods / Purchase Returns (Debit Note)
    Route::middleware('can:manage-purchases')->group(function () {
        Route::get('/purchases/{purchase}/return', [PurchaseReturnController::class, 'create'])
            ->name('purchases.return.create');
        Route::post('/purchases/{purchase}/return', [PurchaseReturnController::class, 'store'])
            ->name('purchases.return.store');
    });

    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
  
    Route::post('/suppliers/quick-store', [SupplierController::class, 'quickStore'])->name('suppliers.quickStore');
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
    Route::get('/suppliers/{supplier}/statement/print', [SupplierController::class, 'printStatement'])->name('suppliers.statement.print');
    Route::post('/suppliers/{supplier}/payments', [SupplierPaymentController::class, 'store'])->name('suppliers.payments.store');
});