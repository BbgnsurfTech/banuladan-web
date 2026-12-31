<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_phone_can_install_the_site_and_stores_no_names(): void
    {
        config(['family.name' => 'Example Family']);
        $manifest = $this->get('/phone/manifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->assertCookieMissing(config('session.cookie'))->json();
        $this->assertSame(['Example Family', '/', 'standalone'], [$manifest['name'], $manifest['start_url'], $manifest['display']]);
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path(parse_url($icon['src'], PHP_URL_PATH)));
            $this->assertSame($icon['sizes'], "{$width}x$height");
        }

        $this->get('/phone-worker')->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=utf-8')->assertSee("'/phone/offline'", false);
        $this->get('/phone/offline')->assertOk()->assertSee('Example Family')->assertCookieMissing(config('session.cookie'));
    }

    public function test_every_member_reads_how_to_install_it(): void
    {
        $this->withoutVite();
        $this->seed();
        $this->actingAs(User::factory()->create(['person_id' => Person::where('record_no', 54)->sole()->id]));
        $this->get('/how-to')->assertOk()->assertSee('Put the site on an Android phone')->assertSee('Put the site on an iPhone')->assertDontSee('For administrators')
            ->assertSee(route('phone.manifest'));
    }
}
