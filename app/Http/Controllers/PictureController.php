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
    public function __invoke(Request $request, string $name, ?int $size = null)
    {
        $seen = $this->ofProfile($request->user(), $name) || (config('family.market') && $this->ofMarket($request->user(), $name))
            || (config('family.news') && Post::where('picture', $name)->first()?->seenBy($request->user()));
        abort_unless($seen && is_file(Pictures::path($name)), 404);

        // A new picture always has a new name, so a small copy never changes and the browser of this viewer may keep it. Who may see it
        // is decided again for every page, which leaves the address out for others, and signing out empties what the browser kept.
        $file = $size ? Pictures::small($name, $size) : Pictures::path($name);
        $keep = $file === Pictures::path($name) ? 'private, max-age=600' : 'private, max-age=604800, immutable';
        $answer = response()->file($file, ['Content-Type' => str_ends_with($file, '.webp') ? 'image/webp' : 'image/jpeg', 'Cache-Control' => $keep, 'X-Content-Type-Options' => 'nosniff']);
        // Laravel marks every file as public unless it is told here, and then a server in between could keep it for everybody.
        $answer->setPrivate()->setEtag(md5(basename($file)))->isNotModified($request);

        return $answer;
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
