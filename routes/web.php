<?php

use App\Http\Controllers\AccountBackupController;
use App\Http\Controllers\AdminProfileController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\CustomerChecklistController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VendorTransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('signed:relative')->group(function () {
    Route::get('/invoice-share/{invoice}', [InvoiceController::class, 'publicView'])->name('invoices.public-view');
    Route::get('/invoice-share/{invoice}/download', [InvoiceController::class, 'publicPdf'])->name('invoices.public-pdf');
    Route::get('/customer-ledger-share/{customer}', [LedgerController::class, 'publicCustomerView'])->name('customer-ledger.public-view');
    Route::get('/customer-ledger-share/{customer}/download', [LedgerController::class, 'publicCustomerPdf'])->name('customer-ledger.public-pdf');
    Route::get('/vendor-ledger-share/{vendor}', [LedgerController::class, 'publicVendorView'])->name('vendor-ledger.public-view');
    Route::get('/vendor-ledger-share/{vendor}/download', [LedgerController::class, 'publicVendorPdf'])->name('vendor-ledger.public-pdf');
});

Route::middleware('auth')->group(function () {
    // Accessible to both Admin and Employee (Dashboard + Sales & CRM + Customer Ledger)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [DashboardController::class, 'search'])->name('global.search');

    Route::get('/leads/export', [LeadController::class, 'export'])->name('leads.export');
    Route::get('/leads/print', [LeadController::class, 'print'])->name('leads.print');
    Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
    Route::patch('/leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.status');
    Route::resource('leads', LeadController::class)->only(['index', 'store', 'update']);

    Route::resource('customers', CustomerController::class)->only(['index', 'store', 'update']);
    Route::resource('packages', PackageController::class)->only(['index', 'store', 'update']);
    Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status');
    Route::resource('bookings', BookingController::class)->only(['index', 'store', 'update']);
    Route::get('/check-transaction-reference', [PaymentController::class, 'checkTransactionReference'])->name('transaction-reference.check');
    Route::resource('payments', PaymentController::class)->only(['index', 'store', 'update']);

    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::resource('invoices', InvoiceController::class)->only(['index', 'store', 'update']);

    Route::get('/customer-checklist', [CustomerChecklistController::class, 'index'])->name('customer-checklist.index');
    Route::get('/communications', [CommunicationController::class, 'index'])->name('communications.index');

    Route::get('/customer-ledger', [LedgerController::class, 'customerLedger'])->name('customer-ledger.index');
    Route::get('/customer-ledger/pdf', [LedgerController::class, 'pdfCustomerLedger'])->name('customer-ledger.pdf');
    Route::get('/customer-ledger/print', [LedgerController::class, 'printCustomerLedger'])->name('customer-ledger.print');

    // Admin-only routes (Delete records, Vendors & Expenses, Reports, System & Employees)
    Route::middleware('admin')->group(function () {
        Route::resource('leads', LeadController::class)->only(['destroy']);
        Route::resource('customers', CustomerController::class)->only(['destroy']);
        Route::resource('packages', PackageController::class)->only(['destroy']);
        Route::resource('bookings', BookingController::class)->only(['destroy']);
        Route::resource('payments', PaymentController::class)->only(['destroy']);
        Route::resource('invoices', InvoiceController::class)->only(['destroy']);

        Route::resource('vendors', VendorController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/vendor-payments', [VendorTransactionController::class, 'paymentsIndex'])->name('vendor-payments.index');
        Route::resource('vendor-transactions', VendorTransactionController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('/vendor-ledger', [LedgerController::class, 'vendorLedger'])->name('vendor-ledger.index');
        Route::get('/vendor-ledger/pdf', [LedgerController::class, 'pdfVendorLedger'])->name('vendor-ledger.pdf');
        Route::get('/vendor-ledger/print', [LedgerController::class, 'printVendorLedger'])->name('vendor-ledger.print');

        Route::get('/accounts-ledger', [LedgerController::class, 'accountsLedger'])->name('accounts-ledger.index');
        Route::get('/accounts-ledger/print', [LedgerController::class, 'printAccountsLedger'])->name('accounts-ledger.print');

        Route::get('/outstanding', [LedgerController::class, 'outstanding'])->name('outstanding.index');
        Route::get('/outstanding/pdf', [LedgerController::class, 'pdfOutstanding'])->name('outstanding.pdf');
        Route::get('/outstanding/print', [LedgerController::class, 'printOutstanding'])->name('outstanding.print');

        Route::get('/income-expense', [LedgerController::class, 'incomeExpense'])->name('income-expense.index');
        Route::get('/income-expense/pdf', [LedgerController::class, 'pdfIncomeExpense'])->name('income-expense.pdf');
        Route::get('/income-expense/print', [LedgerController::class, 'printIncomeExpense'])->name('income-expense.print');

        Route::get('/profit-loss', [LedgerController::class, 'profitLoss'])->name('profit-loss.index');
        Route::get('/profit-loss/pdf', [LedgerController::class, 'pdfProfitLoss'])->name('profit-loss.pdf');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/gst-rules', [SettingsController::class, 'storeGstRule'])->name('settings.gst-rules.store');
        Route::post('/settings/gst-rules/apply-existing', [SettingsController::class, 'applyDefaultToExistingInvoices'])->name('settings.gst-rules.apply-existing');
        Route::patch('/settings/gst-rules/{rule}/default', [SettingsController::class, 'setDefaultGstRule'])->name('settings.gst-rules.default');
        Route::delete('/settings/gst-rules/{rule}', [SettingsController::class, 'destroyGstRule'])->name('settings.gst-rules.destroy');

        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

        Route::get('/backup', [AccountBackupController::class, 'index'])->name('backup.index');
        Route::get('/backup/excel', [AccountBackupController::class, 'downloadExcel'])->name('backup.excel');

        Route::get('/admin-profile', [AdminProfileController::class, 'show'])->name('admin-profile.show');
        Route::put('/admin-profile', [AdminProfileController::class, 'updateProfile'])->name('admin-profile.update');
        Route::put('/admin-profile/password', [AdminProfileController::class, 'updatePassword'])->name('admin-profile.password');
    });
});
