<?php

namespace App\Models\Strata;

use App\Models\Unit;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class StrataUnitAccount extends Model
{
    use HasUlids, Auditable;

    protected $fillable = ['scheme_id', 'unit_id', 'account_no', 'share_units', 'billing_starts_on', 'is_active'];

    protected $casts = ['billing_starts_on' => 'date', 'is_active' => 'boolean', 'share_units' => 'decimal:4'];

    public function scheme(): BelongsTo { return $this->belongsTo(StrataScheme::class, 'scheme_id'); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function invoices(): HasMany { return $this->hasMany(StrataInvoice::class, 'unit_account_id'); }
    public function receipts(): HasMany { return $this->hasMany(StrataReceipt::class, 'unit_account_id'); }
    public function ledgerEntries(): HasMany { return $this->hasMany(StrataLedgerEntry::class, 'unit_account_id'); }

    /** Registered owner names as printed on documents, e.g. "TAN AH KOW & LIM MEI LING". Eager load unit.owner and unit.owners. */
    public function billToName(): string
    {
        $unit = $this->unit;
        $names = $unit?->owners?->pluck('name')->filter()->values() ?? collect();
        if ($unit?->owner && !$names->contains($unit->owner->name)) $names->prepend($unit->owner->name);

        return $names->unique()->implode(' & ') ?: '-';
    }

    public function label(): string
    {
        return trim(($this->unit?->block ? $this->unit->block.' / ' : '').($this->unit?->unit_no ?? ''));
    }
}
