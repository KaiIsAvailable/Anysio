<?php

namespace App\Services\Strata;

use App\Models\Strata\StrataScheme;
use App\Models\User;
use Illuminate\Support\Facades\{Auth, Gate};

/** Resolves the managing account for strata pages and keeps every scheme inside its account. */
class StrataAccess
{
    public function manager(): User
    {
        $actor = Auth::user();
        abort_unless($actor && !in_array($actor->role, [User::ROLE_TENANT, User::ROLE_OWNER], true), 403);
        if (Gate::allows('super-admin')) return $actor;

        $manager = get_effective_user();
        abort_unless($manager && in_array($manager->role, [User::ROLE_OWNER_ADMIN, User::ROLE_AGENT_ADMIN], true), 403);

        return $manager;
    }

    public function scheme(StrataScheme $scheme): User
    {
        $manager = $this->manager();
        // 404 rather than 403 so other accounts' scheme ids are not confirmed to exist.
        abort_unless($manager->role === User::ROLE_ADMIN || $scheme->user_id === $manager->id, 404);

        return $manager;
    }
}
