<?php

namespace App\Enums;

/** What an advert in the family market is about. */
enum Trade: string
{
    case Food = 'food';
    case Clothes = 'clothes';
    case Farming = 'farming';
    case Building = 'building';
    case Home = 'home';
    case Phones = 'phones';
    case Transport = 'transport';
    case Teaching = 'teaching';
    case Health = 'health';
    case Beauty = 'beauty';
    case Office = 'office';
    case Events = 'events';
    case Other = 'other';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Food => __('Food and drinks', [], $locale),
            self::Clothes => __('Clothes and tailoring', [], $locale),
            self::Farming => __('Farming and animals', [], $locale),
            self::Building => __('Building and repairs', [], $locale),
            self::Home => __('For the home', [], $locale),
            self::Phones => __('Phones and computers', [], $locale),
            self::Transport => __('Transport and travel', [], $locale),
            self::Teaching => __('Teaching and training', [], $locale),
            self::Health => __('Health', [], $locale),
            self::Beauty => __('Beauty and perfume', [], $locale),
            self::Office => __('Office, money and law', [], $locale),
            self::Events => __('Weddings and events', [], $locale),
            self::Other => __('Something else', [], $locale),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $trade) => [$trade->value => $trade->label()])->all();
    }
}
