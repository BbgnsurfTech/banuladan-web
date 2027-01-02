<?php

namespace Tests\Feature;

use App\Enums\Note;
use App\Enums\Role;
use App\Livewire\Admin\Notifications;
use App\Livewire\EditPost;
use App\Livewire\PhoneNotes;
use App\Livewire\Requests;
use App\Livewire\ShowShop;
use App\Models\ChangeRequest;
use App\Models\Device;
use App\Models\Person;
use App\Models\Post;
use App\Models\Shop;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\Backup;
use App\Support\Kinship;
use App\Support\Push;
use App\Support\Settings;
use Base64Url\Base64Url;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class PhoneNotesTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME = 'https://fcm.googleapis.com/fcm/send/';

    private const IPHONE = 'https://web.push.apple.com/';

    /** @var array<string, \OpenSSLAsymmetricKey> the private keys of the invented phones, by address */
    private array $phones = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->at('12:00');
    }

    /** A day in the family's time zone, so that the tests do not depend on the hour. */
    private function at(string $time, string $day = '2027-03-10'): void
    {
        $this->travelTo(Carbon::parse("$day $time", config('family.timezone'))->utc());
    }

    /** What a browser hands over after its reader said yes. */
    private function phone(string $address): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $point = openssl_pkey_get_details($key)['ec'];
        $this->phones[$address] = $key;

        return ['endpoint' => $address, 'keys' => ['auth' => Base64Url::encode(str_repeat('a', 16)),
            'p256dh' => Base64Url::encode("\4".str_pad($point['x'], 32, "\0", STR_PAD_LEFT).str_pad($point['y'], 32, "\0", STR_PAD_LEFT))]];
    }

    private function device(User $user, string $address): Device
    {
        $phone = $this->phone($address);

        return Push::keep($user, $address, $phone['keys']);
    }

    /** Opens a notification as the phone does (RFC 8291), written here apart from the library that closed it. */
    private function open(Request $request): array
    {
        $body = $request->body();
        $salt = substr($body, 0, 16);
        $site = substr($body, 21, 65);
        $key = $this->phones[$request->url()];
        $point = openssl_pkey_get_details($key)['ec'];
        $mine = "\4".str_pad($point['x'], 32, "\0", STR_PAD_LEFT).str_pad($point['y'], 32, "\0", STR_PAD_LEFT);
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$site), 64, "\n").'-----END PUBLIC KEY-----';
        $secret = hash_hkdf('sha256', openssl_pkey_derive($pem, $key, 32), 32, "WebPush: info\0".$mine.$site, str_repeat('a', 16));
        $text = openssl_decrypt(substr($body, 86, -16), 'aes-128-gcm', hash_hkdf('sha256', $secret, 16, "Content-Encoding: aes128gcm\0", $salt), OPENSSL_RAW_DATA,
            hash_hkdf('sha256', $secret, 12, "Content-Encoding: nonce\0", $salt), substr($body, -16));
        $this->assertIsString($text);

        return json_decode(rtrim(rtrim($text, "\0"), "\2"), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_a_member_switches_them_on_for_one_phone(): void
    {
        $member = User::factory()->create();
        $this->postJson('/phone/notes', $this->phone(self::CHROME.'one'))->assertUnauthorized();
        $this->actingAs(User::factory()->create(['approved_at' => null]))->postJson('/phone/notes', $this->phone(self::CHROME.'one'));
        $this->assertSame(0, Device::count());

        $this->actingAs($member);
        $good = $this->phone(self::CHROME.'one');
        foreach (['https://example.com/x', 'http://fcm.googleapis.com/x', 'https://fcm.googleapis.com.example.com/x', 'https://evilpush.apple.com/x', 'https://127.0.0.1/x', 'https://fcm.googleapis.com:8080/x', 'https://a@fcm.googleapis.com/x', ''] as $wrong) {
            $this->postJson('/phone/notes', ['endpoint' => $wrong] + $good)->assertUnprocessable();
        }
        $this->postJson('/phone/notes', ['keys' => ['auth' => 'short', 'p256dh' => 'short']] + $good)->assertUnprocessable();

        $id = (string) $this->postJson('/phone/notes', $good)->assertOk()->assertCookie(Device::COOKIE)->getCookie(Device::COOKIE)->getValue();
        $device = Device::sole();
        $this->assertSame([$member->id, self::CHROME.'one', (string) $device->id], [$device->user_id, $device->address, $id]);
        // Neither the address nor the keys stand readable in the database.
        $this->assertStringNotContainsString('fcm.googleapis', json_encode(DB::table('devices')->first()));

        $this->get('/me')->assertOk()->assertSee('Notifications on this phone')->assertDontSee('<meta name="phone-notes"', false);
        $this->withCookie(Device::COOKIE, $id)->get('/me')->assertOk()->assertSee('name="phone-notes" content="'.Push::key().'"', false);
        // The phone got a new address: the old one goes.
        $this->withCredentials()->withCookie(Device::COOKIE, $id)->postJson('/phone/notes', $this->phone(self::CHROME.'two'))->assertOk();
        $this->assertSame([self::CHROME.'two'], Device::all()->pluck('address')->all());

        config(['family.push' => false]);
        $this->postJson('/phone/notes', $good)->assertNotFound();
        $this->get('/me')->assertOk()->assertDontSee('Notifications on this phone');
    }

    public function test_a_phone_has_one_reader_and_signing_out_forgets_it(): void
    {
        [$first, $second] = User::factory(2)->create();
        $device = $this->device($first, self::CHROME.'one');
        Push::tell([$first], Note::Mine, fn () => 'x', route('me'));
        $this->assertSame($device->id, $this->device($second, self::CHROME.'one')->id);
        $this->assertSame([$second->id], Device::pluck('user_id')->all());
        $this->assertDatabaseCount('phone_notes', 0);

        // The mark in the browser does not open the phone of someone else.
        $this->actingAs($first)->withCookie(Device::COOKIE, (string) $device->id)->post('/logout');
        $this->assertDatabaseCount('devices', 1);
        $this->actingAs($second)->withCookie(Device::COOKIE, (string) $device->id)->post('/logout');
        $this->assertDatabaseCount('devices', 0);

        foreach (range(1, Device::MOST + 2) as $number) {
            $this->device($second, self::CHROME.$number);
        }
        $this->assertSame(Device::MOST, Device::count());
        $this->assertSame(self::CHROME.(Device::MOST + 2), Device::latest('id')->first()->address);
        $second->delete();
        $this->assertDatabaseCount('devices', 0);
    }

    public function test_the_phone_can_open_it_and_it_names_nobody(): void
    {
        config(['app.url' => 'https://family.example', 'family.name' => 'Example']);
        Http::fake(['*' => Http::response('', 201)]);
        $seller = User::factory()->create(['locale' => 'ha']);
        $shop = Shop::create(['user_id' => $seller->id, 'name' => 'Zainab Tailoring', 'trade' => 'clothes', 'about' => 'Kaftans', 'phone' => '0800']);
        $this->device($seller, self::CHROME.'seller');
        $this->device($seller, self::IPHONE.'seller');

        $this->actingAs(User::factory()->create(['name' => 'Hamza']));
        Livewire::test(ShowShop::class, ['shop' => $shop])->set('question', 'Is the blue one left?')->call('ask')->assertHasNoErrors();
        Push::send();

        Http::assertSentCount(2);
        Http::assertSent(function (Request $request) use ($shop) {
            $note = $this->open($request);
            $this->assertSame(['Example', 'Tambaya game da tallanka', '/market/'.$shop->id, 'ha'], [$note['title'], $note['text'], $note['path'], $note['lang']]);
            $this->assertSame(['aes128gcm'], $request->header('Content-Encoding'));
            // The service checks that it comes from this site.
            $this->assertSame(1, preg_match('/^vapid t=([\w-]+)\.([\w-]+)\.([\w-]+), k=([\w-]+)$/', $request->header('Authorization')[0], $part));
            $this->assertSame(Push::key(), $part[4]);
            $claims = json_decode(Base64Url::decode($part[2]), true);
            $this->assertSame('https://'.parse_url($request->url(), PHP_URL_HOST), $claims['aud']);

            return true;
        });
        $this->assertDatabaseCount('phone_notes', 0);
    }

    public function test_news_reaches_those_who_may_read_it_and_want_it(): void
    {
        $this->seed();
        Http::fake(['*' => Http::response('', 201)]);
        $member = fn (int $record, array $more = []) => User::factory()->create(['person_id' => Person::where('record_no', $record)->sole()->id, ...$more]);
        $writer = $member(8);
        $house = Post::housesFor($writer);
        $readers = ['writer' => $writer, 'house' => $member(9), 'wants-none' => $member(7, ['notes_off' => ['news']]), 'closed' => $member(58, ['approved_at' => null])];
        $inside = app(Kinship::class)->house([array_key_first($house)]);
        $outside = Person::whereNotIn('id', $inside)->whereNotIn('id', User::whereNotNull('person_id')->pluck('person_id'))->firstOrFail();
        $readers['outside'] = User::factory()->create(['person_id' => $outside->id]);
        foreach ($readers as $name => $reader) {
            $this->device($reader, self::CHROME.$name);
        }
        $waiting = fn () => DB::table('phone_notes')->join('devices', 'devices.id', '=', 'device_id')->orderBy('phone_notes.id')->pluck('user_id')->sort()->values()->all();

        $this->withoutDefer();
        $this->actingAs($writer);
        Livewire::test(EditPost::class)->set('kind', 'naming')->set('texts.en', ['title' => 'A girl for Hamza', 'text' => 'Her name is Zainab'])->call('save')->assertHasNoErrors();
        $sent = collect(Http::recorded())->map(fn ($pair) => $pair[0]);
        $this->assertEqualsCanonicalizing([self::CHROME.'house', self::CHROME.'outside'], $sent->map->url()->all());
        $this->assertSame('There is something new in Family life.', $this->open($sent[0])['text']);
        $this->withDefer();

        $post = Post::create(['user_id' => $writer->id, 'kind' => 'naming', 'texts' => ['en' => ['title' => 'x', 'text' => 'x']], 'for_house' => true, 'house_id' => array_key_first($house)]);
        $may = collect($readers)->except('writer', 'wants-none', 'closed')->filter(fn (User $reader) => $post->seenBy($reader))->pluck('id')->sort()->values()->all();
        $this->assertNotContains($readers['outside']->id, $may);
        Push::news($post);
        $this->assertSame($may, $waiting());
    }

    public function test_what_a_service_answers(): void
    {
        $member = User::factory()->create();
        foreach (['fine' => 201, 'gone' => 410, 'busy' => 503, 'refused' => 403] as $name => $status) {
            $this->device($member, self::CHROME.$name);
            $answers[self::CHROME.$name] = Http::response('', $status);
        }
        Http::fake($answers);
        Push::tell([$member], Note::Mine, fn () => 'x', route('me'));
        $this->assertSame(1, Push::send());
        $this->assertSame([self::CHROME.'fine', self::CHROME.'busy', self::CHROME.'refused'], Device::orderBy('id')->get()->pluck('address')->all());
        $this->assertNotNull(Push::lastTrouble());
        // Only the busy one is tried again, later and not for ever.
        $this->assertDatabaseCount('phone_notes', 1);
        $this->assertSame(0, Push::send());
        Http::assertSentCount(4);
        foreach ([6, 11, 21] as $minutes) {
            $this->travel($minutes)->minutes();
            Push::send();
        }
        Http::assertSentCount(7);
        $this->assertDatabaseCount('phone_notes', 0);

        // Access that was switched off in the meantime, and news that is a day old.
        Push::tell([$member], Note::Mine, fn () => 'x', route('me'));
        $member->forceFill(['approved_at' => null])->save();
        Push::send();
        $member->forceFill(['approved_at' => now()])->save();
        Push::tell([$member], Note::Mine, fn () => 'x', route('me'));
        $this->travel(25)->hours();
        Push::send();
        Http::assertSentCount(7);
        $this->assertDatabaseCount('phone_notes', 0);
    }

    public function test_a_member_chooses_what_they_are_about(): void
    {
        Http::fake(['*' => Http::response('', 201)]);
        $member = User::factory()->create();
        $device = $this->device($member, self::CHROME.'one');
        $this->device($member, self::CHROME.'two');
        $page = Livewire::actingAs($member)->withCookie(Device::COOKIE, (string) $device->id)->test(PhoneNotes::class);
        $page->assertSee('Something new in Family life')->assertDontSee('Work that waits for me')->assertSee('Other phones or computers of yours that get them: 1')
            ->set('kinds.news', false);
        $this->assertSame([false, true], [$member->refresh()->wantsNote(Note::News), $member->wantsNote(Note::Mine)]);
        $page->set('kinds.news', true);
        $this->assertNull($member->refresh()->notes_off);

        $page->call('test')->assertDispatched('told', good: true);
        Http::assertSentCount(1);
        $page->call('stop');
        $this->assertSame([self::CHROME.'two'], Device::all()->pluck('address')->all());
        $page->call('stopAll');
        $this->assertDatabaseCount('devices', 0);

        Livewire::actingAs(User::factory()->create(['role' => Role::Elder]))->test(PhoneNotes::class)->assertSet('kinds.work', true);
    }

    public function test_an_administrator_switches_them_off_and_the_keys_stay_secret(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->device($admin, self::CHROME.'one');
        $key = Push::key();
        $this->assertSame(65, strlen(Base64Url::decode($key)));
        $this->assertStringNotContainsString($key, DB::table('settings')->where('key', 'family.push_keys')->value('value'));
        app(Settings::class)->apply();
        $this->assertSame($key, Push::key());

        Livewire::actingAs($admin)->test(Notifications::class)->assertSet('push', true)->assertSee('Members who get them: 1')->set('push', false)->call('save')->assertHasNoErrors();
        $this->assertFalse(Push::on());
        Push::tell([$admin], Note::Work, fn () => 'x', route('requests'));
        $this->assertDatabaseCount('phone_notes', 0);
    }

    public function test_nothing_comes_at_night(): void
    {
        Http::fake(['*' => Http::response('', 201)]);
        $member = User::factory()->create();
        $this->device($member, self::CHROME.'one');
        foreach (['21:59' => false, '22:00' => true, '00:30' => true, '06:59' => true, '07:00' => false] as $time => $quiet) {
            $this->at($time);
            $this->assertSame($quiet, Push::quiet(), $time);
        }
        $this->at('23:00');
        Push::tell([$member], Note::Mine, fn () => 'x', route('me'));
        $this->assertSame(0, Push::send());
        $this->at('07:01', '2027-03-11');
        $this->assertSame(1, Push::send());

        $admin = User::factory()->create(['role' => Role::Admin]);
        Livewire::actingAs($admin)->test(Notifications::class)->assertSet('quiet_from', '22')->set('quiet_from', '24')->call('save')->assertHasErrors('quiet_from')
            ->set('quiet_from', '13')->set('quiet_to', '15')->call('save')->assertHasNoErrors();
        $this->at('14:00');
        $this->assertTrue(Push::quiet());
        $this->at('23:00');
        $this->assertFalse(Push::quiet());
        config(['family.push_quiet_from' => 23, 'family.push_quiet_to' => 23]);
        $this->assertFalse(Push::quiet());
    }

    public function test_news_close_together_becomes_one(): void
    {
        Http::fake(['*' => Http::response('', 201)]);
        $writer = User::factory()->create();
        $reader = User::factory()->create();
        $this->device($reader, self::CHROME.'one');
        $share = function () use ($writer): Post {
            $post = Post::create(['user_id' => $writer->id, 'kind' => 'naming', 'texts' => ['en' => ['title' => 'x', 'text' => 'x']]]);
            Push::news($post);

            return $post;
        };
        $last = fn () => $this->open(collect(Http::recorded())->last()[0]);

        $first = $share();
        $this->assertSame(1, Push::send());
        $this->assertSame('/news/'.$first->id, $last()['path']);
        $this->travel(10)->minutes();
        $share();
        $share();
        $this->assertSame(0, Push::send());
        $this->travel(2)->hours();
        $this->assertSame(1, Push::send());
        $this->assertSame(['There are several new things in Family life.', '/news'], [$last()['text'], $last()['path']]);

        // Taken down, deleted or already read while it waited.
        $share()->update(['stopped_at' => now()]);
        $share()->delete();
        $this->travel(3)->hours();
        $this->assertSame(0, Push::send());
        $share();
        $reader->forceFill(['news_seen_at' => now()])->save();
        $this->assertSame(0, Push::send());
        $this->assertDatabaseCount('phone_notes', 0);

        // Work that says the same comes once.
        foreach ([1, 2, 3] as $time) {
            Push::tell([$reader], Note::Mine, fn () => 'x', route('me'));
        }
        $this->assertSame(1, Push::send());
    }

    public function test_those_who_come_are_reminded_the_day_before(): void
    {
        Http::fake(['*' => Http::response('', 201)]);
        $host = User::factory()->create();
        $post = Post::create(['user_id' => $host->id, 'kind' => 'gathering', 'texts' => ['en' => ['title' => 'x', 'text' => 'x']], 'replies' => true, 'has_time' => true,
            'starts_at' => Carbon::parse('2027-03-12 10:00', config('family.timezone'))->utc()]);
        foreach (['yes', 'maybe', 'no'] as $coming) {
            $this->device($user = User::factory()->create(), self::CHROME.$coming);
            $post->answers()->create(['user_id' => $user->id, 'coming' => $coming]);
        }
        $send = function (): int {
            Push::remind();

            return Push::send();
        };
        $this->assertSame(0, $send());
        $this->at('08:30', '2027-03-11');
        $this->assertSame(0, $send());
        $this->at('09:00', '2027-03-11');
        $this->assertSame(1, $send());
        $note = Http::recorded()->last()[0];
        $this->assertSame([self::CHROME.'yes', 'Tomorrow is something that you said you would come to.'], [$note->url(), $this->open($note)['text']]);
        $this->assertSame(0, $send());

        $post->refresh()->update(['starts_at' => $post->starts_at->addDay()]);
        $this->assertSame(0, $send());
        $this->at('09:00', '2027-03-12');
        $this->assertSame(1, $send());
    }

    public function test_elders_hear_when_a_correction_is_passed_to_them(): void
    {
        $this->seed();
        $person = Person::where('record_no', 9)->sole();
        $custodian = User::factory()->create(['role' => Role::Custodian]);
        $custodian->custodianOf()->create(['head_person_id' => $person->id]);
        $change = ChangeRequest::create(['person_id' => $person->id, 'user_id' => User::factory()->create()->id, 'kind' => 'other', 'status' => 'waiting', 'details' => [], 'note' => 'x']);
        $admin = User::where('role', Role::Admin)->sole();
        $elder = User::factory()->create(['role' => Role::Elder]);
        foreach (['admin' => $admin, 'elder' => $elder, 'custodian' => $custodian] as $name => $user) {
            $this->device($user, self::CHROME.$name);
        }
        Livewire::actingAs($custodian)->test(Requests::class)->call('passOn', $change->id)->assertHasNoErrors();
        $this->assertSame([$elder->id], DB::table('phone_notes')->join('devices', 'devices.id', '=', 'device_id')->pluck('user_id')->all());
        Notification::assertSentTo($elder, FamilyMail::class);
        Notification::assertNotSentTo([$admin, $custodian], FamilyMail::class);

        // Without an elder it goes to the administrators.
        $elder->delete();
        $change->refresh()->update(['status' => 'waiting']);
        Livewire::actingAs($custodian)->test(Requests::class)->call('passOn', $change->id);
        $this->assertSame([$admin->id], DB::table('phone_notes')->join('devices', 'devices.id', '=', 'device_id')->pluck('user_id')->all());
    }

    public function test_a_backup_does_not_hold_the_phones(): void
    {
        $this->device(User::factory()->create(), self::CHROME.'one');
        $path = Backup::path($name = Backup::make('manual'));
        $zip = new \ZipArchive;
        $zip->open($path);
        $this->assertFalse($zip->locateName('tables/devices.jsonl'));
        $zip->close();
        $before = array_column(Backup::all(), 'name');
        Backup::restore($path);
        $this->assertDatabaseCount('devices', 0);
        foreach (array_unique([$name, ...array_diff(array_column(Backup::all(), 'name'), $before)]) as $file) {
            unlink(Backup::path($file));
        }
    }
}
