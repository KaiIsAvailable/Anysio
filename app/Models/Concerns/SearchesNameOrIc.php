<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait SearchesNameOrIc
{
    public function scopeSearchNameOrIc(Builder $query, string $search): Builder
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $icColumn = $this->qualifyColumn('ic_number');

        return $query->where(function (Builder $matches) use ($search, $pattern, $icColumn) {
            $matches->whereHas('user', fn ($user) => $user->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]))
                ->orWhereRaw("{$icColumn} LIKE ? ESCAPE '!'", [$pattern]);

            if (preg_match('/^[0-9][0-9 -]*$/D', $search)) {
                $digits = str_replace([' ', '-'], '', $search);
                $matches->orWhereRaw("REPLACE(REPLACE({$icColumn}, '-', ''), ' ', '') LIKE ?", ['%'.$digits.'%']);
            }
        });
    }
}
