<?php

namespace App\Models\Concerns;

use App\Models\{Property, Unit};
use App\Services\LeasableDisplayService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared name and search for Property, Unit and Room.
 * - $place->display_name: the name every page shows (with the road number when turned on).
 * - Model::query()->wherePlaceName($search): name search that also finds "23-1-1(10)", "(10)" or "10".
 * - Keeps properties.road_no / units.road_no in step with the address.
 */
trait HasPlaceName
{
    public static function bootHasPlaceName(): void
    {
        static::saving(fn ($place) => $place->syncRoadNo());
        static::saved(fn ($place) => $place->shareRoadNoWithUnits());
    }

    public function getDisplayNameAttribute(): string
    {
        return app(LeasableDisplayService::class)->label($this);
    }

    public function scopeWherePlaceName(Builder $query, string $search): Builder
    {
        return app(LeasableDisplayService::class)->applySearch($query, LeasableDisplayService::placeType($this), $search);
    }

    public function scopeOnRoad(Builder $query, string $road): Builder
    {
        return app(LeasableDisplayService::class)->whereRoad($query, LeasableDisplayService::placeType($this), $road);
    }

    /** A unit without its own address takes its property's road number. */
    protected function syncRoadNo(): void
    {
        if (!($this instanceof Property || $this instanceof Unit) || !LeasableDisplayService::hasRoadColumn($this->getTable())) {
            return;
        }
        $watched = $this instanceof Unit ? ['address', 'property_id'] : ['address'];
        if ($this->exists && !$this->isDirty($watched)) {
            return;
        }

        $this->road_no = $this instanceof Unit && blank($this->address)
            ? Property::whereKey($this->property_id)->value('road_no')
            : LeasableDisplayService::roadNumber($this->address);
    }

    protected function shareRoadNoWithUnits(): void
    {
        if ($this instanceof Property && $this->wasChanged('road_no') && LeasableDisplayService::hasRoadColumn('units')) {
            Unit::where('property_id', $this->getKey())
                ->where(fn ($units) => $units->whereNull('address')->orWhere('address', ''))
                ->update(['road_no' => $this->road_no]);
        }
    }
}
