<?php
use App\Http\Controllers\TenantsController;
use Illuminate\Support\Facades\Route;


Route::get('/tenant/dashboard', [TenantsController::class, 'dashboard'])
    ->name('dashboard');

Route::get('/tenant/leases', [TenantsController::class, 'leases'])
    ->name('leases.index');

Route::get('/tenant/leases/{lease}', [TenantsController::class, 'leaseShow'])
    ->name('leases.show');

Route::get('/tenant/invoices', [TenantsController::class, 'invoices'])
    ->name('invoices.index');
Route::middleware(\App\Http\Middleware\AuthorizeTicketModule::class.':is-tenant')->prefix('tenant/customer-service')->name('customerService.')->group(function () {
    Route::get('/', [\App\Http\Controllers\TenantTicketController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\TenantTicketController::class, 'store'])->name('store');
    Route::get('/unread', [\App\Http\Controllers\TenantTicketController::class, 'unread'])->name('unread');
    Route::get('/{ticket}', [\App\Http\Controllers\TenantTicketController::class, 'show'])->name('show');
    Route::post('/{ticket}/messages', [\App\Http\Controllers\TenantTicketController::class, 'reply'])->name('reply');
    Route::patch('/{ticket}/messages/{message}', [\App\Http\Controllers\TenantTicketController::class, 'updateMessage'])->name('messages.update');
    Route::delete('/{ticket}/messages/{message}', [\App\Http\Controllers\TenantTicketController::class, 'deleteMessage'])->name('messages.destroy');
    Route::post('/{ticket}/read', [\App\Http\Controllers\TenantTicketController::class, 'markRead'])->name('markRead');
    Route::post('/{ticket}/typing', [\App\Http\Controllers\TenantTicketController::class, 'typing'])->middleware('throttle:60,1')->name('typing');
    Route::get('/{ticket}/messages/{message}/attachment', [\App\Http\Controllers\TicketMsgController::class, 'attachment'])->name('attachment');
});
