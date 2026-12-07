<?php
use App\Http\Controllers\OwnersController;
use App\Models\Owners;
use Illuminate\Support\Facades\Route;

Route::get('owners/bulk-edit', [\App\Http\Controllers\OwnerBulkController::class, 'index'])->name('owners.bulk-edit');
Route::post('owners/bulk-edit', [\App\Http\Controllers\OwnerBulkController::class, 'store'])->name('owners.bulk-save');
Route::get('owners/bulk-operations/{requestKey}', [\App\Http\Controllers\OwnerBulkController::class, 'progress'])->whereUuid('requestKey')->name('owners.bulk-progress');
Route::get('owners/bulk-operations/{requestKey}/complete', [\App\Http\Controllers\OwnerBulkController::class, 'complete'])->whereUuid('requestKey')->name('owners.bulk-complete');
Route::get('owners/{owner}/bulk-file/{field}', [\App\Http\Controllers\OwnerBulkController::class, 'file'])->whereIn('field', ['companyLogo', 'ssmCertificate'])->name('owners.bulk-file');

Route::get('owners/{owner}/wallet', [OwnersController::class, 'wallet'])->name('owners.wallet');
Route::resource('owners', OwnersController::class);
// Old owner dashboard address: owners now land on the owner portal.
Route::redirect('/owner/dashboard', '/my/dashboard')->name('owners.dashboard');
Route::patch('/oener/{id}/restore', [OwnersController::class, 'restore'])->name('owners.restore');
Route::get('/owners/{owner}/company-certificate', [OwnersController::class, 'companyCertificate'])->name('owners.company-certificate');
