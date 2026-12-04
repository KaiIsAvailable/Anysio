<?php

namespace App\Services\Strata;

use App\Models\Strata\{StrataLedgerEntry, StrataUnitAccount};
use Illuminate\Support\Facades\DB;

class StrataLedgerService
{
    public function record(string $accountId, string $date, string $type, string $documentId, string $documentNo,
        string $description, int $debitCents = 0, int $creditCents = 0): StrataLedgerEntry
    {
        return StrataLedgerEntry::create([
            'unit_account_id' => $accountId, 'entry_date' => $date, 'document_type' => $type,
            'document_id' => $documentId, 'document_no' => $documentNo, 'description' => mb_substr($description, 0, 255),
            'debit_cents' => $debitCents, 'credit_cents' => $creditCents,
        ]);
    }

    /** Amount owed (positive) or in credit (negative), optionally before a date. */
    public function balance(string $accountId, ?string $beforeDate = null): int
    {
        $row = StrataLedgerEntry::where('unit_account_id', $accountId)
            ->when($beforeDate, fn ($q) => $q->whereDate('entry_date', '<', $beforeDate))
            ->selectRaw('COALESCE(SUM(debit_cents), 0) AS debit, COALESCE(SUM(credit_cents), 0) AS credit')->first();

        return (int) $row->debit - (int) $row->credit;
    }

    /** Balances for many accounts in one query, keyed by account id. */
    public function balances(array $accountIds): array
    {
        if (!$accountIds) return [];

        return StrataLedgerEntry::whereIn('unit_account_id', $accountIds)
            ->groupBy('unit_account_id')
            ->select('unit_account_id', DB::raw('SUM(debit_cents) - SUM(credit_cents) AS balance'))
            ->pluck('balance', 'unit_account_id')->map(fn ($v) => (int) $v)->all();
    }

    /** Lock the unit account row so knock-off on one account never runs twice at once. */
    public function lock(string $accountId): StrataUnitAccount
    {
        return StrataUnitAccount::whereKey($accountId)->lockForUpdate()->firstOrFail();
    }
}
