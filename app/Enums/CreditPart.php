<?php

namespace App\Enums;

/** What someone on the page Credits helped with, in the order of the page. */
enum CreditPart: string
{
    case Book = 'book';
    case Record = 'record';
    case Site = 'site';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Book => __('The family book'),
            self::Record => __('The family record'),
            self::Site => __('This website'),
            self::Other => __('Other help'),
        };
    }
}
