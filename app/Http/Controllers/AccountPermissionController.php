<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AccountPermissionController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('super-admin');

        return redirect()->route('admin.settings.index', ['tab' => 'permissions', 'account_id' => $request->query('account_id')]);
    }

    public function update(Request $request, User $user)
    {
        Gate::authorize('super-admin');
        abort_unless(in_array($user->role, [User::ROLE_AGENT_ADMIN, User::ROLE_OWNER_ADMIN], true), 404);

        $settingsUrl = route('admin.settings.index', ['tab' => 'permissions', 'account_id' => $user->id]);
        $allowed = app(AccountPermissionService::class)->delegatablePermissions($request->user());
        try {
            $data = $request->validateWithBag('accountPermissions', [
                'permissions' => ['sometimes', 'array'],
                'permissions.*' => ['required', 'string', 'distinct', Rule::in($allowed)],
            ]);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            if ($request->expectsJson()) throw $exception;
            return redirect($settingsUrl)->withErrors($exception->validator, 'accountPermissions')
                ->withInput($request->only('permissions'))->with('error', $exception->validator->errors()->first());
        }

        // This attribute is deliberately excluded from User::$fillable. Only this
        // system-admin endpoint may update it, independently of staff role grants.
        $user->forceFill(['account_permissions' => array_values($data['permissions'] ?? [])])->save();

        return redirect($settingsUrl)
            ->with('success', 'Permissions updated for '.$user->name.'.');
    }
}
