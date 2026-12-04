<?php

namespace App\Models\Strata;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class StrataInvoice extends Model
{
    use HasUlids;

    public const TYPE_CHARGES = 'charges';
    public const TYPE_OPENING_BALANCE = 'opening_balance';

    public const STATUS_ISSUED = 'issued';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';
    public const STATUS_VOID = 'void';

    protected $fillable = ['user_id', 'scheme_id', 'unit_account_id', 'invoice_no', 'type', 'period', 'issue_date', 'due_date',
        'bill_to_name', 'total_cents', 'paid_cents', 'balance_cents', 'status', 'remarks', 'voided_at', 'voided_by', 'void_reason', 'created_by'];

    protected $casts = [
        'period' => 'date', 'issue_date' => 'date', 'due_date' => 'date', 'voided_at' => 'datetime',
        'total_cents' => 'integer', 'paid_cents' => 'integer', 'balance_cents' => 'integer',
    ];

    public function scheme(): BelongsTo { return $this->belongsTo(StrataScheme::class, 'scheme_id'); }
    public function unitAccount(): BelongsTo { return $this->belongsTo(StrataUnitAccount::class, 'unit_account_id'); }
    public function items(): HasMany { return $this->hasMany(StrataInvoiceItem::class, 'invoice_id')->orderBy('sort_order'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_ISSUED, self::STATUS_PARTIAL], true);
    }

    /** Recalculate totals from items; call inside the caller's transaction. */
    public function refreshTotals(): void
    {
        $paid = (int) $this->items()->sum('paid_cents');
        $this->paid_cents = $paid;
        $this->balance_cents = max(0, $this->total_cents - $paid);
        if ($this->status !== self::STATUS_VOID) {
            $this->status = $this->balance_cents === 0 ? self::STATUS_PAID : ($paid > 0 ? self::STATUS_PARTIAL : self::STATUS_ISSUED);
        }
        $this->save();
    }
}
