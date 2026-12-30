<?php

namespace App\Http\Controllers;

use App\Support\Backup;
use App\Support\Updates;
use Illuminate\Http\Request;
use Throwable;

class AdminController extends Controller
{
    /** A backup holds the whole family, so an open computer is not enough to take one away. */
    public function download(Request $request, string $name)
    {
        $request->validate(['password' => 'required|current_password']);

        return response()->download(Backup::path($name), headers: ['Cache-Control' => 'no-store']);
    }

    /**
     * This page was started by the old code, and the new code is on the disk when it ends.
     * So it saves the session first, and answers without Laravel.
     */
    public function install(Request $request)
    {
        $to = route('admin.updates');
        $url = $request->getSchemeAndHttpHost();
        $request->session()->save();

        try {
            Updates::install($url);
        } catch (Throwable $e) {
            report($e);

            return redirect($to)->with('problem', $e->getMessage());
        }
        if (app()->runningUnitTests()) {
            return redirect($to);
        }
        header('Location: '.$to, true, 303);
        exit;
    }

    public function finish(Request $request)
    {
        $version = Updates::finish((string) $request->header('X-Update-Token'));

        return response($version ?? '', $version ? 200 : 403)->header('Content-Type', 'text/plain');
    }
}
