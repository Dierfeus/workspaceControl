<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Пропускает пользователя, только если его роль есть в списке: ->middleware('role:engineer,technician') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        if (! in_array($request->user()->role->code, $roles)) {
            abort(403, 'Недостаточно прав.');
        }

        return $next($request);
    }
}
