<?php

namespace App\Http\Middleware;

use App\Services\Uat\UatAuthService;
use Closure;

class EnsureUatTester
{
    public function handle($request, Closure $next)
    {
        $tester = app(UatAuthService::class)->testerFromRequest($request);
        if (! $tester) {
            return response()->json(['message' => 'Please sign in to the testing portal.'], 401);
        }
        $request->attributes->set('uat_tester', $tester);

        return $next($request);
    }
}
