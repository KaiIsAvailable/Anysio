<?php

namespace App\Enums;

/** Who a What's New change is shown to. Each case maps to a boolean column on release_changes. */
enum ReleaseAudience: string
{
    case ADMIN = 'admin';
    case STAFF = 'staff';
    case TENANT = 'tenant';
    case OWNER = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'System Admin',
            self::STAFF => 'Management User', // agent and owner admins, and their staff
            self::TENANT => 'Tenant',
            self::OWNER => 'Owner',
        };
    }

    public function column(): string
    {
        return match ($this) {
            self::ADMIN => 'for_admins',
            self::STAFF => 'for_staff',
            self::TENANT => 'for_tenants',
            self::OWNER => 'for_owners',
        };
    }

    /** Readers follow the same portal split as the handbook: each side sees only its own notes. */
    public static function fromBook(HandbookBook $book): self
    {
        return match ($book) {
            HandbookBook::STAFF, HandbookBook::MANAGEMENT => self::STAFF,
            HandbookBook::TENANT => self::TENANT,
            HandbookBook::OWNER => self::OWNER,
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $audience) => [$audience->value => $audience->label()])->all();
    }
}
