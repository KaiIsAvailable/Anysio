<?php

namespace App\Http\Middleware;

use App\Services\HandbookService;
use Closure;
use Illuminate\Http\Request;

class EnsureHandbookReader
{
    public function __construct(private HandbookService $handbook) {}

    public function handle(Request $request, Closure $next)
    {
        if ($this->handbook->canRead($request->user())) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'You have no permission.'], 403)
            : response()->view('errors.403', [], 403);
    }
}
