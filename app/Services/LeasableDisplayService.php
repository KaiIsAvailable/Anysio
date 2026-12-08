<?php

namespace App\Services;

use App\Models\{Property, Room, Setting, Unit};
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Display name of a leased place (property name, unit no or room no), with the
 * optional road (Jalan) number from its address, e.g. "23-1-1(10)".
 * The rule is the place's management account setting, so every viewer
 * (staff, tenant, owner) sees the same label. Scoped per request.
 */
class LeasableDisplayService
{
    public const SETTING_KEY = 'lease_display_config';
    public const PLACES = ['property', 'unit', 'room'];

    /** Road words found in Malaysian addresses; the number after one is the road number. */
    private const ROAD_WORDS = 'jalan|jln|lorong|lrg|persiaran|psn|lebuh';

    /** @var array<string, ?string> "Class:id" => management account id */
    private array $managerIds = [];

    /** @var array<string, array> management account id => lease_display_config value */
    private array $configs = [];

    public function __construct(private LeaseManagementResolver $resolver) {}

    /**
     * Road number in an address: the first number (up to 4 digits, e.g. 10, 3A, 2/24)
     * after Jalan/Jln/Lorong/Lrg/Persiaran/Lebuh. Null when the address has none.
     * "JALAN KAMPAR BARAT 10, TAMAN KAMPAR BARAT, 31900 KAMPAR" => "10".
     */
    public static function roadNumber(?string $address): ?string
    {
        foreach (preg_split('/[,\n;]+/', (string) $address) as $part) {
            if (preg_match('/\b(?:'.self::ROAD_WORDS.')\b\.?(.*)$/iu', $part, $road)
                && preg_match('/(?<![\d\/])(\d{1,4}[A-Z]?(?:\/\d{1,4}[A-Z]?)*)(?![\d\/])/iu', $road[1], $number)) {
                return strtoupper($number[1]);
            }
        }

        return null;
    }

    /** Address used for the road number: the unit's own address, else its property's. */
    public static function addressOf(Property|Unit|Room $place): ?string
    {
        $unit = $place instanceof Room ? $place->unit : ($place instanceof Unit ? $place : null);
        $property = $place instanceof Property ? $place : $unit?->property;

        return collect([$unit?->address, $property?->address])->first(fn ($address) => filled($address));
    }

    public static function baseName(Property|Unit|Room $place): string
    {
        $name = match (true) {
            $place instanceof Property => $place->name,
            $place instanceof Unit => $place->unit_no,
            $place instanceof Room => $place->room_no,
        };

        return filled($name) ? (string) $name : 'N/A';
    }

    public static function defaults(): array
    {
        return config('settings.'.self::SETTING_KEY, ['show_road_no' => false, 'apply_to' => ['unit']]);
    }

    /** Normalise a stored value; anything unexpected falls back to the plain name. */
    public static function normalize(?array $value): array
    {
        $value = array_replace(self::defaults(), $value ?? []);

        return [
            'show_road_no' => filter_var($value['show_road_no'], FILTER_VALIDATE_BOOLEAN),
            'apply_to' => array_values(array_intersect(self::PLACES, (array) $value['apply_to'])),
        ];
    }

    public function label(Property|Unit|Room|null $place): string
    {
        if (!$place) {
            return 'N/A';
        }

        $name = self::baseName($place);
        $config = $this->configFor($place);
        if (!$config['show_road_no'] || !in_array(strtolower(class_basename($place)), $config['apply_to'], true)) {
            return $name;
        }

        $road = self::roadNumber(self::addressOf($place));

        return $road === null || $name === 'N/A' ? $name : "{$name}({$road})";
    }

    /** Load managers, addresses and settings for many places at once (lists). */
    public function prime(iterable $places): void
    {
        $places = collect($places)->filter(fn ($place) => $place instanceof Property || $place instanceof Unit || $place instanceof Room)
            ->reject(fn ($place) => array_key_exists($this->key($place), $this->managerIds));
        if ($places->isEmpty()) {
            return;
        }

        (new EloquentCollection($places->whereInstanceOf(Room::class)->all()))->loadMissing('unit.property');
        (new EloquentCollection($places->whereInstanceOf(Unit::class)->all()))->loadMissing('property');

        $this->managerIds += $this->resolver->resolveLeasables($places);
        $this->loadConfigs(array_values(array_unique(array_filter($this->managerIds))));
    }

    private function configFor(Property|Unit|Room $place): array
    {
        $key = $this->key($place);
        if (!array_key_exists($key, $this->managerIds)) {
            $this->prime([$place]);
        }
        $managerId = $this->managerIds[$key] ?? null;

        return $managerId ? ($this->configs[$managerId] ?? self::normalize(null)) : self::normalize(null);
    }

    private function loadConfigs(array $managerIds): void
    {
        $missing = array_values(array_diff($managerIds, array_keys($this->configs)));
        if (!$missing) {
            return;
        }

        $stored = Setting::whereIn('user_id', $missing)->where('key', self::SETTING_KEY)->get()->keyBy('user_id');
        foreach ($missing as $id) {
            $setting = $stored->get($id);
            $this->configs[$id] = self::normalize($setting && $setting->is_active ? $setting->value : null);
        }
    }

    private function key(Property|Unit|Room $place): string
    {
        return $place::class.':'.$place->getKey();
    }
}
