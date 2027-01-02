<?php

namespace App\Support;

use App\Enums\Note;
use App\Models\Device;
use App\Models\Post;
use App\Models\User;
use Base64Url\Base64Url;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Traits\Localizable;
use Minishlink\WebPush\ContentEncoding;
use Minishlink\WebPush\Encryption;
use Minishlink\WebPush\VAPID;
use Throwable;

/**
 * Notifications on the phones of members (web push). They go through the service of the browser's maker, encrypted for that one phone.
 * Everybody near a locked phone can read them, so the text says only what kind of thing happened: never a name, a title or what someone wrote.
 *
 * What has to go out is first written down (phone_notes), and sent once the page is answered. The cron job sends what was left.
 */
class Push
{
    use Localizable;

    /** The services of Chrome, Edge, Samsung, Firefox and Apple. The site never writes to an address elsewhere that a browser names. */
    private const SERVICES = ['fcm.googleapis.com', 'push.apple.com', 'push.services.mozilla.com', 'notify.windows.com'];

    private const AT_ONCE = 25;

    private const TRIES = 4;

    /** After so many hours it is no news any more. */
    private const HOURS = 24;

    /** A phone gets one about Family life in so many hours. What comes in between waits, and becomes one notification. */
    private const NEWS_HOURS = 2;

    /** From this hour, in the family's time zone, members are reminded of what they come to tomorrow. */
    private const REMIND_HOUR = 9;

    public static function on(): bool
    {
        return (bool) config('family.push');
    }

    /** Whether it is night for the family. Then everything waits until the morning. The same hour twice means that there is no night. */
    public static function quiet(): bool
    {
        [$from, $to, $now] = [(int) config('family.push_quiet_from'), (int) config('family.push_quiet_to'), now(config('family.timezone'))->hour];

        return $from <= $to ? $now >= $from && $now < $to : $now >= $from || $now < $to;
    }

    /** "22:00 - 07:00", or null without quiet hours. */
    public static function quietHours(): ?string
    {
        [$from, $to] = [(int) config('family.push_quiet_from'), (int) config('family.push_quiet_to')];

        return $from === $to ? null : sprintf('%02d:00 - %02d:00', $from, $to);
    }

    /** The public half of the key of this site. The pair is made the first time that someone needs it, and stands encrypted among the settings. */
    public static function key(): string
    {
        return self::pair()['public'];
    }

    /** @return array{public: string, private: string} */
    private static function pair(): array
    {
        if (! is_array(config('family.push_keys'))) {
            Cache::lock('push.keys', 10)->block(5, function () {
                app(Settings::class)->apply(); // another visitor may have made it a moment ago
                if (! is_array(config('family.push_keys'))) {
                    $new = VAPID::createVapidKeys();
                    app(Settings::class)->put(['family.push_keys' => ['public' => $new['publicKey'], 'private' => $new['privateKey']]]);
                }
            });
        }

        return config('family.push_keys');
    }

    public static function allows(string $address): bool
    {
        $parts = parse_url($address);
        $host = strtolower($parts['host'] ?? '');

        return ($parts['scheme'] ?? '') === 'https' && ! isset($parts['port']) && ! isset($parts['user'])
            && (bool) array_filter(self::SERVICES, fn (string $service) => $host === $service || str_ends_with($host, '.'.$service));
    }

    /** @param array{p256dh: string, auth: string} $keys */
    public static function keep(User $user, string $address, array $keys): Device
    {
        // The same phone may have belonged to another member before. It has one reader at a time.
        $device = Device::updateOrCreate(['mark' => hash('sha256', $address)], ['user_id' => $user->id, 'address' => $address, 'keys' => $keys]);
        if ($device->wasChanged('user_id')) {
            DB::table('phone_notes')->where('device_id', $device->id)->delete();
        }
        Device::where('user_id', $user->id)->whereKeyNot($device->id)->latest('id')->skip(Device::MOST - 1)->take(100)->get()->each->delete();

        return $device;
    }

    /**
     * Writes down what these members should see on their phones. Those who do not want this kind, or have no phone here, are left out.
     *
     * @param  iterable<User>  $users
     * @param  Closure(): string  $text  built in the language of each reader. No names in it
     */
    public static function tell(iterable $users, Note $kind, Closure $text, string $url, ?Post $post = null): void
    {
        if (! self::on()) {
            return;
        }
        $users = collect($users)->filter(fn (User $user) => $user->isMember() && $user->wantsNote($kind))->keyBy('id');
        $path = (string) parse_url($url, PHP_URL_PATH) ?: '/';
        $path .= ($query = parse_url($url, PHP_URL_QUERY)) ? "?$query" : '';
        $path .= ($place = parse_url($url, PHP_URL_FRAGMENT)) ? "#$place" : '';
        $words = [];
        foreach ($users->keys()->chunk(500) as $some) {
            $rows = Device::whereIn('user_id', $some)->get(['id', 'user_id', 'news_at'])->map(function (Device $device) use ($users, $text, $path, $post, &$words) {
                $locale = $users[$device->user_id]->preferredLocale();

                return ['device_id' => $device->id, 'text' => $words[$locale] ??= (new self)->withLocale($locale, $text), 'path' => $path, 'post_id' => $post?->id, 'created_at' => now(),
                    'due_at' => $post && $device->news_at ? max(now(), $device->news_at->addHours(self::NEWS_HOURS)) : now()];
            });
            DB::table('phone_notes')->insert($rows->all());
        }
        $words && self::soon();
    }

