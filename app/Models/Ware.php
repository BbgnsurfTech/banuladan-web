<?php

namespace App\Models;

use App\Support\Pictures;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One product or service in an advert. */
class Ware extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn (Ware $ware) => $ware->shop->refreshSearchText());
        static::deleted(function (Ware $ware) {
            Pictures::erase($ware->picture);
            $ware->shop->refreshSearchText();
        });
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
