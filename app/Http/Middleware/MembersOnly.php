<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Someone who has signed in but whom no custodian has confirmed sees one page only. */
class MembersOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isMember()) {
            return redirect()->route('waiting');
        }

        return $request->user()->needsTwoStep() ? redirect()->route('two-step') : $next($request);
    }
}
