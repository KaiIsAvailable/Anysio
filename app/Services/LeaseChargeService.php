<?php

namespace App\Services;

use App\FeeTypeCategory;
use App\Models\{DocumentTemplate, FeeType, Invoice, InvoiceItem, Lease, LeaseCharge, LeaseChargeChange, Tenants, Transaction, User};
use Carbon\Carbon;
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Validation\ValidationException;

/**
 * Lease page > Modify Lease Charges.
 *
 * Corrections and amendments to the current term's charges. Money already invoiced or paid is
 * never rewritten: a recurring amount change ends the old line and starts a new one from an
 * Effective From date, invoiced charges cannot be removed, and every save keeps a reason with
 * the before/after values in lease_charge_changes.
 */
class LeaseChargeService
{
    public const KIND_DEPOSIT = 'deposit';
    public const KIND_RECURRING = 'recurring';
    public const KIND_ONE_TIME = 'one_time';

    public const DEPOSIT_BROUGHT_FORWARD = 'brought_forward';
    public const DEPOSIT_BILL = 'bill';

    public const BROUGHT_FORWARD_METHOD = 'Brought forward';

    private const CHARGE_CATEGORIES = [FeeTypeCategory::RENT, FeeTypeCategory::SERVICE, FeeTypeCategory::MANAGEMENT];

    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly RefundService $refunds,
        private readonly SettingService $settings,
        private readonly DocumentSequenceService $sequences,
    ) {}

    /** Why the current term cannot be modified, or null when it can. */
    public function lockReason(Lease $lease): ?string
    {
        if ($lease->cancelled_at || strtolower((string) $lease->status) === 'cancelled') {
            return 'This lease is cancelled.';
        }
        if (!$lease->is_current) {
            return 'Only the current term can be modified.';
        }

        return null;
    }

    /** What the Modify Lease Charges window shows for the current term. */
    public function editorData(Lease $lease): array
    {
        $charges = $lease->charges()->with('feeType')->where('is_active', true)->get();
        $invoiced = InvoiceItem::whereIn('lease_charge_id', $charges->pluck('id'))
            ->whereHas('invoice', fn ($q) => $q->where('status', '!=', Invoice::STATUS_VOID))
            ->distinct()->pluck('lease_charge_id')->flip();
        $today = Carbon::today(config('app.timezone'));

        return [
            'lease_id' => $lease->id,
            'locked' => $this->lockReason($lease),
            'start_date' => $lease->start_date?->toDateString(),
            'end_date' => $lease->end_date?->toDateString(),
            'charges' => $charges->map(fn (LeaseCharge $charge) => [
                'id' => $charge->id,
                'name' => $charge->feeType?->name ?? 'Charge',
                'description' => (string) $charge->description,
                'charge_type' => $charge->charge_type,
                'type_label' => match ($charge->charge_type) {
                    LeaseCharge::TYPE_REFUNDABLE => 'Deposit',
                    LeaseCharge::TYPE_RECURRING => 'Recurring ('.ucfirst((string) $charge->frequency).')',
                    default => 'One-time',
                },
                'amount' => number_format($charge->amount / 100, 2, '.', ''),
                'period' => trim(($charge->effective_from ? 'From '.$charge->effective_from->format('d/m/Y') : '')
                    .($charge->effective_to ? ' to '.$charge->effective_to->format('d/m/Y') : '')),
                'ended' => (bool) ($charge->effective_to && $charge->effective_to->lt($today)),
                'invoiced' => $invoiced->has($charge->id),
            ])->values()->all(),
            'history' => $lease->chargeChanges()->with('user:id,name')->limit(10)->get()->map(fn (LeaseChargeChange $change) => [
                'when' => $change->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i'),
                'by' => $change->user?->name ?? 'System',
                'reason' => $change->reason,
                'changes' => $change->changes,
            ])->all(),
        ];
    }

    /**
     * @param  array  $existing  [charge_id => [description?, amount?, effective_from?, stop_after?, remove?]]
     * @param  array  $added  list of [kind, fee_type_id, amount, description?, frequency?, effective_from?, deposit_mode?, received_date?, reference?]
     */
    public function modify(Lease $lease, User $issuer, array $existing, array $added, string $reason): LeaseChargeChange
    {
        return DB::transaction(function () use ($lease, $issuer, $existing, $added, $reason) {
            $lease = Lease::whereKey($lease->id)->lockForUpdate()->firstOrFail();
            if ($message = $this->lockReason($lease)) {
                throw ValidationException::withMessages(['lease' => $message]);
            }
            // Same lock as manual invoices: no changes once the checkout refund is past Draft.
            $activeRefunds = $this->refunds->assertInvoiceCreationAllowed($lease);

            $changes = [];
            $charges = $lease->charges()->with('feeType')->lockForUpdate()->get()->keyBy('id');
            foreach ($existing as $chargeId => $input) {
                $charge = $charges->get($chargeId);
                if (!$charge) {
                    throw ValidationException::withMessages(['charges' => 'A charge does not belong to this lease. Reload the page and try again.']);
                }
                array_push($changes, ...$this->modifyExisting($lease, $charge, (array) $input));
            }
            foreach (array_values($added) as $index => $input) {
                $changes[] = $this->addCharge($lease, $issuer, (array) $input, $index, $charges->max('sort_order') ?? 0);
            }

            if (!$changes) {
                throw ValidationException::withMessages(['charges' => 'There are no changes to save.']);
            }

            $record = LeaseChargeChange::create([
                'lease_id' => $lease->id,
                'user_id' => Auth::id(),
                'reason' => trim($reason),
                'changes' => $changes,
            ]);

            foreach ($activeRefunds as $refund) {
                $this->refunds->refreshSettlement($refund);
            }

            return $record;
        }, 3);
    }

    private function modifyExisting(Lease $lease, LeaseCharge $charge, array $input): array
    {
        $name = $this->chargeName($charge);
        if (filter_var($input['remove'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            if ($this->invoicedQuery($charge)->exists()) {
                throw ValidationException::withMessages(['charges' => "{$name} is already on an invoice and cannot be removed. Void the invoice, or stop the charge with an end date."]);
            }
            $charge->delete();

            return [$this->change('removed', $name, $this->snapshot($charge), null)];
        }

        $changes = [];
        $description = trim((string) ($input['description'] ?? $charge->description));
        if ($description !== (string) $charge->description) {
            $before = $charge->description;
            $charge->update(['description' => $description]);
            $changes[] = $this->change('description', $name, $before, $description);
        }

        $newAmount = isset($input['amount']) && $input['amount'] !== '' ? $this->cents($input['amount']) : $charge->amount;
        $stopAfter = filled($input['stop_after'] ?? null) ? Carbon::parse($input['stop_after'])->startOfDay() : null;
        if ($newAmount === $charge->amount && !$stopAfter) {
            return $changes;
        }
        if (!$charge->isRecurring()) {
            throw ValidationException::withMessages(['charges' => "Only recurring charges can change amount or stop. {$name} is billed once: void its invoice and add a new charge instead."]);
        }

        if ($newAmount !== $charge->amount) {
            if (!$this->invoicedQuery($charge)->exists()) {
                // Never billed: correct it in place.
                $before = $charge->amount;
                $charge->update(['amount' => $newAmount]);
                $changes[] = $this->change('amount', $name, $this->money($before), $this->money($newAmount));
            } else {
                $from = filled($input['effective_from'] ?? null) ? Carbon::parse($input['effective_from'])->startOfDay() : null;
                $start = $charge->effective_from ?? $lease->start_date;
                if (!$from || $from->lte($start) || ($lease->end_date && $from->gt($lease->end_date))) {
                    throw ValidationException::withMessages(['charges' => "Choose an Effective From date for {$name} after ".$start->format('d/m/Y').($lease->end_date ? ' and on or before '.$lease->end_date->format('d/m/Y') : '').'.']);
                }
                $this->assertNotBilledFrom($charge, $from, $name);
                $successor = $charge->replicate(['next_billing_date']);
                $successor->fill(['amount' => $newAmount, 'effective_from' => $from->toDateString(), 'effective_to' => $stopAfter?->toDateString()]);
                $successor->save();
                $charge->update(['effective_to' => $from->copy()->subDay()->toDateString()]);
                $changes[] = $this->change('amount', $name, $this->money($charge->amount), $this->money($newAmount).' from '.$from->format('d/m/Y'));
                $stopAfter = null; // Applied to the new line.
            }
        }

        if ($stopAfter) {
            $start = $charge->effective_from ?? $lease->start_date;
            if ($stopAfter->lt($start)) {
                throw ValidationException::withMessages(['charges' => "The stop date for {$name} must be on or after ".$start->format('d/m/Y').'.']);
            }
            $this->assertNotBilledFrom($charge, $stopAfter->copy()->addDay(), $name);
            $before = $charge->effective_to?->format('d/m/Y');
            $charge->update(['effective_to' => $stopAfter->toDateString()]);
            $changes[] = $this->change('stopped', $name, $before, 'Last billing period starts on or before '.$stopAfter->format('d/m/Y'));
        }

        return $changes;
    }

    private function addCharge(Lease $lease, User $issuer, array $input, int $index, int $lastSort): array
    {
        $kind = $input['kind'] ?? null;
        $feeType = FeeType::forAccount($issuer->id)->active()->find($input['fee_type_id'] ?? null);
        $category = $feeType?->category instanceof \BackedEnum ? $feeType->category->value : $feeType?->category;
        $allowed = $kind === self::KIND_DEPOSIT
            ? [FeeTypeCategory::DEPOSIT->value]
            : array_map(fn ($case) => $case->value, self::CHARGE_CATEGORIES);
        if (!$feeType || !in_array($category, $allowed, true) || !in_array($category, FeeTypeService::allowedCategories(), true)
            || !$this->settings->isFeeTypeActive($feeType, null, $issuer->id)) {
            throw ValidationException::withMessages(["new_charges.$index.fee_type_id" => 'Choose an active fee type that matches the charge.']);
        }

        $amount = $this->cents($input['amount'] ?? 0);
        $description = trim((string) ($input['description'] ?? ''));
        $base = [
            'lease_id' => $lease->id,
            'fee_type_id' => $feeType->id,
            'description' => $description,
            'amount' => $amount,
            'is_active' => true,
            'sort_order' => $lastSort + $index + 1,
        ];

        if ($kind === self::KIND_RECURRING) {
            $from = Carbon::parse($input['effective_from'])->startOfDay();
            if ($from->lt($lease->start_date) || ($lease->end_date && $from->gt($lease->end_date))) {
                throw ValidationException::withMessages(["new_charges.$index.effective_from" => 'The start date must be within the lease dates.']);
            }
            $charge = LeaseCharge::create($base + [
                'charge_type' => LeaseCharge::TYPE_RECURRING,
                'frequency' => $input['frequency'],
                'effective_from' => $from->toDateString(),
            ]);

            return $this->change('added', $this->chargeName($charge), null,
                $this->money($amount).' '.$input['frequency'].' from '.$from->format('d/m/Y').' (billed by recurring invoices)');
        }

        $charge = LeaseCharge::create($base + [
            'charge_type' => $kind === self::KIND_DEPOSIT ? LeaseCharge::TYPE_REFUNDABLE : LeaseCharge::TYPE_ONE_TIME,
            'frequency' => 'one_time',
        ]);
        $name = $this->chargeName($charge);

        if ($kind === self::KIND_DEPOSIT && ($input['deposit_mode'] ?? null) === self::DEPOSIT_BROUGHT_FORWARD) {
            $received = Carbon::parse($input['received_date'])->startOfDay();
            $invoice = $this->recordBroughtForwardDeposit($lease, $issuer, $charge, $received, trim((string) ($input['reference'] ?? '')));

            return $this->change('added', $name, null, $this->money($amount).' already received on '.$received->format('d/m/Y')
                ." (brought forward, {$invoice->invoice_no})");
        }

        $invoice = $this->invoices->createInitialInvoiceForLease($lease, $issuer, $charge->id, Carbon::today(config('app.timezone')))->first();

        return $this->change('added', $name, null, $this->money($amount).' billed on '.($invoice?->invoice_no ?? 'a new invoice'));
    }

    /** The deposit was paid before the system was used: a paid invoice, no wallet or notification. */
    private function recordBroughtForwardDeposit(Lease $lease, User $issuer, LeaseCharge $charge, Carbon $received, string $reference): Invoice
    {
        $invoiceTemplate = DocumentTemplate::where('category', 'invoice')->where('status', 'active')
            ->where(fn ($q) => $q->where('user_id', $issuer->id)->orWhereNull('user_id'))
            ->orderByRaw('user_id IS NULL')->first();
        $receiptTemplate = DocumentTemplate::where('category', 'receipt')->where('status', 'active')
            ->where('user_id', $invoiceTemplate?->user_id ?? $issuer->id)->latest('updated_at')->first();
        $remarks = 'Deposit brought forward: received '.$received->format('d/m/Y').' before using Anysio'
            .($reference !== '' ? ", old receipt {$reference}" : '').'.';

        $invoice = Invoice::create([
            'billable_type' => Tenants::class,
            'billable_id' => $lease->tenant_id,
            'lease_id' => $lease->id,
            'document_template_id' => $invoiceTemplate?->id,
            'invoice_no' => $this->sequences->generateInvoiceNumber($issuer),
            'type' => Invoice::TYPE_DEPOSIT_BROUGHT_FORWARD,
            'period' => $received->copy()->startOfMonth()->toDateString(),
            'due_date' => $received->toDateString(),
            'total_amount' => $charge->amount,
            'amount_paid' => $charge->amount,
            'amount_balance' => 0,
            'status' => Invoice::STATUS_PAID,
            'remarks' => $remarks,
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'fee_type_id' => $charge->fee_type_id,
            'lease_charge_id' => $charge->id,
            'description' => $charge->description,
            'amount' => $charge->amount,
        ]);
        Transaction::create([
            'invoice_id' => $invoice->id,
            'amount_paid' => $charge->amount,
            'amount_applied' => $charge->amount,
            'amount_excess' => 0,
            'payment_method' => self::BROUGHT_FORWARD_METHOD,
            'transaction_ref' => $reference !== '' ? $reference : null,
            'receipt_no' => $this->sequences->generateReceiptNumber($issuer),
            'document_template_id' => $receiptTemplate?->id,
            'payment_date' => $received->toDateString(),
            'approved_by' => Auth::id(),
            'remarks' => $remarks,
        ]);

        return $invoice;
    }

    /** Invoices (not void) that already bill this charge. */
    private function invoicedQuery(LeaseCharge $charge)
    {
        return InvoiceItem::where('lease_charge_id', $charge->id)
            ->whereHas('invoice', fn ($q) => $q->where('status', '!=', Invoice::STATUS_VOID));
    }

    private function assertNotBilledFrom(LeaseCharge $charge, Carbon $from, string $name): void
    {
        if ($this->invoicedQuery($charge)->whereHas('invoice', fn ($q) => $q->whereDate('period', '>=', $from->toDateString()))->exists()) {
            throw ValidationException::withMessages(['charges' => "{$name} is already invoiced for a period from ".$from->format('d/m/Y').'. Void those invoices first, or choose a later date.']);
        }
    }

    private function chargeName(LeaseCharge $charge): string
    {
        $fee = $charge->feeType?->name ?? FeeType::find($charge->fee_type_id)?->name ?? 'Charge';

        return filled($charge->description) ? "{$fee} ({$charge->description})" : $fee;
    }

    private function snapshot(LeaseCharge $charge): string
    {
        return $this->money($charge->amount).' '.str_replace('_', ' ', (string) $charge->frequency);
    }

    private function change(string $action, string $charge, ?string $before, ?string $after): array
    {
        return compact('action', 'charge', 'before', 'after');
    }

    private function cents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function money(int $cents): string
    {
        return 'RM '.number_format($cents / 100, 2);
    }
}
