<?php

use App\Http\Controllers\{ReleaseController, WhatsNewController};
use Illuminate\Support\Facades\Route;

// Reader: every signed-in user sees the notes meant for their side (WhatsNewService::audiencesFor).
Route::get('/whats-new', [WhatsNewController::class, 'index'])->name('whats-new.index');
Route::get('/whats-new/version', [WhatsNewController::class, 'version'])->middleware('throttle:120,1')->name('whats-new.version');
Route::get('/whats-new/images/{change}/{side}', [WhatsNewController::class, 'image'])
    ->whereIn('side', ['before', 'after'])->name('whats-new.image');

// Writing and publishing: platform super admin only.
Route::prefix('admin')->name('admin.')->middleware('can:super-admin')->group(function () {
    Route::resource('releases', ReleaseController::class);
});