    /** Something new in Family life, for everybody who may read it except its writer. */
    public static function news(Post $post): void
    {
        $readers = User::whereNotNull('approved_at')->whereKeyNot($post->user_id)->whereIn('id', Device::select('user_id'))->get();
        self::tell($post->for_house ? $readers->filter(fn (User $user) => $post->seenBy($user)) : $readers, Note::News,
            fn () => __('There is something new in Family life.'), route('news.show', $post), $post);
    }

    /** The day before, for those who said that they come. Once for each announcement, unless its day changes. */
    public static function remind(): void
    {
        $now = now(config('family.timezone'));
        if (! self::on() || ! config('family.news') || $now->hour < self::REMIND_HOUR) {
            return;
        }
        $day = $now->copy()->addDay();
        $posts = Post::where('replies', true)->whereNull('stopped_at')->whereNull('reminded_at')
            ->whereBetween('starts_at', [$day->copy()->startOfDay()->utc(), $day->copy()->endOfDay()->utc()])->get();
        foreach ($posts as $post) {
            if (Post::whereKey($post->id)->whereNull('reminded_at')->update(['reminded_at' => now()])) {
                $coming = User::whereIn('id', $post->answers()->where('coming', 'yes')->select('user_id'))->get()->filter(fn (User $user) => $user->isMember() && $post->seenBy($user));
                self::tell($coming, Note::Reminder, fn () => __('Tomorrow is something that you said you would come to.'), route('news.show', $post));
            }
        }
    }

    /** After the page is answered, so that nobody waits for it. */
    private static function soon(): void
    {
        defer(fn () => rescue(fn () => self::send(10)), 'phone-notes');
    }

    /**
     * Sends what is due, for about so many seconds. Returns how many phones were reached.
     */
    public static function send(int $seconds = 40): int
    {
        if (! self::on() || self::quiet()) {
            return 0;
        }

        return (int) Cache::lock('push.send', $seconds + 60)->get(function () use ($seconds) {
            DB::table('phone_notes')->where('created_at', '<', now()->subHours(self::HOURS))->delete();
            self::join();
            $until = microtime(true) + $seconds;
            $sent = 0;
            while (microtime(true) < $until) {
                $notes = DB::table('phone_notes')->where('due_at', '<=', now())->orderBy('id')->limit(self::AT_ONCE)->get();
                if ($notes->isEmpty()) {
                    break;
                }
                $sent += self::sendThese($notes);
            }

            return $sent;
        });
    }

    /** Before sending: leaves out what was read or taken away while it waited, and makes one of several that say the same on the same phone. */
    private static function join(): void
    {
        $drop = fn (Collection $notes) => $notes->pluck('id')->chunk(500)->each(fn ($ids) => DB::table('phone_notes')->whereIn('id', $ids)->delete());
        $notes = DB::table('phone_notes')->where('due_at', '<=', now())->orderBy('id')->get();
        $posts = Post::findMany($notes->pluck('post_id')->filter()->unique())->keyBy('id');
        $devices = $posts->isEmpty() ? collect() : Device::with('user')->findMany($notes->whereNotNull('post_id')->pluck('device_id')->unique())->keyBy('id');
        $old = $notes->filter(function ($note) use ($posts, $devices) {
            if (! $note->post_id) {
                return false;
            }
            $user = $devices->get($note->device_id)?->user;

            return ! $user || $user->news_seen_at?->gte($note->created_at) || ! $posts->get($note->post_id)?->seenBy($user);
        });
        $drop($old);

        foreach ($notes->diffKeys($old)->groupBy(fn ($note) => $note->device_id.'|'.($note->post_id ? 'news' : $note->path.'|'.$note->text)) as $same) {
            if ($same->count() > 1) {
                $drop($same->slice(1));
                if ($same[0]->post_id) {
                    $text = (new self)->withLocale($devices[$same[0]->device_id]->user->preferredLocale(), fn () => __('There are several new things in Family life.'));
                    DB::table('phone_notes')->where('id', $same[0]->id)->update(['text' => $text, 'path' => route('news', absolute: false)]);
                }
            }
        }
    }

    /** One for the member who asks for it, at once. Says whether the service took it. */
    public static function test(Device $device): bool
    {
        return self::deliver(collect([(object) ['device' => $device, 'text' => __('Notifications work on this phone.'), 'path' => route('me', absolute: false).'#phone-notes']]))[0] === true;
    }

