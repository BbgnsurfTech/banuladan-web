<?php

namespace App\Models;

use App\Enums\Trade;
use App\Support\Pictures;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An advert in the family market. Buyer and seller deal with each other directly: nothing is ordered or paid on the site. */
class Shop extends Model
{
    public const PER_MEMBER = 5;

    public const WARES = 30;

    protected $guarded = [];

    protected $attributes = ['open' => true];

    protected function casts(): array
    {
        return ['trade' => Trade::class, 'open' => 'boolean', 'stopped_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saved(fn (Shop $shop) => $shop->refreshSearchText());
        static::deleting(function (Shop $shop) {
            $shop->wares()->pluck('picture')->push($shop->picture)->each(fn ($name) => Pictures::erase($name));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wares(): HasMany
    {
        return $this->hasMany(Ware::class)->orderBy('id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ShopQuestion::class)->orderBy('id');
    }

    /** What every member sees. An advert disappears while the access of its owner is switched off. */
    public function scopeShown(Builder $query): void
    {
        $query->where('open', true)->whereNull('stopped_at')->whereHas('user', fn (Builder $q) => $q->whereNotNull('approved_at'));
    }

    public function scopeSearch(Builder $query, string $text): void
    {
        foreach (array_filter(explode(' ', Text::fold($text))) as $word) {
            $query->where('search_text', 'like', '% '.addcslashes($word, '%_\\').'%');
        }
    }

    public function isShown(): bool
    {
        return $this->open && ! $this->stopped_at && $this->user->isMember();
    }

    public function belongsToViewer(User $viewer): bool
    {
        return $this->user_id === $viewer->id;
    }

    /** Custodians look after the adverts of their houses, elders and administrators after all of them. Nobody decides on their own. */
    public function caredForBy(User $viewer): bool
    {
        return ! $this->belongsToViewer($viewer) && ($this->user->person ? $viewer->caresFor($this->user->person) : $viewer->overseesAll());
    }

    public function seenBy(User $viewer): bool
    {
        return $this->isShown() || $this->belongsToViewer($viewer) || $this->caredForBy($viewer);
    }

    /** Opens WhatsApp with the first words written. The buyer sends the message. */
    public function whatsappLink(?Ware $ware = null): ?string
    {
        if (! $this->whatsapp) {
            return null;
        }
        $text = $ware
            ? __('Hello, I saw :ware (:shop) on the :family website.', ['ware' => $ware->name, 'shop' => $this->name, 'family' => config('family.name')])
            : __('Hello, I saw :shop on the :family website.', ['shop' => $this->name, 'family' => config('family.name')]);

        return 'https://wa.me/'.self::dial($this->whatsapp).'?text='.rawurlencode($text);
    }

    /** A number as it is dialled from any country, without the plus sign. */
    public static function dial(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number);
        $code = (string) config('family.calling_code');

        return match (true) {
            str_starts_with(trim($number), '+') => $digits,
            str_starts_with($digits, '00') => substr($digits, 2),
            str_starts_with($digits, '0') => $code.substr($digits, 1),
            strlen($digits) <= 10 => $code.$digits,
            default => $digits,
        };
    }

    public function refreshSearchText(): void
    {
        $words = [$this->name, $this->town, $this->about, ...array_map(fn ($locale) => $this->trade->label($locale), array_keys(config('family.locales')))];
        foreach ($this->wares()->get(['name', 'about']) as $ware) {
            array_push($words, $ware->name, $ware->about);
        }
        $this->newQuery()->whereKey($this->id)->toBase()->update(['search_text' => ' '.Text::fold(implode(' ', array_filter($words)))]);
    }
}
