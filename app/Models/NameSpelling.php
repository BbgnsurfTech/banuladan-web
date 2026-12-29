<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class NameSpelling extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['checked' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::forget());
        static::deleted(fn () => self::forget());
    }

    public static function forget(): void
    {
        Cache::forget('name-spellings');
        Cache::memo()->forget('name-spellings');
    }

    /** Writes a name in Ajami word by word. A word with no spelling yet stays in Latin letters. */
    public static function ajami(string $name): string
    {
        $words = Cache::memo()->rememberForever('name-spellings', fn () => self::pluck('ajami', 'word')->all());

        return preg_replace_callback("/[\p{Latin}'’`]+/u", function (array $match) use ($words) {
            return $words[self::key($match[0])] ?? $match[0];
        }, $name);
    }

    public static function key(string $word): string
    {
        return strtr(mb_strtolower(trim($word)), ['’' => "'", '`' => "'"]);
    }
}
