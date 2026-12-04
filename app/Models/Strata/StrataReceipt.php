<?php

namespace App\Models\Strata;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class StrataReceipt extends Model
{
    use HasUlids;

    public const STATUS_POSTED = 'posted';
    public const STATUS_CANCELLED = 'cancelled';
    public const SOURCE_PAYMENT = 'payment';
    public const SOURCE_OPENING_BALANCE = 'opening_balance';
    public const METHODS = ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'online' => 'Online payment', 'other' => 'Other'];

    protected $fillable = ['user_id', 'scheme_id', 'unit_account_id', 'receipt_no', 'source', 'received_on', 'amount_cents', 'unallocated_cents',
        'method', 'reference', 'received_from', 'remarks', 'status', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'created_by'];

    protected $casts = ['received_on' => 'date', 'cancelled_at' => 'datetime', 'amount_cents' => 'integer', 'unallocated_cents' => 'integer'];

    public function scheme(): BelongsTo { return $this->belongsTo(StrataScheme::class, 'scheme_id'); }
    public function unitAccount(): BelongsTo { return $this->belongsTo(StrataUnitAccount::class, 'unit_account_id'); }
    public function allocations(): HasMany { return $this->hasMany(StrataAllocation::class, 'receipt_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
