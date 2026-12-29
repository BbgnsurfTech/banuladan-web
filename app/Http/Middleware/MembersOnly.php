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
        return $request->user()?->isMember() ? $next($request) : redirect()->route('waiting');
    }
}
