<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InjectBearerFromCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken()) {
            return $next($request);
        }

        $cookieName = str_starts_with($request->path(), 'api/v1/admin')
            ? 'ovol_admin_token'
            : 'ovol_token';

        $token = $_COOKIE[$cookieName] ?? null;

        if ($token) {
            $request->headers->set('Authorization', 'Bearer ' . $token);
        }

        return $next($request);
    }
}
