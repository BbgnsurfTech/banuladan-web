<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Notifications\FamilyMail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;
use Laravel\Passkeys\Events\PasskeyRegistered;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Phones are shared. So signing out also empties what the browser kept, such as the small pictures of relatives.
        $this->app->singleton(LogoutResponse::class, fn () => new class implements LogoutResponse
        {
            public function toResponse($request)
            {
                return redirect(Fortify::redirects('logout', route('login')))->with('status', __('You are signed out.'))->header('Clear-Site-Data', '"cache"');
            }
        });
    }

    public function boot(): void
    {
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView('auth.login');
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::verifyEmailView(fn () => redirect()->route('waiting'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));

        Fortify::twoFactorChallengeView('auth.two-factor');
        // The site has its own page for this (App\Livewire\TwoStep), which asks for the password itself.
        Fortify::confirmPasswordView(fn () => redirect()->route('two-step'));
        // Easy to read from paper: no capitals, and nothing that looks like something else.
        Fortify::generateRecoveryCodesUsing(fn () => implode('-', str_split(collect(range(1, 12))->map(fn () => 'abcdefghjkmnpqrstuvwxyz23456789'[random_int(0, 30)])->implode(''), 4)));

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by((string) $request->session()->get('login.id')));
        RateLimiter::for('passkeys', fn (Request $request) => Limit::perMinute(10)->by(($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip()));
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });

        // If somebody else did this, the member should know.
        Event::listen(fn (PasskeyRegistered $event) => FamilyMail::deliver($event->user, fn () => ['subject' => __('A passkey was added'), 'lines' => [__('Your account can now be opened with the passkey “:name”.', ['name' => $event->passkey->name]), __('If this was not you, remove it, change your password and tell an administrator.')], 'button' => __('See your passkeys'), 'url' => route('passkeys')]));
    }
}
