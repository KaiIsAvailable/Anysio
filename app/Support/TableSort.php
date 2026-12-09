<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sorts a list by a "{field}_{asc|desc}" query value (for example "tenant_asc").
 *
 * Only fields listed in $columns can be sorted, so the value from the URL can never
 * reach the database as a column name. Each column may be a column name, a subquery,
 * or a Closure(Builder $query, string $direction). The primary key is always added
 * as a tie-breaker so rows never repeat or go missing between pages.
 */
final class TableSort
{
    public const DIRECTIONS = ['asc', 'desc'];

    /** @return array{0: string, 1: string}|null [field, direction] when the value names an allowed field. */
    public static function parse(?string $value, array $fields): ?array
    {
        if (! $value || ! str_contains($value, '_')) {
            return null;
        }

        $field = substr($value, 0, strrpos($value, '_'));
        $direction = substr($value, strrpos($value, '_') + 1);

        return in_array($field, $fields, true) && in_array($direction, self::DIRECTIONS, true)
            ? [$field, $direction]
            : null;
    }

    /**
     * @param  array<string, string|Closure|\Illuminate\Contracts\Database\Query\Builder|Builder>  $columns
     * @param  Closure(Builder): mixed  $default  Order used when no valid sort is requested.
     */
    public static function apply(Builder $query, ?string $value, array $columns, Closure $default): Builder
    {
        $sort = self::parse($value, array_keys($columns));

        if ($sort === null) {
            $default($query);

            return $query;
        }

        [$field, $direction] = $sort;
        $column = $columns[$field];

        $column instanceof Closure
            ? $column($query, $direction)
            : $query->orderBy($column, $direction);

        return $query->orderBy($query->getModel()->getQualifiedKeyName(), $direction);
    }
}
