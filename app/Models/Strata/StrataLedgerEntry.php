<?php

namespace App\Models\Strata;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only. Balance = sum(debit) - sum(credit); positive means the unit owes money. */
class StrataLedgerEntry extends Model
{
    use HasUlids;

    protected $fillable = ['unit_account_id', 'entry_date', 'document_type', 'document_id', 'document_no', 'description', 'debit_cents', 'credit_cents'];

    protected $casts = ['entry_date' => 'date', 'debit_cents' => 'integer', 'credit_cents' => 'integer'];

    public function unitAccount(): BelongsTo { return $this->belongsTo(StrataUnitAccount::class, 'unit_account_id'); }
}
