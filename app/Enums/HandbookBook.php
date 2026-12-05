<?php

namespace App\Enums;

enum HandbookBook: string
{
    case STAFF = 'staff';
    case MANAGEMENT = 'management';

    public function label(): string
    {
        return match ($this) {
            self::STAFF => 'Staff Manual',
            self::MANAGEMENT => 'Management Guide',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::STAFF => 'Step-by-step tasks for everyday work in Anysio.',
            self::MANAGEMENT => 'How each module works and how the modules connect.',
        };
    }

    /** Book order follows the case order. */
    public function position(): int
    {
        return array_search($this, self::cases(), true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $book) => [$book->value => $book->label()])->all();
    }
}
