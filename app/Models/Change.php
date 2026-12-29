<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class Change extends Model
{
    public const UPDATED_AT = null;

    /** Set while an import or an approved correction runs, so each row says why it changed. */
    public static ?string $reason = null;

    protected $table = 'change_log';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The change log cannot be edited.'));
        static::deleting(fn () => throw new LogicException('The change log cannot be deleted.'));
    }

    public static function because(string $reason, callable $work): mixed
    {
        $before = self::$reason;
        self::$reason = $reason;

        try {
            return $work();
        } finally {
            self::$reason = $before;
        }
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
