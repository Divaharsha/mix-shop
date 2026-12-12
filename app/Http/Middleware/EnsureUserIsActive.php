<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Blocks accounts an admin has deactivated, even with a still-valid token. */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->is_active) {
            $user->currentAccessToken()?->delete();
            abort(Response::HTTP_FORBIDDEN, __('messages.auth.inactive'));
        }

        return $next($request);
    }
}
