<?php

namespace App\Http\Middleware;

use App\Enums\AccountType;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountType
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $accountType): Response
    {
        $user = $request->user() ?? $request->user('staff');

        if (! $user) {
            if ($request->is('api/*') || $request->expectsJson()) {
                abort(401, 'Unauthenticated.');
            }

            abort(401);
        }

        $expected = AccountType::tryFrom($accountType);

        if (! $expected || $user->account_type !== $expected || ! $user->is_active) {
            abort(403, 'This action is unauthorized.');
        }

        return $next($request);
    }
}
