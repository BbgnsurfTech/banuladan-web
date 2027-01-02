<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A phone or browser on which a member wants notifications. Whoever knows its address and keys could write to it, so both are encrypted. */
class Device extends Model
{
    /** Remembers in the browser which of the devices it is. */
    public const COOKIE = 'phone_notes';

    /** A member who has more gets them on the newest ones. */
    public const MOST = 10;

    protected $guarded = [];

    protected $hidden = ['address', 'keys'];

    protected function casts(): array
    {
        return ['address' => 'encrypted', 'keys' => 'encrypted:array', 'news_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The one that this request comes from, if this member switched it on. */
    public static function here(?User $user): ?self
    {
        $id = request()->cookie(self::COOKIE);

        return $user && is_numeric($id) ? self::where('user_id', $user->id)->find((int) $id) : null;
    }
}
