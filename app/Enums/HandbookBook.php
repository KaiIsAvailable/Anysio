<?php

namespace App\Enums;

enum HandbookBook: string
{
    case STAFF = 'staff';
    case MANAGEMENT = 'management';
    case TENANT = 'tenant';
    case OWNER = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::STAFF => 'Staff Manual',
            self::MANAGEMENT => 'Management Guide',
            self::TENANT => 'Tenant Guide',
            self::OWNER => 'Owner Guide',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::STAFF => 'Step-by-step tasks for everyday work in Anysio.',
            self::MANAGEMENT => 'How each module works and how the modules connect.',
            self::TENANT => 'How to use your tenant portal: your lease, your invoices and asking for help.',
            self::OWNER => 'How to use your owner portal: your places, your tenants and the invoices you pay.',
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
