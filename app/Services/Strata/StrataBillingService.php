<?php

namespace App\Services\Strata;

use App\Models\Strata\{StrataChargeRate, StrataInvoice, StrataScheme, StrataUnitAccount};
use App\Models\User;
use App\Services\DocumentSequenceService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Monthly maintenance / sinking fund billing. Staff preview first, then confirm with the
 * preview's digest; if anything changed in between, nothing is generated.
 */
class StrataBillingService
{
    public function __construct(
        private StrataChargeCalculator $calculator,
        private StrataLedgerService $ledger,
        private StrataReceiptService $receipts,
        private DocumentSequenceService $numbers,
    ) {}

    /** @return array{period:string, rows:array, totals:array, digest:string} */
    public function preview(StrataScheme $scheme, string $month): array
    {
        $period = $this->period($month);
        $rates = StrataChargeRate::where('scheme_id', $scheme->id)->effectiveOn($period->toDateString())->get();
        $accounts = StrataUnitAccount::where('scheme_id', $scheme->id)->with(['unit.owner', 'unit.owners'])->get()
            ->sortBy(fn ($a) => $a->unit?->block.'|'.$a->unit?->unit_no, SORT_NATURAL)->values();
        $billed = StrataInvoice::where('scheme_id', $scheme->id)->where('type', StrataInvoice::TYPE_CHARGES)
            ->whereDate('period', $period->toDateString())->pluck('invoice_no', 'unit_account_id');

        $rows = [];
        $totals = ['new' => 0, 'billed' => 0, 'skipped' => 0, 'amount_cents' => 0];
        foreach ($accounts as $account) {
            $row = ['account_id' => $account->id, 'unit' => $account->label(), 'account_no' => $account->account_no,
                'bill_to' => $account->billToName(), 'items' => [], 'total_cents' => 0, 'status' => 'new', 'note' => null];
            if (isset($billed[$account->id])) {
                [$row['status'], $row['note']] = ['billed', 'Already billed as '.$billed[$account->id]];
            } elseif (!$account->is_active) {
                [$row['status'], $row['note']] = ['skipped', 'Account inactive'];
            } elseif ($account->billing_starts_on && $account->billing_starts_on->greaterThan($period->endOfMonth())) {
                [$row['status'], $row['note']] = ['skipped', 'Billing starts '.$account->billing_starts_on->format('d/m/Y')];
            } elseif ($rates->isEmpty()) {
                [$row['status'], $row['note']] = ['skipped', 'No charge rates effective for this month'];
            } else {
                $lines = $this->calculator->lines($account, $rates);
                if ($lines['error']) {
                    [$row['status'], $row['note']] = ['skipped', $lines['error']];
                } elseif (!$lines['items']) {
                    [$row['status'], $row['note']] = ['skipped', 'Nothing to bill'];
                } else {
                    $row['items'] = $lines['items'];
                    $row['total_cents'] = array_sum(array_column($lines['items'], 'amount_cents'));
                }
            }
            $totals[$row['status']]++;
            if ($row['status'] === 'new') $totals['amount_cents'] += $row['total_cents'];
            $rows[] = $row;
        }

        return ['period' => $period->format('Y-m'), 'rows' => $rows, 'totals' => $totals,
            'digest' => hash('sha256', json_encode([$scheme->id, $period->toDateString(), $rows], JSON_THROW_ON_ERROR))];
    }

    /** @return int number of invoices created */
    public function generate(StrataScheme $scheme, string $month, string $digest, User $issuer): int
    {
        return DB::transaction(function () use ($scheme, $month, $digest, $issuer) {
            $scheme = StrataScheme::whereKey($scheme->id)->lockForUpdate()->with('manager')->firstOrFail();
            $preview = $this->preview($scheme, $month);
            if (!hash_equals($preview['digest'], $digest)) {
                throw ValidationException::withMessages(['digest' => 'Billing data changed since the preview. Please review the preview again.']);
            }

            $period = $this->period($month);
            $issueDate = $period->toDateString();
            $dueDate = $period->addDays($scheme->due_days)->toDateString();
            $created = 0;
            foreach ($preview['rows'] as $row) {
                if ($row['status'] !== 'new') continue;
                $this->ledger->lock($row['account_id']);
                $invoice = StrataInvoice::create([
                    'user_id' => $scheme->user_id, 'scheme_id' => $scheme->id, 'unit_account_id' => $row['account_id'],
                    'invoice_no' => $this->numbers->generateNumber($scheme->manager, 'strata_invoice', 'SI'),
                    'type' => StrataInvoice::TYPE_CHARGES, 'period' => $issueDate, 'issue_date' => $issueDate, 'due_date' => $dueDate,
                    'bill_to_name' => mb_substr($row['bill_to'], 0, 255), 'total_cents' => $row['total_cents'], 'paid_cents' => 0,
                    'balance_cents' => $row['total_cents'], 'status' => StrataInvoice::STATUS_ISSUED, 'created_by' => $issuer->id,
                ]);
                foreach ($row['items'] as $index => $item) {
                    $invoice->items()->create($item + ['sort_order' => $index]);
                }
                $this->ledger->record($row['account_id'], $issueDate, 'invoice', $invoice->id, $invoice->invoice_no,
                    'Charges for '.$period->format('m/Y'), $invoice->total_cents);
                $this->receipts->applyPrepayments($row['account_id']);
                $created++;
            }

            return $created;
        });
    }

    private function period(string $month): CarbonImmutable
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw ValidationException::withMessages(['month' => 'Choose a valid billing month.']);
        }

        return CarbonImmutable::createFromFormat('!Y-m', $month)->startOfMonth();
    }
}
