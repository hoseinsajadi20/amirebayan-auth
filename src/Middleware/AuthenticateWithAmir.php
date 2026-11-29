<?php

namespace AmirBayan\Auth\Middleware;

use AmirBayan\Auth\Exceptions\CentralApiException;
use AmirBayan\Auth\Exceptions\InvalidTokenException;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class AuthenticateWithAmir
{
    public function handle(Request $request, Closure $next): mixed
    {
        $guard = Auth::guard('amir');
        try {
            $user = $guard->user();
        } catch (InvalidTokenException) {
            $user = null;
        } catch (CentralApiException) {
            return response()->json(['message' => 'Authentication service unavailable.'], 503);
        }

        if (!$user) return response()->json(['message' => 'Unauthenticated.'], 401);

        Auth::shouldUse('amir');
        return $next($request);
    }
}
