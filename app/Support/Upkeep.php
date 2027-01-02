<?php

namespace App\Support;

use App\Enums\Note;
use App\Enums\Role;
use App\Models\Draft;
use App\Models\Guidance;
use App\Models\PrivacyRequest;
use App\Models\Talk;
use App\Models\User;
use App\Notifications\FamilyMail;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** What the site does by itself: the automatic backup, and one look a day for a new version. */
class Upkeep
{
    public static function run(): void
    {
        // Before the pause of a quarter of an hour: what could not be sent at once should not wait that long.
        rescue(fn () => Push::remind());
        rescue(fn () => Push::send(20));
        if (! Cache::add('upkeep', true, 900)) {
            return;
        }

        try {
            Backup::whenDue();
        } catch (Throwable $e) {
            report($e);
            if (config('family.notify.backup_failed') && Cache::add('upkeep.told.backup', true, 86400 * 3)) {
                self::tell(fn () => ['subject' => __('The automatic backup failed'), 'lines' => [__('The family record could not be copied. Please open the backup page and try by hand.')], 'button' => __('Open the backups'), 'url' => route('admin.backups')], fn () => __('The automatic backup failed'));
            }
        }

        rescue(fn () => Weekly::send());
        Voices::tidy();
        Pictures::tidy();
        PrivacyRequest::where('status', 'done')->where('updated_at', '<', now()->subMonths(PrivacyRequest::MONTHS))->delete();
        Guidance::whereIn('status', ['declined', 'ended'])->where('updated_at', '<', now()->subMonths(Guidance::MONTHS))->delete();
        Talk::tidy();
        Draft::where('updated_at', '<', now()->subDays(Draft::DAYS))->delete();

        if (Updates::installed()['build'] && Updates::checkedLongAgo() && Cache::add('upkeep.asked', true, 21600)) {
            rescue(fn () => Updates::check(), report: false);
            $new = Updates::available();
            if ($new && config('family.notify.update') && Cache::add('upkeep.told.'.$new['version'], true, 86400 * 60)) {
                self::tell(fn () => ['subject' => __('A new version of the site is ready'), 'lines' => [__('You can install it with one button. A backup is made first.')], 'button' => __('Open the updates'), 'url' => route('admin.updates')], fn () => __('A new version of the site is ready'));
            }
        }
    }

    private static function tell(callable $text, callable $phone): void
    {
        FamilyMail::deliver(User::whereNotNull('approved_at')->where('role', Role::Admin)->get(), $text(...), [Note::Work, $phone(...)]);
    }
}
