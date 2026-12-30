<?php

namespace App\Support;

use Illuminate\Support\Str;
use libphonenumber\CountryCodeToRegionCodeMap;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * Phone numbers of any country. They are kept with the country code, such as "+234 800 000 0000".
 * Numbers that were saved without one belong to the country of the site settings.
 */
class Phone
{
    /** The number, if it exists in the numbering plan of its country. A number that starts with + brings its own country. */
    public static function read(?string $number, ?string $region = null): ?PhoneNumber
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            $phone = $util->parse(preg_replace('/^\s*00/', '+', (string) $number), $region ?? self::home());
        } catch (NumberParseException) {
            return null;
        }

        return $util->isValidNumber($phone) ? $phone->clearExtension() : null;
    }

    public static function full(PhoneNumber $phone): string
    {
        return PhoneNumberUtil::getInstance()->format($phone, PhoneNumberFormat::INTERNATIONAL);
    }

    /** A saved number as people read it. One that is not right stays as it was written. */
    public static function show(string $number): string
    {
        return ($phone = self::read($number)) ? self::full($phone) : $number;
    }

    /**
     * A saved number in two parts for a form: the country, and the number as it is dialled there.
     *
     * @return array{string, string}
     */
    public static function split(?string $number): array
    {
        $phone = self::read($number);
        $region = $phone ? PhoneNumberUtil::getInstance()->getRegionCodeForNumber($phone) : null;

        return match (true) {
            ! $phone => [self::home(), (string) $number],
            ! isset(self::codes()[$region]) => [self::home(), self::full($phone)],
            default => [$region, PhoneNumberUtil::getInstance()->format($phone, PhoneNumberFormat::NATIONAL)],
        };
    }

    /** A number as it is dialled from any country, without the plus sign. */
    public static function dial(string $number): string
    {
        if ($phone = self::read($number)) {
            return $phone->getCountryCode().PhoneNumberUtil::getInstance()->getNationalSignificantNumber($phone);
        }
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

    /** The country of the site settings, which forms start with. */
    public static function home(): string
    {
        return self::region((string) config('family.calling_code')) ?? 'NG';
    }

    /** The main country of a calling code. */
    public static function region(string $code): ?string
    {
        $region = PhoneNumberUtil::getInstance()->getRegionCodeForCountryCode((int) $code);

        return isset(self::codes()[$region]) ? $region : null;
    }

    /** @return array<string, int> the calling code of each country */
    public static function codes(): array
    {
        static $codes = null;
        if ($codes === null) {
            $codes = [];
            foreach (CountryCodeToRegionCodeMap::COUNTRY_CODE_TO_REGION_CODE_MAP as $code => $regions) {
                $codes += array_fill_keys($regions, $code);
            }
            unset($codes[PhoneNumberUtil::REGION_CODE_FOR_NON_GEO_ENTITY]);
        }

        return $codes;
    }

    /** @return array<string, string> every country with its code, in alphabetical order, the one of the site settings first */
    public static function countries(): array
    {
        $home = self::home();

        // The marks around the code keep the plus sign in its place on pages that run from right to left.
        return collect(self::codes())
            ->map(fn ($code, $region) => trans('countries.'.$region)." \u{2066}(+{$code})\u{2069}")
            ->sortBy(fn ($name, $region) => $region === $home ? '' : (app()->getLocale() === 'ha-Arab' ? $name : Str::ascii($name)), SORT_STRING | SORT_FLAG_CASE)
            ->all();
    }

    /** What to tell someone whose number is not right. */
    public static function wrong(string $region): string
    {
        $util = PhoneNumberUtil::getInstance();
        $example = $util->getExampleNumberForType($region, PhoneNumberType::MOBILE) ?? $util->getExampleNumber($region);

        return __('This is not a valid phone number for :country. Check the country and the digits. An example: :number', [
            'country' => trans('countries.'.$region),
            'number' => $example ? "\u{2066}".str_replace(' ', "\u{a0}", $util->format($example, PhoneNumberFormat::NATIONAL))."\u{2069}" : '',
        ]);
    }
}
