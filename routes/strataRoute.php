<?php

use App\Http\Controllers\Strata\{StrataAccountController, StrataBillingController, StrataController};
use Illuminate\Support\Facades\Route;

// Strata (JMB/MC) billing. Every action checks its own strata.* permission and the scheme's account.
Route::prefix('strata')->name('strata.')->group(function () {
    Route::get('/', [StrataController::class, 'index'])->name('index');
    Route::post('/', [StrataController::class, 'store'])->name('store');
    Route::get('/{scheme}', [StrataController::class, 'show'])->name('show');
    Route::post('/{scheme}/units/sync', [StrataController::class, 'syncUnits'])->name('units.sync');
    Route::patch('/{scheme}/units', [StrataController::class, 'updateUnits'])->name('units.update');
    Route::post('/{scheme}/rates', [StrataController::class, 'storeRate'])->name('rates.store');
    Route::post('/{scheme}/billing', [StrataBillingController::class, 'generate'])->name('billing.generate');
    Route::post('/{scheme}/import', [StrataBillingController::class, 'import'])->name('import');
    Route::get('/{scheme}/import/template', [StrataBillingController::class, 'importTemplate'])->name('import.template');

    Route::get('/invoices/{invoice}', [StrataBillingController::class, 'showInvoice'])->name('invoices.show');
    Route::post('/invoices/{invoice}/void', [StrataBillingController::class, 'voidInvoice'])->name('invoices.void');

    Route::get('/accounts/{account}', [StrataAccountController::class, 'show'])->name('accounts.show');
    Route::post('/accounts/{account}/receipts', [StrataAccountController::class, 'storeReceipt'])->name('receipts.store');
    Route::get('/receipts/{receipt}', [StrataAccountController::class, 'showReceipt'])->name('receipts.show');
    Route::post('/receipts/{receipt}/cancel', [StrataAccountController::class, 'cancelReceipt'])->name('receipts.cancel');
});
