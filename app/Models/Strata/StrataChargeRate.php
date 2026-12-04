<?php

namespace App\Models\Strata;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rates are versioned: a change closes the old row and adds a new one, so issued bills keep their rate. */
class StrataChargeRate extends Model
{
    use HasUlids, Auditable;

    public const CODES = ['maintenance' => 'Maintenance fee', 'sinking_fund' => 'Sinking fund', 'insurance' => 'Insurance', 'other' => 'Other charge'];
    public const FUNDS = ['maintenance' => 'Maintenance fund', 'sinking_fund' => 'Sinking fund'];
    public const BASES = [
        'share_unit' => 'Per share unit',
        'sqft' => 'Per sq ft',
        'fixed' => 'Fixed per unit',
        'percent_of_maintenance' => '% of maintenance fee',
    ];

    protected $fillable = ['scheme_id', 'code', 'name', 'fund', 'basis', 'rate', 'effective_from', 'effective_to', 'created_by'];

    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date', 'rate' => 'decimal:4'];

    public function scheme(): BelongsTo { return $this->belongsTo(StrataScheme::class, 'scheme_id'); }

    public function scopeEffectiveOn(Builder $query, string $date): Builder
    {
        return $query->whereDate('effective_from', '<=', $date)
            ->where(fn (Builder $q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date));
    }
}
