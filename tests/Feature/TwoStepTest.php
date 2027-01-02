<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Access;
use App\Livewire\Admin\Joining;
use App\Livewire\TwoStep;
use App\Models\User;
use App\Notifications\FamilyMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoStepTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->user = $this->member(Role::Custodian);
    }

    private function member(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    private function code(User $user): string
    {
        Cache::flush(); // a code works once, and the tests are faster than the clock
        RateLimiter::clear('two-factor');

        return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->fresh()->two_factor_secret));
    }

    /** @return string[] the recovery codes */
    private function switchOn(User $user): array
    {
        $page = Livewire::actingAs($user)->test(TwoStep::class)->set('password', 'password')->call('start')->assertHasNoErrors()->assertSee('Connect your phone');
        $page->set('code', $this->code($user))->call('confirm')->assertHasNoErrors()->assertSee('Keep your recovery codes');
        auth()->logout();

        return $page->get('codes');
    }

    public function test_it_needs_the_password_and_a_right_code(): void
    {
        $page = Livewire::actingAs($this->user)->test(TwoStep::class);
        $page->set('password', 'wrong')->call('start')->assertHasErrors('password');
        $page->call('confirm')->assertStatus(409);
        $this->assertNull($this->user->fresh()->two_factor_secret);

        $page = Livewire::test(TwoStep::class)->set('password', 'password')->call('start')->set('code', '000 00')->call('confirm')->assertHasErrors('code');
        $this->assertFalse($this->user->fresh()->hasEnabledTwoFactorAuthentication());
        // Someone who stopped halfway still signs in with the password alone.
        auth()->logout();
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect('/people');
    }

    public function test_signing_in_asks_for_the_code_and_a_recovery_code_works_once(): void
    {
        $codes = $this->switchOn($this->user);
        $this->assertCount(8, $codes);
        $this->assertMatchesRegularExpression('/^[a-z2-9]{4}-[a-z2-9]{4}-[a-z2-9]{4}$/', $codes[0]);

        $this->post('/login', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/people')->assertRedirect('/login');
        $this->get('/two-factor-challenge')->assertOk()->assertSee('Your second step')->assertSee('autocomplete="one-time-code"', false)->assertSee('name="recovery_code"', false);
        $this->post('/two-factor-challenge', ['code' => '123'])->assertRedirect('/two-factor-challenge')->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post('/two-factor-challenge', ['code' => $this->code($this->user)])->assertRedirect('/people');
        $this->assertAuthenticatedAs($this->user);

        $this->post('/logout');
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => $codes[0]])->assertRedirect('/people');
        $this->assertCount(7, $this->user->fresh()->recoveryCodes());
        Notification::assertSentTo($this->user, FamilyMail::class);

        $this->post('/logout');
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => $codes[0]])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_an_administrator_can_ask_for_it_but_only_after_switching_it_on(): void
    {
        $admin = $this->member(Role::Admin);
        $site = Livewire::actingAs($admin)->test(Joining::class)->set('two_step', 'deciders')->call('save')->assertHasErrors('two_step');
        $this->switchOn($admin);
        $this->actingAs($admin->fresh());
        Livewire::test(Joining::class)->set('two_step', 'deciders')->call('save')->assertHasNoErrors();

        $this->get('/people')->assertOk();
        $this->actingAs($this->member(Role::Member))->get('/people')->assertOk();
        $this->actingAs($this->user)->get('/people')->assertRedirect('/two-step');
        $this->get('/two-step')->assertOk()->assertSee('your account needs this');
        $this->switchOn($this->user);
        $this->actingAs($this->user->fresh())->get('/people')->assertOk();
    }

    public function test_there_is_a_way_back_for_a_lost_phone(): void
    {
        $this->switchOn($this->user);
        Livewire::actingAs($this->user)->test(Access::class)->assertForbidden();
        Livewire::actingAs($this->member(Role::Admin))->test(Access::class)->assertSee('Switch off their two-step sign-in')->call('stopTwoStep', $this->user->id);
        $this->assertFalse($this->user->fresh()->hasEnabledTwoFactorAuthentication());
        Notification::assertSentTo($this->user, FamilyMail::class);

        $this->switchOn($this->user->fresh());
        $this->artisan('family:two-step-off', ['email' => 'nobody@example.com'])->assertFailed();
        $this->artisan('family:two-step-off', ['email' => $this->user->email])->assertSuccessful();
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect('/people');
    }

    public function test_a_member_switches_it_off_with_the_password(): void
    {
        $this->switchOn($this->user);
        $page = Livewire::actingAs($this->user->fresh())->test(TwoStep::class)->assertSee('It is on')->call('stop')->assertHasErrors('password');
        $page->set('password', 'password')->call('newCodes')->assertCount('codes', 8);
        $page->set('password', 'password')->call('stop')->assertHasNoErrors();
        $this->assertNull($this->user->fresh()->two_factor_secret);
    }

    public function test_every_password_can_be_shown(): void
    {
        $this->get('/login')->assertOk()->assertSee('aria-label="Show password"', false)->assertSee('autocomplete="current-password"', false);
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getFilename() !== 'password.blade.php') {
                $this->assertDoesNotMatchRegularExpression('/<input[^>]*type="password"/', file_get_contents($file), $file->getFilename().' needs <x-password>');
            }
        }
    }

    public function test_someone_who_waits_has_no_such_page(): void
    {
        $this->get('/two-step')->assertRedirect('/login');
        $this->user->forceFill(['approved_at' => null])->save();
        $this->actingAs($this->user)->get('/two-step')->assertRedirect('/waiting');
    }
}
