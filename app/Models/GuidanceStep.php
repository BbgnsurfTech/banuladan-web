<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Something that the two agreed to do. Either of them can add it and tick it. */
class GuidanceStep extends Model
{
    protected $guarded = [];

    protected $attributes = ['done_at' => null];

    protected function casts(): array
    {
        return ['done_at' => 'datetime'];
    }
}
