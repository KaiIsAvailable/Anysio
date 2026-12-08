<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One save of Lease page > Modify Lease Charges: the reason and every before/after change. */
class LeaseChargeChange extends Model
{
    use HasUlids;

    protected $fillable = ['lease_id', 'user_id', 'reason', 'changes'];

    protected $casts = ['changes' => 'array'];

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
