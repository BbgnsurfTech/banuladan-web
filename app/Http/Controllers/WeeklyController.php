<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The link at the end of the weekly email. It works without signing in, but only with its signature. */
class WeeklyController extends Controller
{
    /** Only asks. Programs that check emails open every link, and must not switch anything off. */
    public function ask(Request $request, User $user): View
    {
        app()->setLocale($user->locale ?? app()->getLocale());

        return view('auth.weekly', ['address' => $request->fullUrl(), 'off' => ! $user->weekly_email]);
    }

    /** Also pressed by the mail program itself, with its own button. */
    public function stop(Request $request, User $user): View
    {
        $user->forceFill(['weekly_email' => false])->save();

        return $this->ask($request, $user);
    }
}
