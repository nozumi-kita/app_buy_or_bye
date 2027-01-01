<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Email;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Email::defaults(function () {
            $email = Rule::email()->rfcCompliant(strict: true);

            return $this->app->isProduction()
                ? $email->validateMxRecord()
                : $email;
        });

        Password::defaults(function () {
            return $this->app->isProduction()
                ? Password::min(15)->uncompromised()
                : Password::min(8);
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('register-verify', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('items.store', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?? $request->ip());
        });

        RateLimiter::for('items.update', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?? $request->ip());
        });

        RateLimiter::for('password.email', function (Request $request) {
            $email = $request->input('email');

            return [
                Limit::perMinute(5)->by('ip-minute:'.$request->ip()),
                Limit::perHour(10)->by('ip-hour:'.$request->ip()),
                Limit::perHour(5)->by('email:'.(is_string($email) ? Str::lower($email) : $request->ip())),
            ];
        });

        RateLimiter::for('password.update', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('guest-login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('account.destroy', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()->id);
        });

        RateLimiter::for('account.update', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()->id);
        });

        RateLimiter::for('account.email.verify', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()->id);
        });

        RateLimiter::for('account.email.update', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()->id);
        });

        RateLimiter::for('account.password.update', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()->id);
        });

        Gate::define('access-admin', function (User $user) {
            return $user->isAdmin()
                ? Response::allow()
                : Response::denyAsNotFound();
        });
    }
}
