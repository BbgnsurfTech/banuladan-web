<?php

namespace Tests\Feature;

use App\Livewire\Passkeys;
use App\Livewire\TwoStep;
use App\Models\User;
use App\Notifications\FamilyMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Livewire\Livewire;
use OpenSSLAsymmetricKey;
use Tests\TestCase;

class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private OpenSSLAsymmetricKey $key;

    private string $id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->user = User::factory()->create();
        // What a phone keeps.
        $this->key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $this->id = random_bytes(16);
    }

    private static function text(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function domain(): string
    {
        return config('passkeys.relying_party_id');
    }

    private static function said(string $type, string $challenge, ?string $origin): string
    {
        return json_encode(['type' => $type, 'challenge' => $challenge, 'origin' => $origin ?? config('passkeys.allowed_origins')[0], 'crossOrigin' => false], JSON_UNESCAPED_SLASHES);
    }

    /** Does what a phone does to make a passkey, and sends it. */
    private function add(string $name = 'My phone'): TestResponse
    {
        $options = $this->getJson('/user/passkeys/options')->assertOk()->json('options');
        $this->assertSame('required', $options['authenticatorSelection']['userVerification']);
        $public = openssl_pkey_get_details($this->key)['ec'];
        $bytes = fn (string $value) => "\x58".chr(strlen($value)).$value;
        $point = fn (string $value) => $bytes(str_pad($value, 32, "\0", STR_PAD_LEFT));
        $about = hash('sha256', self::domain(), true)."\x45".pack('N', 0).str_repeat("\0", 16).pack('n', 16).$this->id
            ."\xa5\x01\x02\x03\x26\x20\x01\x21".$point($public['x'])."\x22".$point($public['y']);
        $proof = "\xa3\x63fmt\x64none\x67attStmt\xa0\x68authData".$bytes($about);

        return $this->postJson('/user/passkeys', ['name' => $name, 'credential' => ['id' => self::text($this->id), 'rawId' => self::text($this->id), 'type' => 'public-key', 'response' => [
            'clientDataJSON' => self::text(self::said('webauthn.create', $options['challenge'], null)),
            'attestationObject' => self::text($proof),
        ]]]);
    }

    /** Does what a phone does to sign in. Flag 1 is "someone was there", and 4 is "the finger, face or code was right". */
    private function enter(?string $origin = null, int $flags = 5, ?string $challenge = null): TestResponse
    {
        $options = $this->getJson('/passkeys/login/options')->assertOk()->json('options');
        $about = hash('sha256', self::domain(), true).chr($flags).pack('N', 0);
        $said = self::said('webauthn.get', $challenge ?? $options['challenge'], $origin);
        openssl_sign($about.hash('sha256', $said, true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        return $this->postJson('/passkeys/login', ['credential' => ['id' => self::text($this->id), 'rawId' => self::text($this->id), 'type' => 'public-key', 'response' => [
            'clientDataJSON' => self::text($said), 'authenticatorData' => self::text($about), 'signature' => self::text($signature), 'userHandle' => self::text($this->user->getPasskeyUserHandle()),
        ]]]);
    }

    private function addAndLeave(): void
    {
        $this->actingAs($this->user);
        Livewire::test(Passkeys::class)->set('password', 'password')->call('start')->assertHasNoErrors();
        $this->add()->assertSuccessful();
        session()->forget('auth.password_confirmed_at');
        auth()->logout();
    }

    public function test_adding_one_needs_the_password_each_time(): void
    {
        $this->actingAs($this->user)->getJson('/user/passkeys/options')->assertStatus(423);
        $page = Livewire::test(Passkeys::class)->assertDontSee('Add this phone or computer');
        $page->set('password', 'wrong')->call('start')->assertHasErrors('password');
        $this->getJson('/user/passkeys/options')->assertStatus(423);

        $page->set('password', 'password')->call('start')->assertHasNoErrors()->assertSee('Add this phone or computer');
        $this->add('Blue phone')->assertSuccessful();
        $page->call('added')->assertSee('Blue phone')->assertSee('Not used yet.')->assertDontSee('Add this phone or computer');
        Notification::assertSentTo($this->user, FamilyMail::class, fn ($mail) => str_contains($mail->toMail($this->user)->render(), 'Blue phone'));
        $this->getJson('/user/passkeys/options')->assertStatus(423);
    }

    public function test_signing_in_with_it_does_not_ask_for_a_password_or_a_code(): void
    {
        $this->addAndLeave();
        app(EnableTwoFactorAuthentication::class)($this->user, true);
        $this->user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->get('/login')->assertOk()->assertSee('Sign in with a passkey');
        $this->get('/people')->assertRedirect('/login');
        $this->enter()->assertOk()->assertJson(['redirect' => url('/people')]);
        $this->assertAuthenticatedAs($this->user);
        $this->assertNotNull($this->user->passkeys()->first()->last_used_at);

        // The password still works, and still asks for the code.
        $this->post('/logout');
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
    }

    public function test_it_is_refused_when_something_is_not_right(): void
    {
        $this->addAndLeave();
        $this->enter('https://copy.example.org')->assertUnprocessable();
        $this->enter(flags: 1)->assertUnprocessable();
        $this->enter(challenge: self::text(random_bytes(32)))->assertUnprocessable();
        $right = $this->key;
        $this->key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $this->enter()->assertUnprocessable();
        $this->assertGuest();
        $this->key = $right;
        // The site also opens with "www." before its name.
        $this->enter(config('passkeys.allowed_origins')[1])->assertOk();
    }

    public function test_a_removed_passkey_no_longer_opens_the_account(): void
    {
        $this->addAndLeave();
        $id = $this->user->passkeys()->value('id');
        $this->actingAs(User::factory()->create());
        Livewire::test(Passkeys::class)->call('remove', $id)->assertNotFound();
        $this->assertSame(1, $this->user->passkeys()->count());

        Livewire::actingAs($this->user)->test(Passkeys::class)->assertSee('My phone')->call('remove', $id)->assertDontSee('My phone');
        auth()->logout();
        $this->enter()->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_who_has_to_use_two_steps_still_switches_it_on(): void
    {
        $this->user->forceFill(['role' => 'admin'])->save();
        $this->addAndLeave();
        config(['family.two_step' => 'admins']);
        $this->enter()->assertOk();
        $this->get('/people')->assertRedirect('/two-step');
        Livewire::test(TwoStep::class)->assertSee('your account needs this');
    }

    public function test_someone_who_waits_cannot_add_one_yet(): void
    {
        $this->user->forceFill(['approved_at' => null])->save();
        $this->actingAs($this->user)->get('/passkeys')->assertRedirect('/waiting');
    }
}
