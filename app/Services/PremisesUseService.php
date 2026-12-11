<?php

namespace App\Services;

use App\Models\{DocumentTemplate, Room, Unit, User};
use App\Traits\RoleBasedDataTrait;

/**
 * "Use of Premises" (Settings > Lease > Agreement Fields).
 * The account picks the unit floors and unit types that use it, for example floor G for shop lots.
 * A place uses it when its unit matches every list that has a choice (an empty list means any).
 * Nothing chosen in either list = turned off for every place.
 * Agreement templates that print the premises_use variable are offered, and the field is shown,
 * only for places that use it. Rooms follow their unit; whole properties never use it.
 */
class PremisesUseService
{
    use RoleBasedDataTrait;

    public const KEY = 'lease_agreement_config';
    public const VARIABLE = 'premises_use';

    public function __construct(
        private SettingService $settings,
        private DocumentTemplateService $templates,
    ) {}

    /** @return array{floors: string[], unit_types: string[]} */
    public function rule(User|string|null $user = null): array
    {
        return self::normalize(data_get($this->settings->getEffectiveSettings($user), self::KEY.'.value'));
    }

    /** @return array{floors: string[], unit_types: string[]} */
    public static function normalize(mixed $value): array
    {
        $clean = fn ($list, bool $upper) => collect(is_array($list) ? $list : [])
            ->filter(fn ($item) => is_scalar($item))
            ->map(fn ($item) => trim((string) $item))
            ->filter(fn ($item) => $item !== '')
            ->map(fn ($item) => $upper ? mb_strtoupper($item) : $item)
            ->unique()->values()->all();

        return [
            'floors' => $clean(data_get($value, 'premises_use_floors'), true),
            'unit_types' => $clean(data_get($value, 'premises_use_unit_types'), false),
        ];
    }

    public static function enabled(array $rule): bool
    {
        return !empty($rule['floors']) || !empty($rule['unit_types']);
    }

    public static function placeMatches(mixed $place, array $rule): bool
    {
        $unit = match (true) {
            $place instanceof Unit => $place,
            $place instanceof Room => $place->unit,
            default => null,
        };
        if (!$unit || !self::enabled($rule)) {
            return false;
        }

        $floorMatches = empty($rule['floors']) || in_array(mb_strtoupper(trim((string) $unit->floor)), $rule['floors'], true);
        $typeMatches = empty($rule['unit_types']) || in_array(trim((string) $unit->type), $rule['unit_types'], true);

        return $floorMatches && $typeMatches;
    }

    public function templateUsesIt(?DocumentTemplate $template): bool
    {
        return $template !== null
            && in_array(self::VARIABLE, $this->templates->extractVariableNames((string) $template->html_template), true);
    }

    /** Floors and unit types of the account's units, for the setting's select boxes. */
    public function options(): array
    {
        $units = $this->getAuthorizedUnits();
        $distinct = fn (string $column) => (clone $units)->whereNotNull($column)->distinct()->pluck($column)
            ->map(fn ($value) => trim((string) $value))->filter(fn ($value) => $value !== '');

        return [
            'floors' => $distinct('floor')->map(fn ($floor) => mb_strtoupper($floor))->unique()->sort(SORT_NATURAL)->values()->all(),
            'unit_types' => $distinct('type')->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all(),
        ];
    }
}
