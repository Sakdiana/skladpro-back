<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

/**
 * Если API_AUTH_REQUIRED=true — все маршруты API требуют токен Sanctum (Authorization: Bearer …).
 * Иначе (по умолчанию) API открыт: фронтенд пока не имеет страницы входа,
 * а токен, если передан, всё равно распознаётся ($request->user('sanctum')).
 */
class OptionalAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (config('skladpro.auth_required') && ! $request->user('sanctum')) {
            throw new AuthenticationException('Требуется авторизация');
        }

        return $next($request);
    }
}
