<?php

use App\Http\Controllers\OwnerPortalController;
use Illuminate\Support\Facades\Route;

// Owner portal: anyone with an owner profile (owners.user_id), whatever their role.
Route::prefix('my')->name('owner-portal.')->group(function () {
    Route::get('/dashboard', [OwnerPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/properties', [OwnerPortalController::class, 'properties'])->name('properties');
    Route::get('/invoices', [OwnerPortalController::class, 'invoices'])->name('invoices');
});
