<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Person;
use App\Models\User;
use App\Support\Pages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_phone_can_install_the_site_and_stores_no_names(): void
    {
        config(['family.name' => 'Example Family']);
        $manifest = $this->get('/phone/manifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->assertCookieMissing(config('session.cookie'))->json();
        $this->assertSame(['Example Family', '/', '/?app=1', 'standalone'], [$manifest['name'], $manifest['id'], $manifest['start_url'], $manifest['display']]);
        $this->assertSame(['/tree', '/people', '/news'], array_column($manifest['shortcuts'], 'url'));
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path(parse_url($icon['src'], PHP_URL_PATH)));
            $this->assertSame($icon['sizes'], "{$width}x$height");
        }

        $this->get('/phone-worker')->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=utf-8')->assertSee("'/phone/offline'", false);
        $this->get('/phone/offline')->assertOk()->assertSee('Example Family')->assertCookieMissing(config('session.cookie'));
    }

    public function test_the_installed_app_starts_at_its_own_home(): void
    {
        $this->withoutVite();
        $this->seed();
        // Older installations open the front page itself, which then sends them on.
        $this->get('/')->assertOk()->assertSee('name="app-start" content="/home"', false)->assertDontSee('app-tabs');
        $this->get('/?site=1')->assertOk()->assertDontSee('name="app-start"', false);
        $this->get('/?app=1')->assertRedirect('/home');
        $this->get('/home')->assertRedirect('/login');

        $person = Person::where('record_no', 54)->sole();
        $member = User::factory()->create(['person_id' => $person->id]);
        $this->actingAs($member)->get('/home')->assertOk()->assertSee($person->displayName())->assertSee(route('tree', ['show' => 54]))->assertSee('app-tabs')->assertDontSee('Requests that wait for you');
        $this->get('/more')->assertOk()->assertSee(route('records'))->assertSee('Sign out')->assertDontSee(route('admin.overview'))->assertDontSee(route('requests'));

        // What is switched off is offered nowhere, and the bar keeps its five places.
        config(['family.news' => false, 'family.market' => false]);
        $this->get('/home')->assertOk()->assertDontSee(route('news'))->assertDontSee(route('market'));
        $this->assertSame(['start', 'tree', 'people', 'related', 'more'], array_keys(Pages::tabs()));
        $this->get('/people/54')->assertOk()->assertSee('href="'.route('people').'" class="grid', false);

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->get('/more')->assertOk()->assertSee(route('admin.overview'))->assertSee(route('requests'));
    }

    public function test_the_menu_and_the_bars_can_stay_in_place_on_every_page(): void
    {
        $this->withoutVite();
        $this->seed();
        $parts = function (string $address): array {
            preg_match_all('/data-stays="(\w+)"/', $this->get($address)->assertOk()->getContent(), $found);

            return $found[1];
        };
        $this->assertSame(['bar', 'install'], $parts('/login'));
        $this->actingAs(User::factory()->create(['person_id' => Person::where('record_no', 54)->sole()->id]));
        foreach (['/home', '/tree', '/people', '/people/54', '/news', '/more', '/me'] as $page) {
            $this->assertSame(['bar', 'install', 'tabs'], $parts($page), $page);
        }
        // The mark for what is new is always there, so that the bar keeps its shape when nothing is new.
        $this->assertMatchesRegularExpression('/data-fresh\s+hidden/', $this->get('/home')->getContent());
    }

    public function test_every_member_reads_how_to_install_it(): void
    {
        $this->withoutVite();
        $this->seed();
        $this->actingAs(User::factory()->create(['person_id' => Person::where('record_no', 54)->sole()->id]));
        $this->get('/how-to')->assertOk()->assertSee('Put the site on an Android phone')->assertSee('Put the site on an iPhone')->assertDontSee('For administrators')
            ->assertSee(route('phone.manifest'));
    }

    public function test_a_phone_browser_shows_the_same_site_as_the_installed_app(): void
    {
        $this->withoutVite();
        $this->seed();
        // Visitors stay on the front page, and can sign in, choose a language and read about their privacy there.
        $this->get('/')->assertOk()->assertSee('<html class="app"', false)->assertDontSee('data-member', false)
            ->assertSeeInOrder(['href="'.route('login').'" class="flex', '<footer class="bg-deep text-white"', 'max-w-sm', route('privacy')], false);

        $this->actingAs(User::factory()->create(['person_id' => Person::where('record_no', 54)->sole()->id]));
        $this->get('/')->assertOk()->assertSee('data-member', false);
        $this->get('/tree')->assertOk()->assertSee('<html class="app"', false)->assertSee('app-tabs')->assertSee('<footer class="bg-deep text-white app:hidden"', false);
        $this->get('/more')->assertOk()->assertSee('Install the app');
    }
}
