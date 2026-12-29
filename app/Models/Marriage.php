<?php

namespace App\Models;

use App\Enums\Confidence;
use App\Models\Concerns\KeepsHistory;
use Illuminate\Database\Eloquent\Model;

class Marriage extends Model
{
    use KeepsHistory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['confidence' => Confidence::class];
    }

    /** Finds or records a couple, whichever way round they are given. */
    public static function between(Person $a, Person $b, array $values = []): self
    {
        return self::firstOrCreate([
            'first_person_id' => min($a->id, $b->id),
            'second_person_id' => max($a->id, $b->id),
        ], $values);
    }
}
