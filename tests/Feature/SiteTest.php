<?php

namespace Tests\Feature;

use App\Livewire\People;
use App\Models\Change;
use App\Models\NameSpelling;
use App\Models\Person;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use LogicException;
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
        $user = User::first();

        foreach (['en' => 'ltr', 'ha' => 'ltr', 'ha-Arab' => 'rtl'] as $locale => $dir) {
            $this->withCookie('locale', $locale);
            foreach (['/', '/login', '/forgot-password'] as $url) {
                $this->get($url)->assertOk()->assertSee('lang="'.$locale.'" dir="'.$dir.'"', false);
            }
            $this->actingAs($user)->post('/language/'.$locale)->assertRedirect();
            $this->assertSame($locale, $user->fresh()->locale);
            foreach (['/people', '/people/1', '/people/67'] as $url) {
                $this->actingAs($user->fresh())->get($url)->assertOk()->assertSee('lang="'.$locale.'" dir="'.$dir.'"', false);
            }
            auth()->logout();
        }

        $this->post('/language/fr')->assertNotFound();
    }

    public function test_every_text_on_the_pages_is_translated(): void
    {
        $files = [...glob(resource_path('views/*.blade.php')), ...glob(resource_path('views/*/*.blade.php')), ...glob(app_path('Livewire/*.php'))];
        $used = [];

        foreach ($files as $file) {
            preg_match_all('/__\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"[^"]*")/', file_get_contents($file), $found);
            array_push($used, ...array_map(fn ($text) => substr($text, 1, -1), $found[1]));
        }

        $this->assertNotEmpty($used);
        foreach (['ha', 'ha-Arab'] as $locale) {
            $texts = json_decode(file_get_contents(lang_path($locale.'.json')), true);
            $this->assertSame([], array_values(array_diff($used, array_keys($texts))), $locale);
            foreach ($texts as $english => $translated) {
                preg_match_all('/:[a-z]+/', $english, $a);
                preg_match_all('/:[a-z]+/', $translated, $b);
                $this->assertEqualsCanonicalizing($a[0], $b[0], $english);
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
