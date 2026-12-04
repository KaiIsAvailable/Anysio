<?php

namespace App\Models\Strata;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class StrataInvoiceItem extends Model
{
    use HasUlids;

    protected $fillable = ['invoice_id', 'charge_rate_id', 'fund', 'description', 'quantity', 'rate', 'basis', 'amount_cents', 'paid_cents', 'sort_order'];

    protected $casts = ['amount_cents' => 'integer', 'paid_cents' => 'integer', 'sort_order' => 'integer', 'quantity' => 'decimal:4', 'rate' => 'decimal:4'];

    public function invoice(): BelongsTo { return $this->belongsTo(StrataInvoice::class, 'invoice_id'); }
    public function allocations(): HasMany { return $this->hasMany(StrataAllocation::class, 'invoice_item_id'); }

    public function outstandingCents(): int
    {
        return max(0, $this->amount_cents - $this->paid_cents);
    }
}
