<?php

namespace App\Models\Strata;

use App\Models\{Property, User};
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class StrataScheme extends Model
{
    use HasUlids, Auditable;

    public const BODY_TYPES = ['jmb' => 'Joint Management Body (JMB)', 'mc' => 'Management Corporation (MC)', 'developer' => 'Developer'];

    protected $fillable = ['user_id', 'property_id', 'name', 'body_type', 'registration_no', 'due_days', 'created_by'];

    protected $casts = ['due_days' => 'integer'];

    public function manager(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function unitAccounts(): HasMany { return $this->hasMany(StrataUnitAccount::class, 'scheme_id'); }
    public function chargeRates(): HasMany { return $this->hasMany(StrataChargeRate::class, 'scheme_id'); }
    public function invoices(): HasMany { return $this->hasMany(StrataInvoice::class, 'scheme_id'); }
    public function receipts(): HasMany { return $this->hasMany(StrataReceipt::class, 'scheme_id'); }

    /** Super admins see every scheme; everyone else only their managing account's schemes. */
    public function scopeForManager(Builder $query, ?User $manager): Builder
    {
        return $manager?->role === User::ROLE_ADMIN ? $query : $query->where('user_id', $manager?->id ?? '');
    }
}
