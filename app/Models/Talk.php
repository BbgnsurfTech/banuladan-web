<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A conversation of one member with the AI helper. It is private: not even an administrator sees it on the site. */
class Talk extends Model
{
    protected $guarded = [];

    public function turns(): HasMany
    {
        return $this->hasMany(TalkTurn::class)->orderBy('id');
    }

    /** Whether conversations are kept at all. An administrator chooses for how many days. */
    public static function kept(): bool
    {
        return (int) config('family.ask_keep') > 0;
    }

    public static function tidy(): void
    {
        self::where('updated_at', '<=', now()->subDays((int) config('family.ask_keep')))->delete();
    }
}
