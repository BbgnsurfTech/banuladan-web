<?php

namespace App\Enums;

use App\Models\User;

/** The kinds of notifications on the phone. A member chooses among them. */
enum Note: string
{
    case News = 'news';
    case Reminder = 'reminder';
    case Mine = 'mine';
    case Work = 'work';

    public function label(): string
    {
        return match ($this) {
            self::News => __('Something new in Family life'),
            self::Reminder => __('A reminder the day before'),
            self::Mine => __('Answers and news about what I did here'),
            self::Work => __('Work that waits for me'),
        };
    }

    public function help(): string
    {
        return match ($this) {
            self::News => __('An announcement, a gathering or an old photograph that you may see.'),
            self::Reminder => __('Of a gathering or another day that you said you would come to.'),
            self::Mine => __('For example about your corrections, your adverts, your suggestions and guidance.'),
            self::Work => __('For example someone who asks to join, or a correction to look at.'),
        };
    }

    /** What this member can get at all. @return self[] */
    public static function for(User $user): array
    {
        return array_values(array_filter(self::cases(), fn (self $kind) => match ($kind) {
            self::News, self::Reminder => (bool) config('family.news'),
            self::Mine => true,
            self::Work => $user->decides(),
        }));
    }
}
