<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasLeasableOwners
{
    public function owners(): MorphToMany
    {
        return $this->morphToMany(User::class, 'leasable', 'leasable_owners', 'leasable_id', 'owner_id');
    }

    public function coOwnerIds(): array
    {
        return $this->owners->pluck('id')->reject(fn ($id) => $id === $this->owner_id)->sort()->values()->all();
    }

    /** Called inside the transaction that saves the primary owner. */
    public function syncOwners(array $coOwnerIds): void
    {
        $this->owners()->sync($this->owner_id ? [$this->owner_id, ...$coOwnerIds] : []);
        $this->unsetRelation('owners');
    }
}
