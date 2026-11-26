<?php

namespace App\Observers;

use App\Models\Invoice;
use App\Services\NotificationService;
use Illuminate\Support\Facades\{Auth, DB};

class InvoiceObserver
{
    public function __construct(protected NotificationService $notifications) {}

    public function created(Invoice $invoice): void
    {
        $senderId = Auth::id();
        // Wallet application and invoice item creation can change the final state.
        DB::afterCommit(function () use ($invoice, $senderId) {
            if ($current = $invoice->fresh()) {
                $this->notifications->invoiceCreated($current, $senderId);
            }
        });
    }
}
