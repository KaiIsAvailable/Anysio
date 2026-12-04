<?php

namespace App\Models\Strata;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One knock-off line: part of a receipt paying part of an invoice item. Reversed, never deleted. */
class StrataAllocation extends Model
{
    use HasUlids;

    protected $fillable = ['receipt_id', 'invoice_item_id', 'amount_cents', 'reversed_at'];

    protected $casts = ['amount_cents' => 'integer', 'reversed_at' => 'datetime'];

    public function receipt(): BelongsTo { return $this->belongsTo(StrataReceipt::class, 'receipt_id'); }
    public function invoiceItem(): BelongsTo { return $this->belongsTo(StrataInvoiceItem::class, 'invoice_item_id'); }
}
