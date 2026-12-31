<?php

namespace App\Support;

use App\Models\Recording;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The sound files of the voice recordings, in private storage. They arrive in small parts, because shared hosting refuses
 * large uploads and a phone may lose its connection. A part that did not arrive is sent again, and nothing else.
 */
class Voices
{
    /** Unfinished uploads are kept this long, for a draft. */
    private const DAYS = 30;

    private const UNFINISHED = 5;

    /** The kinds of sound that every browser of today plays, and the name of the file. */
    private const TYPES = ['audio/mpeg' => 'mp3', 'audio/mp4' => 'm4a', 'audio/ogg' => 'ogg', 'audio/webm' => 'webm', 'audio/wav' => 'wav', 'audio/flac' => 'flac', 'audio/aac' => 'aac'];

    public static function path(string $name): string
    {
        return storage_path('app/private/voices/'.basename($name));
    }

    /** An upload belongs to one login, so that nobody can finish or hear that of someone else. */
    public static function part(int $user, string $token): string
    {
        abort_unless(preg_match('/^[a-z0-9]{32}$/', $token), 404);

        return storage_path("app/private/voices/parts/$user-$token");
    }

    /**
     * Adds a piece at its place. When it was already there, it is written again.
     *
     * @return int how much of the recording is on the site now. The browser goes on from there
     */
    public static function add(int $user, string $token, int $at, string $piece): int
    {
        $file = self::part($user, $token);
        File::ensureDirectoryExists(dirname($file), 0700);
        clearstatcache(true, $file);
        $have = is_file($file) ? filesize($file) : 0;
        if ($at > $have) {
            return $have;
        }
        if ($at === 0 && ! self::typeOf($piece)) {
            throw new RuntimeException(__('This is not a sound file that the site can play. Use mp3, m4a, ogg, opus, wav or webm.'));
        }
        if ($at + strlen($piece) > self::largest()) {
            throw new RuntimeException(__('This recording is too large. One recording can have up to :size MB.', ['size' => (int) config('family.voices_size')]));
        }
        if (self::used() + strlen($piece) > (int) config('family.voices_space') * 1048576) {
            throw new RuntimeException(__('The space for recordings is full. Please tell an administrator.'));
        }
        $have || self::dropOld($user);

        $out = fopen($file, 'c');
        flock($out, LOCK_EX);
        ftruncate($out, $at);
        fseek($out, $at);
        $written = fwrite($out, $piece);
        fclose($out);
        if ($written !== strlen($piece)) {
            throw new RuntimeException(__('The recording could not be saved. The disk may be full.'));
        }

        return $at + $written;
    }

    public static function has(int $user, string $token): bool
    {
        return preg_match('/^[a-z0-9]{32}$/', $token) && is_file(self::part($user, $token));
    }

    /** Gives a finished upload its place. @return array{file: string, type: string, size: int} */
    public static function keep(int $user, string $token): array
    {
        $part = self::part($user, $token);
        $type = is_file($part) ? self::typeOf((string) file_get_contents($part, length: 64)) : null;
        if (! $type) {
            throw new RuntimeException(__('The recording did not arrive. Please choose it again.'));
        }
        $name = Str::lower(Str::random(40)).'.'.self::TYPES[$type];
        $size = filesize($part);
        if (! rename($part, self::path($name))) {
            throw new RuntimeException(__('The recording could not be saved. The disk may be full.'));
        }

        return ['file' => $name, 'type' => $type, 'size' => $size];
    }

    public static function forget(int $user, string $token): void
    {
        self::has($user, $token) && File::delete(self::part($user, $token));
    }

    public static function erase(?string $name): void
    {
        if ($name) {
            File::delete(self::path($name));
        }
    }

    /** What kind of sound it is, by how the file begins. Its name and what the browser says prove nothing. */
    public static function typeOf(string $start): ?string
    {
        return match (true) {
            str_starts_with($start, 'ID3') => 'audio/mpeg',
            substr($start, 4, 4) === 'ftyp' && ! in_array(substr($start, 8, 3), ['hei', 'avi', 'mif'], true) => 'audio/mp4',
            str_starts_with($start, 'OggS') => 'audio/ogg',
            str_starts_with($start, "\x1A\x45\xDF\xA3") => 'audio/webm',
            str_starts_with($start, 'RIFF') && substr($start, 8, 4) === 'WAVE' => 'audio/wav',
            str_starts_with($start, 'fLaC') => 'audio/flac',
            strlen($start) > 1 && $start[0] === "\xFF" && (ord($start[1]) & 0xF6) === 0xF0 => 'audio/aac',
            strlen($start) > 1 && $start[0] === "\xFF" && (ord($start[1]) & 0xE0) === 0xE0 => 'audio/mpeg',
            default => null,
        };
    }

    /** In bytes. */
    public static function largest(): int
    {
        return (int) config('family.voices_size') * 1048576;
    }

    /** What all recordings take, also those that are still on their way. In bytes. */
    public static function used(): int
    {
        clearstatcache();

        return (int) Recording::sum('size') + array_sum(array_map(filesize(...), glob(storage_path('app/private/voices/parts/*')) ?: []));
    }

    /** Someone who starts again and again leaves only their last few uploads behind. */
    private static function dropOld(int $user): void
    {
        $files = glob(storage_path("app/private/voices/parts/$user-*")) ?: [];
        usort($files, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));
        File::delete(array_slice($files, self::UNFINISHED - 1));
    }

    public static function tidy(): void
    {
        foreach (glob(storage_path('app/private/voices/parts/*')) ?: [] as $file) {
            filemtime($file) < now()->subDays(self::DAYS)->getTimestamp() && File::delete($file);
        }
    }
}
