<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Profile;
use App\Models\Shop;
use App\Models\User;
use App\Support\Pictures;
use Illuminate\Http\Request;

class PictureController extends Controller
{
    /** Someone who may not see it gets the same answer as for a picture that does not exist. */
    public function __invoke(Request $request, string $name)
    {
        $seen = $this->ofProfile($request->user(), $name) || (config('family.market') && $this->ofMarket($request->user(), $name))
            || (config('family.news') && Post::where('picture', $name)->first()?->seenBy($request->user()));
        abort_unless($seen && is_file(Pictures::path($name)), 404);

        return response()->file(Pictures::path($name), ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=600', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function ofProfile(User $viewer, string $name): bool
    {
        $profile = Profile::with('user.person')->where('picture', $name)->first();

        return $profile && ($profile->user_id === $viewer->id || ! $profile->user->person?->concealed()) && $profile->shows('picture', $viewer);
    }

    private function ofMarket(User $viewer, string $name): bool
    {
        $shop = Shop::with('user.person')->where('picture', $name)->orWhereHas('wares', fn ($q) => $q->where('picture', $name))->first();

        return (bool) $shop?->seenBy($viewer);
    }
}
