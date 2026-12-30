<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Support\Pictures;
use Illuminate\Http\Request;

class PictureController extends Controller
{
    /** Someone who may not see it gets the same answer as for a picture that does not exist. */
    public function __invoke(Request $request, string $name)
    {
        $profile = Profile::with('user.person')->where('picture', $name)->first();
        $own = $profile?->user_id === $request->user()->id;
        abort_unless($profile && ($own || ! $profile->user->person?->concealed()) && $profile->shows('picture', $request->user()) && is_file(Pictures::path($name)), 404);

        return response()->file(Pictures::path($name), ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=600', 'X-Content-Type-Options' => 'nosniff']);
    }
}
