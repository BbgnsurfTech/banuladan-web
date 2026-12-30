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

/** Pictures of members, and of what they sell. They stay in private storage, and are only sent to those who may see them. */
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

    public static function keep(User $user, UploadedFile $file): void
    {
        $name = self::store($file, self::SIZE, square: true);
        $old = $user->profile?->picture;
        Profile::updateOrCreate(['user_id' => $user->id], ['picture' => $name]);
        self::erase($old);
    }

    /** Draws the picture again, which also removes the place and time that phones write into a photo. Returns the name of the new file. */
    public static function store(UploadedFile $file, int $size, bool $square = false): string
    {
        if (! function_exists('imagecreatefromstring')) {
            throw new RuntimeException(__('Pictures cannot be saved yet, because PHP has no "gd" extension. An administrator can switch it on in cPanel, Select PHP Version, Extensions.'));
        }
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $image) {
            throw new RuntimeException(__('This picture could not be used. Try another one.'));
        }
        [$wide, $high] = [imagesx($image), imagesy($image)];
        if ($square) {
            [$fromWide, $fromHigh] = array_fill(0, 2, min($wide, $high));
            [$toWide, $toHigh] = [$size, $size];
        } else {
            [$fromWide, $fromHigh] = [$wide, $high];
            $part = min(1, $size / max($wide, $high));
            [$toWide, $toHigh] = [max(1, (int) round($wide * $part)), max(1, (int) round($high * $part))];
        }
        $drawn = imagecreatetruecolor($toWide, $toHigh);
        imagefill($drawn, 0, 0, imagecolorallocate($drawn, 255, 255, 255));
        imagecopyresampled($drawn, $image, 0, 0, intdiv($wide - $fromWide, 2), intdiv($high - $fromHigh, 2), $toWide, $toHigh, $fromWide, $fromHigh);

        $name = Str::lower(Str::random(40)).'.jpg';
        File::ensureDirectoryExists(dirname(self::path($name)), 0700);
        if (! imagejpeg($drawn, self::path($name), 85)) {
            throw new RuntimeException(__('This picture could not be used. Try another one.'));
        }

        return $name;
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
