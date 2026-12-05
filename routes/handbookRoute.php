<?php

use App\Http\Controllers\{HandbookChapterController, HandbookController};
use App\Http\Middleware\EnsureHandbookReader;
use Illuminate\Support\Facades\Route;

// Reader: every staff-side user. search, help, panel and images come before {book} so they are not read as a book.
Route::prefix('handbook')->name('handbook.')->middleware(EnsureHandbookReader::class)->group(function () {
    Route::get('/', [HandbookController::class, 'index'])->name('index');
    Route::get('/search', [HandbookController::class, 'search'])->middleware('throttle:120,1')->name('search');
    Route::get('/help', [HandbookController::class, 'help'])->middleware('throttle:120,1')->name('help');
    Route::get('/panel/{book}/{slug}', [HandbookController::class, 'panel'])->where('slug', '[a-z0-9-]+')->name('panel');
    Route::get('/images/{chapter}/{file}', [HandbookController::class, 'image'])->name('image');
    Route::get('/{book}', [HandbookController::class, 'book'])->name('book');
    Route::get('/{book}/{slug}', [HandbookController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('show');
});

// Editing: platform super admin only.
Route::prefix('admin')->name('admin.')->middleware('can:super-admin')->group(function () {
    Route::post('handbook-chapters/preview', [HandbookChapterController::class, 'preview'])->name('handbook-chapters.preview');
    Route::patch('handbook-chapters/{id}/restore', [HandbookChapterController::class, 'restore'])->name('handbook-chapters.restore');
    Route::get('handbook-chapters/{handbookChapter}/history', [HandbookChapterController::class, 'history'])->name('handbook-chapters.history');
    Route::post('handbook-chapters/{handbookChapter}/revisions/{revision}/restore', [HandbookChapterController::class, 'restoreRevision'])->name('handbook-chapters.revisions.restore');
    Route::post('handbook-chapters/{handbookChapter}/images', [HandbookChapterController::class, 'uploadImage'])->name('handbook-chapters.images.store');
    Route::resource('handbook-chapters', HandbookChapterController::class);
});
