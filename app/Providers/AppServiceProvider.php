<?php

namespace App\Providers;

use App\Http\Middleware\AdminsOnly;
use App\Http\Middleware\MembersOnly;
use App\Models\Device;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\Kinship;
use App\Support\Pictures;
use App\Support\Settings;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(Kinship::class);
        $this->app->scoped(Pictures::class);
        $this->app->singleton(Settings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app(Settings::class)->apply();
        // The language of a visitor replaces app.locale later on. This stays the language of the site.
        config(['family.locale' => config('app.locale')]);
        Password::defaults(fn () => app()->isProduction() ? Password::min(10)->uncompromised() : Password::min(8));
        URL::forceHttps(app()->isProduction());
        // The next reader of this phone must not get what is meant for the one who leaves.
        Event::listen(function (Logout $event) {
            if ($event->user instanceof User) {
                Device::here($event->user)?->delete();
            }
        });
        // Livewire checks these again on every action, not only when the page opens.
        Livewire::addPersistentMiddleware([MembersOnly::class, AdminsOnly::class]);
        ResetPassword::toMailUsing(fn ($user, string $token) => FamilyMail::message($user, [
            'subject' => __('Choose a new password'),
            'lines' => [__('Use this button to choose a new password. It works for one hour. If you did not ask for it, do nothing.')],
            'button' => __('Choose a new password'),
            'url' => route('password.reset', ['token' => $token, 'email' => $user->email]),
        ]));
        VerifyEmail::toMailUsing(fn ($user, string $url) => FamilyMail::message($user, [
            'subject' => __('Confirm your email address'),
            'lines' => [__('Press the button so that we know this address is yours.')],
            'button' => __('Confirm my email'),
            'url' => $url,
        ]));
        Model::shouldBeStrict(! app()->isProduction());
    }
}