    private static function sendThese(Collection $notes): int
    {
        $devices = Device::with('user')->findMany($notes->pluck('device_id'))->keyBy('id');
        // Someone whose access was switched off in the meantime gets nothing more.
        [$open, $closed] = $notes->partition(fn ($note) => $devices->get($note->device_id)?->user->isMember());
        DB::table('phone_notes')->whereIn('id', $closed->pluck('id'))->delete();
        $open = $open->values();
        // Moved on before it is sent, so that nothing goes out again and again when the server stops halfway.
        foreach ($open as $note) {
            DB::table('phone_notes')->where('id', $note->id)->update(['tries' => $note->tries + 1, 'due_at' => now()->addMinutes(5 * 2 ** $note->tries)]);
        }
        $answers = self::deliver($open->map(fn ($note) => (object) ['device' => $devices[$note->device_id], 'text' => $note->text, 'path' => $note->path]));
        Device::whereIn('id', $open->filter(fn ($note, int $at) => $note->post_id && $answers[$at])->pluck('device_id'))->update(['news_at' => now()]);
        $finished = $open->filter(fn ($note, int $at) => $answers[$at] !== null || $note->tries + 1 >= self::TRIES);
        DB::table('phone_notes')->whereIn('id', $finished->pluck('id'))->delete();

        return count(array_filter($answers));
    }

    /**
     * @param  Collection<int, object{device: Device, text: string, path: string}>  $notes
     * @return array<int, ?bool> true when it was taken, false when it never will be, null when it is worth trying again
     */
    private static function deliver(Collection $notes): array
    {
        $requests = $notes->map(fn ($note) => rescue(fn () => self::request($note->device, $note->text, $note->path)));
        $answers = Http::pool(fn (Pool $pool) => $requests->filter()->map(fn (array $request, int $at) => $pool->as((string) $at)
            ->withHeaders($request['headers'])->withBody($request['body'], 'application/octet-stream')->timeout(8)->connectTimeout(4)->withoutRedirecting()->post($request['address']))->all());

        return $notes->map(function ($note, int $at) use ($requests, $answers) {
            if (! $requests[$at]) {
                $note->device->delete(); // its keys cannot be used, or were encrypted with another APP_KEY

                return false;
            }

            return self::read($answers[(string) $at] ?? null, $note->device);
        })->all();
    }

    private static function read(mixed $answer, Device $device): ?bool
    {
        if (! $answer instanceof Response) {
            self::trouble($answer instanceof ConnectionException ? 'connection' : 'unknown', $answer instanceof Throwable ? $answer->getMessage() : '');

            return null;
        }
        if ($answer->successful()) {
            Cache::forget('push.trouble');

            return true;
        }
        // The member removed the app or took the permission back.
        if (in_array($answer->status(), [404, 410], true)) {
            $device->delete();

            return false;
        }
        self::trouble((string) $answer->status(), mb_substr($answer->body(), 0, 300));

        return $answer->status() === 429 || $answer->serverError() ? null : false;
    }

    /** Administrators read on the page Notifications that the last one could not be sent. The address of the phone stays out of the log. */
    private static function trouble(string $what, string $more): void
    {
        logger()->warning('A notification could not be sent: '.$what.' '.preg_replace('~https?://\S+~', '', $more));
        Cache::put('push.trouble', ['what' => $what, 'at' => now()->toIso8601String()], now()->addWeek());
    }

    /** @return ?array{what: string, at: Carbon} */
    public static function lastTrouble(): ?array
    {
        $trouble = Cache::get('push.trouble');

        return $trouble ? ['what' => $trouble['what'], 'at' => Carbon::parse($trouble['at'])] : null;
    }

    /** @return array{address: string, headers: array<string, string>, body: string} */
    private static function request(Device $device, string $text, string $path): array
    {
        $kind = ContentEncoding::aes128gcm;
        $locale = $device->user->preferredLocale();
        $note = json_encode(['title' => config('family.name'), 'text' => $text, 'path' => $path, 'lang' => $locale, 'dir' => config("family.locales.$locale.dir", 'ltr')], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        // Always the same length, so that the service cannot guess from it what it is about.
        $secret = Encryption::encrypt(Encryption::padPayload($note, 1000, $kind), $device->keys['p256dh'], $device->keys['auth'], $kind);
        $pair = self::pair();
        $at = parse_url($device->address);
        $site = url('/');
        $who = str_starts_with($site, 'https://') ? $site : 'mailto:'.config('mail.from.address');

        return [
            'address' => $device->address,
            'headers' => ['Content-Encoding' => $kind->value, 'TTL' => (string) (self::HOURS * 3600), 'Urgency' => 'normal']
                + VAPID::getVapidHeaders('https://'.$at['host'], $who, Base64Url::decode($pair['public']), Base64Url::decode($pair['private']), $kind),
            'body' => Encryption::getContentCodingHeader($secret['salt'], $secret['localPublicKey'], $kind).$secret['cipherText'],
        ];
    }
}
