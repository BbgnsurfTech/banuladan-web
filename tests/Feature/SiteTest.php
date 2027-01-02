<?php

namespace Tests\Feature;

use App\Livewire\People;
use App\Models\Change;
use App\Models\NameSpelling;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_visitors_see_the_front_page_but_no_names(): void
    {
        $this->seed();
        $person = Person::first();

        $this->get('/')->assertOk()->assertDontSee($person->name);
        $this->get('/people')->assertRedirect('/login');
        $this->get('/people/'.$person->record_no)->assertRedirect('/login');
        $this->assertFalse(Route::has('register'));
    }

    public function test_every_page_says_which_version_it_belongs_to(): void
    {
        // Pages open one into the other, so the browser has to notice when the site was updated in between.
        $this->get('/login')->assertSee('<meta name="site-version" content="', false);
    }

    public function test_the_practice_family_and_login_cannot_reach_a_live_site(): void
    {
        $this->app['env'] = 'production';

        try {
            (new DatabaseSeeder)->run();
            $this->fail('The seeder ran on a live site.');
        } catch (RuntimeException) {
            $this->assertSame([0, 0], [User::count(), Person::count()]);
        }
    }

    public function test_signing_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'password'])->assertRedirect('/people');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->assertGuest();
    }

    public function test_a_forgotten_password_can_be_changed(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class, function ($mail) use ($user) {
            $this->get('/reset-password/'.$mail->token)->assertOk();
            $this->post('/reset-password', ['token' => $mail->token, 'email' => $user->email, 'password' => 'a new secret', 'password_confirmation' => 'a new secret'])->assertSessionHasNoErrors();

            return true;
        });
        $this->post('/login', ['email' => $user->email, 'password' => 'a new secret'])->assertRedirect('/people');
    }

    public function test_every_page_opens_in_every_language(): void
    {
        $this->seed();
        config(['family.ai.key' => 'k', 'family.fund' => true]);
        $user = User::first();

        foreach (['en' => 'ltr', 'ha' => 'ltr', 'ha-Arab' => 'rtl'] as $locale => $dir) {
            $this->withCookie('locale', $locale);
            foreach (['/', '/login', '/forgot-password', '/join', '/privacy', '/credits', '/invitation/wrong'] as $url) {
                $this->get($url)->assertOk()->assertSee('lang="'.$locale.'" dir="'.$dir.'"', false);
            }
            $this->actingAs($user)->post('/language/'.$locale)->assertRedirect();
            $this->assertSame($locale, $user->fresh()->locale);
            foreach (['/home', '/more', '/people', '/people/1', '/people/67', '/people/7/suggest', '/list', '/people/7/list', '/tree', '/tree?show=60', '/tree/whole', '/tree/whole?from=7', '/related?second='.Person::where('record_no', 40)->value('id'), '/me', '/me/picture', '/me/about', '/me/work', '/me/employment', '/me/book', '/me/password', '/me/delete', '/me/notifications', '/me/weekly', '/two-step', '/passkeys', '/privacy', '/requests', '/fathers', '/records', '/ask', '/news', '/news/new', '/voices', '/voices/new', '/skills', '/employment', '/suggestions', '/market', '/market/new', '/market/wanted', '/market/wanted/new', '/market/together', '/market/together/new', '/opportunities', '/opportunities/new', '/opportunities/guides', '/fund', '/branches', '/branches/1', '/books', '/how-to', '/admin', '/admin/access', '/admin/site', '/admin/joining', '/admin/parts', '/admin/words', '/admin/front-page', '/admin/sales', '/admin/books', '/admin/history', '/admin/credits', '/admin/list', '/admin/questions', '/admin/men-and-women', '/admin/removed', '/admin/email', '/admin/notifications', '/admin/ai', '/admin/backups', '/admin/updates'] as $url) {
                $this->actingAs($user->fresh())->get($url)->assertOk()->assertSee('lang="'.$locale.'" dir="'.$dir.'"', false);
            }
            auth()->logout();
        }

        $this->post('/language/fr')->assertNotFound();
    }

    public function test_every_text_on_the_pages_is_translated(): void
    {
        $files = [...File::allFiles(resource_path('views')), ...File::allFiles(app_path())];
        $used = [];

        foreach ($files as $file) {
            preg_match_all('/__\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"[^"]*")/', file_get_contents($file), $found);
            array_push($used, ...array_map(fn ($text) => str_replace("\\'", "'", substr($text, 1, -1)), $found[1]));
        }

        $this->assertNotEmpty($used);
        foreach (['ha', 'ha-Arab'] as $locale) {
            $texts = json_decode(file_get_contents(lang_path($locale.'.json')), true);
            $this->assertSame([], array_values(array_diff($used, array_keys($texts))), $locale);
            foreach ($texts as $english => $translated) {
                preg_match_all('/:[a-z]+/', $english, $a);
                preg_match_all('/:[a-z]+/', $translated, $b);
                $this->assertEqualsCanonicalizing($a[0], $b[0], $english);
                // The guide names buttons in braces. They have to be buttons that exist.
                preg_match_all('/\{([^}]+)\}/', $english, $a);
                preg_match_all('/\{([^}]+)\}/', $translated, $b);
                $this->assertEqualsCanonicalizing($a[1], $b[1], $english);
                $this->assertSame([], array_diff($a[1], $used), $english);
            }
        }
    }

    public function test_search_finds_names_in_latin_and_arabic_letters(): void
    {
        NameSpelling::create(['word' => 'ahmad', 'ajami' => 'أحمد']);
        Person::create(['record_no' => 1, 'name' => "Ahmad Ɗan'iya"]);
        Person::create(['record_no' => 2, 'name' => 'Muhammad']);
        $this->actingAs(User::factory()->create());

        foreach (['ahm', 'DANIYA', "dan'iya ahmad", 'احمد', 'أَحْمَد'] as $text) {
            Livewire::test(People::class)->set('search', $text)->assertSee('Ahmad')->assertDontSee('Muhammad');
        }
        Livewire::test(People::class)->set('search', '%')->assertSee('Muhammad');
        Livewire::test(People::class)->set('search', 'mad')->assertDontSee('Muhammad');
    }

    public function test_history_keeps_old_values_and_cannot_be_edited(): void
    {
        $user = User::factory()->create();
        $person = Person::create(['record_no' => 1, 'name' => 'Musa']);
        $this->actingAs($user);
        $person->update(['name' => 'Musa Bello']);

        $change = Change::latest('id')->first();
        $this->assertSame([$user->id, ['name' => 'Musa'], ['name' => 'Musa Bello']], [$change->user_id, $change->before, $change->after]);
        $this->expectException(LogicException::class);
        $change->delete();
    }
}
