<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Signed-in users with at least one handbook book for their side (see HandbookService::booksFor). */
class EnsureHandbookReader
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && Gate::forUser($request->user())->allows('read-handbook')) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'You have no permission.'], 403)
            : response()->view('errors.403', [], 403);
    }
}
