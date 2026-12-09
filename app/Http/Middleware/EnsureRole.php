<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Использование: ->middleware(EnsureRole::class . ':engineer,technician') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(in_array(Access::role($request->user()), $roles, true), 403, 'Недостаточно прав.');

        return $next($request);
    }
}
