<?php

namespace App\Enums;

/** What the support fund helped with. */
enum Aid: string
{
    case Health = 'health';
    case School = 'school';
    case Food = 'food';
    case Home = 'home';
    case Work = 'work';
    case Wedding = 'wedding';
    case Funeral = 'funeral';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Health => __('Hospital and medicine'),
            self::School => __('School fees'),
            self::Food => __('Food and daily needs'),
            self::Home => __('Rent and repairs'),
            self::Work => __('Starting work or a business'),
            self::Wedding => __('Wedding'),
            self::Funeral => __('Funeral'),
            self::Other => __('Something else'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $one) => [$one->value => $one->label()])->all();
    }
}
