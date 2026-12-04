<?php

namespace App\Services\Strata;

use App\Models\Strata\{StrataInvoice, StrataLedgerEntry, StrataReceipt, StrataScheme, StrataUnitAccount};
use Carbon\CarbonImmutable;

class StrataStatementService
{
    public const AGEING_BUCKETS = ['current' => 'Not yet due', 'd1_30' => '1-30 days', 'd31_60' => '31-60 days', 'd61_90' => '61-90 days', 'd90_plus' => 'Over 90 days'];

    public function __construct(private StrataLedgerService $ledger) {}

    /** Opening balance, dated entries with running balance, closing balance and ageing. */
    public function statement(StrataUnitAccount $account, string $from, string $to): array
    {
        $opening = $this->ledger->balance($account->id, $from);
        $running = $opening;
        $entries = StrataLedgerEntry::where('unit_account_id', $account->id)
            ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)
            ->orderBy('entry_date')->orderBy('id')->get()
            ->map(function (StrataLedgerEntry $entry) use (&$running) {
                $running += $entry->debit_cents - $entry->credit_cents;
                return $entry->setAttribute('running_cents', $running);
            });

        return ['opening_cents' => $opening, 'entries' => $entries, 'closing_cents' => $running,
            'ageing' => $this->ageing([$account->id], CarbonImmutable::parse($to))[$account->id] ?? $this->emptyAgeing()];
    }

    /** Outstanding list for a scheme: balance, prepayment and ageing per unit account. */
    public function outstanding(StrataScheme $scheme, ?string $search = null): array
    {
        $accounts = StrataUnitAccount::where('scheme_id', $scheme->id)->with(['unit.owner', 'unit.owners'])
            ->when(trim((string) $search) !== '', function ($q) use ($search) {
                $pattern = '%'.trim($search).'%';
                $q->where(fn ($w) => $w->where('account_no', 'like', $pattern)
                    ->orWhereHas('unit', fn ($u) => $u->where('unit_no', 'like', $pattern)->orWhere('block', 'like', $pattern)
                        ->orWhereHas('owner', fn ($o) => $o->where('name', 'like', $pattern))
                        ->orWhereHas('owners', fn ($o) => $o->where('name', 'like', $pattern))));
            })->get()->sortBy(fn ($a) => $a->unit?->block.'|'.$a->unit?->unit_no, SORT_NATURAL)->values();
        $ids = $accounts->modelKeys();
        $balances = $this->ledger->balances($ids);
        $ageing = $this->ageing($ids, CarbonImmutable::today());

        $rows = $accounts->map(fn ($account) => [
            'account' => $account,
            'balance_cents' => $balances[$account->id] ?? 0,
            'ageing' => $ageing[$account->id] ?? $this->emptyAgeing(),
        ]);
        $totals = ['balance_cents' => $rows->sum('balance_cents')];
        foreach ([...array_keys(self::AGEING_BUCKETS), 'prepayment'] as $key) {
            $totals[$key] = $rows->sum(fn ($r) => $r['ageing'][$key]);
        }

        return ['rows' => $rows, 'totals' => $totals];
    }

    /** @return array<string, array<string,int>> keyed by unit account id */
    public function ageing(array $accountIds, CarbonImmutable $asOf): array
    {
        $result = [];
        foreach (array_chunk($accountIds, 500) as $chunk) {
            StrataInvoice::whereIn('unit_account_id', $chunk)
                ->whereIn('status', [StrataInvoice::STATUS_ISSUED, StrataInvoice::STATUS_PARTIAL])
                ->get(['unit_account_id', 'due_date', 'balance_cents'])
                ->each(function ($invoice) use (&$result, $asOf) {
                    $days = $invoice->due_date->startOfDay()->diffInDays($asOf->startOfDay(), false);
                    $bucket = match (true) { $days <= 0 => 'current', $days <= 30 => 'd1_30', $days <= 60 => 'd31_60', $days <= 90 => 'd61_90', default => 'd90_plus' };
                    $result[$invoice->unit_account_id] ??= $this->emptyAgeing();
                    $result[$invoice->unit_account_id][$bucket] += $invoice->balance_cents;
                });
            StrataReceipt::whereIn('unit_account_id', $chunk)->where('status', StrataReceipt::STATUS_POSTED)->where('unallocated_cents', '>', 0)
                ->groupBy('unit_account_id')->selectRaw('unit_account_id, SUM(unallocated_cents) AS prepaid')->get()
                ->each(function ($row) use (&$result) {
                    $result[$row->unit_account_id] ??= $this->emptyAgeing();
                    $result[$row->unit_account_id]['prepayment'] = (int) $row->prepaid;
                });
        }

        return $result;
    }

    private function emptyAgeing(): array
    {
        return array_fill_keys([...array_keys(self::AGEING_BUCKETS), 'prepayment'], 0);
    }
}
