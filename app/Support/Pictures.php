<?php

namespace App\Support;

use App\Enums\Audience;
use App\Models\Person;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/** Pictures of members. They stay in private storage, and are only sent to those the member chose. */
class Pictures
{
    public const SIZE = 512;

    /** @var array<int, string>|null the pictures this viewer may see, by the id of the person */
    private ?array $seen = null;

    public static function path(string $name): string
    {
        return storage_path('app/private/pictures/'.basename($name));
    }

    /** The address of someone's picture, or nothing when there is none for this viewer. One query, however long the list of names is. */
    public function of(Person $person): ?string
    {
        $viewer = auth()->user();
        if (! $viewer?->isMember() || $person->concealed()) {
            return null;
        }
        $this->seen ??= Profile::with('user')->whereNotNull('picture')->get()
            ->filter(fn (Profile $profile) => $profile->user->person_id && $profile->audience('picture') !== Audience::OnlyMe || $profile->user_id === $viewer->id)
            ->filter(fn (Profile $profile) => $profile->shows('picture', $viewer))
            ->mapWithKeys(fn (Profile $profile) => [(int) $profile->user->person_id => $profile->picture])->all();

        return isset($this->seen[$person->id]) ? route('picture', $this->seen[$person->id]) : null;
    }

    /** Draws the picture again as a square, which also removes the place and time that phones write into a photo. */
    public static function keep(User $user, UploadedFile $file): void
    {
        if (! function_exists('imagecreatefromstring')) {
            throw new RuntimeException(__('Pictures cannot be saved yet, because PHP has no "gd" extension. An administrator can switch it on in cPanel, Select PHP Version, Extensions.'));
        }
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $image) {
            throw new RuntimeException(__('This picture could not be used. Try another one.'));
        }
        $side = min(imagesx($image), imagesy($image));
        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($square, 0, 0, imagecolorallocate($square, 255, 255, 255));
        imagecopyresampled($square, $image, 0, 0, intdiv(imagesx($image) - $side, 2), intdiv(imagesy($image) - $side, 2), self::SIZE, self::SIZE, $side, $side);

        $name = Str::lower(Str::random(40)).'.jpg';
        File::ensureDirectoryExists(dirname(self::path($name)), 0700);
        if (! imagejpeg($square, self::path($name), 85)) {
            throw new RuntimeException(__('This picture could not be used. Try another one.'));
        }
        $old = $user->profile?->picture;
        Profile::updateOrCreate(['user_id' => $user->id], ['picture' => $name]);
        self::erase($old);
    }

    public static function remove(User $user): void
    {
        $old = $user->profile?->picture;
        $user->profile?->update(['picture' => null]);
        self::erase($old);
    }

    public static function erase(?string $name): void
    {
        if ($name) {
            File::delete(self::path($name));
        }
    }
}
