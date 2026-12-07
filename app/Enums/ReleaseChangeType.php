<?php

namespace App\Enums;

/** Kind of change listed in a What's New release. */
enum ReleaseChangeType: string
{
    case NEW = 'new';
    case IMPROVED = 'improved';
    case UI = 'ui';
    case FIXED = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'New',
            self::IMPROVED => 'Improved',
            self::UI => 'Design change',
            self::FIXED => 'Fixed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NEW => 'bg-green-100 text-green-800',
            self::IMPROVED => 'bg-blue-100 text-blue-800',
            self::UI => 'bg-purple-100 text-purple-800',
            self::FIXED => 'bg-amber-100 text-amber-800',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
