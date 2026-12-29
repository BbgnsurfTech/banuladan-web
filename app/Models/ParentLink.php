<?php

namespace App\Models;

use App\Enums\Confidence;
use App\Models\Concerns\KeepsHistory;
use Illuminate\Database\Eloquent\Model;

class ParentLink extends Model
{
    use KeepsHistory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['confidence' => Confidence::class];
    }
}
