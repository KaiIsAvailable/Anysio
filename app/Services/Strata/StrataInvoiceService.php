<?php

namespace App\Services\Strata;

use App\Models\Strata\{StrataAllocation, StrataInvoice};
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StrataInvoiceService
{
    public function __construct(private StrataLedgerService $ledger, private StrataReceiptService $receipts) {}

    /** Void an invoice. Money already knocked off returns to the receipts and is re-applied to other open bills. */
    public function void(StrataInvoice $invoice, string $reason, User $actor): StrataInvoice
    {
        return DB::transaction(function () use ($invoice, $reason, $actor) {
            $this->ledger->lock($invoice->unit_account_id);
            $invoice = StrataInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($invoice->status === StrataInvoice::STATUS_VOID) {
                throw ValidationException::withMessages(['invoice' => 'This invoice is already void.']);
            }

            $allocations = StrataAllocation::whereIn('invoice_item_id', $invoice->items()->select('id'))->whereNull('reversed_at')->get();
            $this->receipts->reverseAllocations($allocations);
            $invoice->update(['status' => StrataInvoice::STATUS_VOID, 'voided_at' => now(), 'voided_by' => $actor->id, 'void_reason' => $reason]);
            $invoice->refreshTotals();
            $invoice->update(['balance_cents' => 0]);
            $this->ledger->record($invoice->unit_account_id, now()->toDateString(), 'invoice_void', $invoice->id, $invoice->invoice_no,
                'Invoice voided: '.$reason, 0, $invoice->total_cents);
            $this->receipts->applyPrepayments($invoice->unit_account_id);

            return $invoice;
        });
    }
}
