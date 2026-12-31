<?php

namespace App\Enums;

/** What someone's work, education or skill is about. The same list for all three, so that they are found together. */
enum Field: string
{
    case Health = 'health';
    case Teaching = 'teaching';
    case Religion = 'religion';
    case Building = 'building';
    case Computers = 'computers';
    case Business = 'business';
    case Money = 'money';
    case Law = 'law';
    case Government = 'government';
    case Security = 'security';
    case Farming = 'farming';
    case Science = 'science';
    case Media = 'media';
    case Languages = 'languages';
    case Crafts = 'crafts';
    case Food = 'food';
    case Transport = 'transport';
    case Community = 'community';
    case Other = 'other';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Health => __('Health and medicine', [], $locale),
            self::Teaching => __('Teaching and education', [], $locale),
            self::Religion => __('Islamic knowledge', [], $locale),
            self::Building => __('Engineering and building', [], $locale),
            self::Computers => __('Computers and technology', [], $locale),
            self::Business => __('Business and trade', [], $locale),
            self::Money => __('Banking and accounts', [], $locale),
            self::Law => __('Law', [], $locale),
            self::Government => __('Government and public service', [], $locale),
            self::Security => __('Police, army and security', [], $locale),
            self::Farming => __('Farming and animals', [], $locale),
            self::Science => __('Science and research', [], $locale),
            self::Media => __('News, design and art', [], $locale),
            self::Languages => __('Languages and writing', [], $locale),
            self::Crafts => __('Crafts and repairs', [], $locale),
            self::Food => __('Food and hospitality', [], $locale),
            self::Transport => __('Transport and travel', [], $locale),
            self::Community => __('Community and aid work', [], $locale),
            self::Other => __('Something else', [], $locale),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $field) => [$field->value => $field->label()])->all();
    }
}
