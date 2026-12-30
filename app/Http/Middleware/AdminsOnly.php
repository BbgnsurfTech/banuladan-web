<?php

namespace App\Http\Middleware;

use App\Support\Upkeep;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

class AdminsOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);
        // Many shared hosts have no scheduled tasks set up. An administrator's visit then does the same work, after the page is sent.
        if ($request->isMethod('get')) {
            defer(fn () => Upkeep::run(), 'upkeep');
        }

        return $next($request);
    }
}
