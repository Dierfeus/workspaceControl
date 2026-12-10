<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Пропускает только пользователей с нужной ролью: ->middleware(EnsureRole::class . ':engineer,technician') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        abort_unless($request->user()?->hasRole(...$roles), 403, 'Недостаточно прав.');

        return $next($request);
    }
}
