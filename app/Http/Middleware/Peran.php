<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Peran
{
    public function handle(Request $r, Closure $next, string ...$peran)
    {
        abort_unless($r->user()?->has(...$peran), 403);

        return $next($r);
    }
}
