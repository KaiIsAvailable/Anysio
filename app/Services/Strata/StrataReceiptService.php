<?php

namespace App\Services\Strata;

use App\Models\Strata\{StrataAllocation, StrataInvoice, StrataInvoiceItem, StrataReceipt, StrataUnitAccount};
use App\Models\User;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Official receipts and knock-off. Money not yet matched to an invoice stays on the receipt
 * as prepayment (unallocated_cents) and is applied to later bills, oldest receipt first.
 */
class StrataReceiptService
{
    public function __construct(private StrataLedgerService $ledger, private DocumentSequenceService $numbers) {}

    /**
     * @param array{amount_cents:int, received_on:string, method:string, reference?:?string, received_from?:?string, remarks?:?string, invoice_ids?:array} $data
     */
    public function record(StrataUnitAccount $account, array $data, User $issuer, string $source = StrataReceipt::SOURCE_PAYMENT): StrataReceipt
    {
        return DB::transaction(function () use ($account, $data, $issuer, $source) {
            $account = $this->ledger->lock($account->id)->load('scheme', 'unit.owner', 'unit.owners');
            $amount = (int) $data['amount_cents'];
            if ($amount <= 0) throw ValidationException::withMessages(['amount' => 'Amount must be more than zero.']);

            $receipt = StrataReceipt::create([
                'user_id' => $account->scheme->user_id, 'scheme_id' => $account->scheme_id, 'unit_account_id' => $account->id,
                'receipt_no' => $this->numbers->generateNumber($account->scheme->manager, 'strata_receipt', 'OR'),
                'source' => $source, 'received_on' => $data['received_on'], 'amount_cents' => $amount, 'unallocated_cents' => $amount,
                'method' => $data['method'], 'reference' => $data['reference'] ?? null,
                'received_from' => $data['received_from'] ?? $account->billToName(), 'remarks' => $data['remarks'] ?? null,
                'status' => StrataReceipt::STATUS_POSTED, 'created_by' => $issuer->id,
            ]);
            $this->ledger->record($account->id, $data['received_on'], 'receipt', $receipt->id, $receipt->receipt_no,
                $source === StrataReceipt::SOURCE_OPENING_BALANCE ? 'Opening prepayment' : 'Payment received', 0, $amount);

            $invoiceIds = array_values(array_filter($data['invoice_ids'] ?? []));
            if ($invoiceIds) {
                $owned = StrataInvoice::where('unit_account_id', $account->id)->whereIn('id', $invoiceIds)->count();
                if ($owned !== count(array_unique($invoiceIds))) {
                    throw ValidationException::withMessages(['invoice_ids' => 'Selected invoices must belong to this unit.']);
                }
            }
            $this->allocate($receipt, $account->id, $invoiceIds ?: null);

            return $receipt->refresh();
        });
    }

    /** Apply every unallocated receipt balance on this account to open items, oldest first. Caller holds the account lock. */
    public function applyPrepayments(string $accountId): void
    {
        $receipts = StrataReceipt::where('unit_account_id', $accountId)->where('status', StrataReceipt::STATUS_POSTED)
            ->where('unallocated_cents', '>', 0)->orderBy('received_on')->orderBy('receipt_no')->get();
        foreach ($receipts as $receipt) {
            if (!$this->allocate($receipt, $accountId)) break; // nothing left to pay
        }
    }

    public function cancel(StrataReceipt $receipt, string $reason, User $actor): StrataReceipt
    {
        return DB::transaction(function () use ($receipt, $reason, $actor) {
            $this->ledger->lock($receipt->unit_account_id);
            $receipt = StrataReceipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            if ($receipt->status !== StrataReceipt::STATUS_POSTED) {
                throw ValidationException::withMessages(['receipt' => 'This receipt is already cancelled.']);
            }

            $invoiceIds = $this->reverseAllocations(StrataAllocation::where('receipt_id', $receipt->id)->whereNull('reversed_at')->get());
            $receipt->update(['status' => StrataReceipt::STATUS_CANCELLED, 'unallocated_cents' => 0, 'cancelled_at' => now(),
                'cancelled_by' => $actor->id, 'cancel_reason' => $reason]);
            $this->refreshInvoices($invoiceIds);
            $this->ledger->record($receipt->unit_account_id, now()->toDateString(), 'receipt_cancel', $receipt->id, $receipt->receipt_no,
                'Receipt cancelled: '.$reason, $receipt->amount_cents, 0);

            return $receipt;
        });
    }

    /**
     * Reverse allocations: items lose the paid amount and receipts regain it as prepayment.
     * Returns the affected invoice ids so the caller can refresh them.
     */
    public function reverseAllocations($allocations): array
    {
        $invoiceIds = [];
        foreach ($allocations as $allocation) {
            $item = StrataInvoiceItem::whereKey($allocation->invoice_item_id)->lockForUpdate()->firstOrFail();
            $item->decrement('paid_cents', $allocation->amount_cents);
            StrataReceipt::whereKey($allocation->receipt_id)->where('status', StrataReceipt::STATUS_POSTED)
                ->increment('unallocated_cents', $allocation->amount_cents);
            $allocation->update(['reversed_at' => now()]);
            $invoiceIds[$item->invoice_id] = true;
        }

        return array_keys($invoiceIds);
    }

    /** Knock off a receipt's unallocated balance. Returns false when the account has nothing left open. */
    private function allocate(StrataReceipt $receipt, string $accountId, ?array $invoiceIds = null): bool
    {
        $receipt = StrataReceipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
        $remaining = $receipt->unallocated_cents;
        if ($remaining <= 0) return true;

        $items = StrataInvoiceItem::query()->join('strata_invoices', 'strata_invoices.id', '=', 'strata_invoice_items.invoice_id')
            ->where('strata_invoices.unit_account_id', $accountId)
            ->whereIn('strata_invoices.status', [StrataInvoice::STATUS_ISSUED, StrataInvoice::STATUS_PARTIAL])
            ->when($invoiceIds, fn ($q) => $q->whereIn('strata_invoices.id', $invoiceIds))
            ->whereColumn('strata_invoice_items.paid_cents', '<', 'strata_invoice_items.amount_cents')
            ->orderBy('strata_invoices.due_date')->orderBy('strata_invoices.issue_date')->orderBy('strata_invoices.invoice_no')
            ->orderBy('strata_invoice_items.sort_order')
            ->select('strata_invoice_items.*')->lockForUpdate()->get();
        if ($items->isEmpty()) return false;

        $touched = [];
        foreach ($items as $item) {
            if ($remaining <= 0) break;
            $pay = min($remaining, $item->outstandingCents());
            StrataAllocation::create(['receipt_id' => $receipt->id, 'invoice_item_id' => $item->id, 'amount_cents' => $pay]);
            $item->increment('paid_cents', $pay);
            $remaining -= $pay;
            $touched[$item->invoice_id] = true;
        }
        $receipt->update(['unallocated_cents' => $remaining]);
        $this->refreshInvoices(array_keys($touched));

        return true;
    }

    public function refreshInvoices(array $invoiceIds): void
    {
        foreach (StrataInvoice::whereIn('id', $invoiceIds)->get() as $invoice) $invoice->refreshTotals();
    }
}
