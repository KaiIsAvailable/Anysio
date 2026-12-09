<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\AccountPermissionService;
use Spatie\Permission\PermissionRegistrar;

class SetPermissionTeamContext
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user) {
            // Permission lookups are cached per page load; start each request from the database.
            $user->forgetStaffManager();
            AccountPermissionService::forget($user);

            // Staff use their manager's team scope so they inherit the workspace roles; everyone else uses their own.
            $teamId = $user->staffManager()?->id ?? $user->id;
            app(PermissionRegistrar::class)->setPermissionsTeamId($teamId);
        }

        return $next($request);
    }
}
