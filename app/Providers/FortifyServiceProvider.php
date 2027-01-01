<?php

namespace App\Providers;

use App\Http\Requests\Auth\LoginRequest as CustomLoginRequest;
use App\Http\Requests\Auth\TwoFactorLoginRequest as CustomTwoFactorLoginRequest;
use App\Listeners\LogTwoFactorSecurityEvents;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest as FortifyTwoFactorLoginRequest;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Fortify::ignoreRoutes();

        $this->app->bind(
            FortifyLoginRequest::class,
            CustomLoginRequest::class
        );

        $this->app->bind(
            FortifyTwoFactorLoginRequest::class,
            CustomTwoFactorLoginRequest::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Use the configured origin, even when the request has a different Host header.
        ResetPassword::createUrlUsing(fn (User $user, string $token) =>
            rtrim(config('app.url'), '/').route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false)
        );

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::authenticateUsing(function (Request $request) {
            $login = (string) ($request->input('login') ?? $request->input('email') ?? $request->input('username'));
            $password = (string) $request->input('password');

            if ($login === '' || $password === '') {
                return null;
            }

            $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

            $user = User::query()
                ->where($field, $login)
                ->first();

            if ($user && Hash::check($password, $user->password)) {
                if (! $user->is_active) {
                    return null;
                }

                return $user;
            }

            return null;
        });

        RateLimiter::for('login', function (Request $request) {
            $login = (string) ($request->input('login') ?? $request->input('email') ?? $request->input('username'));
            $normalizedLogin = Str::lower(trim($login));
            $ip = (string) $request->ip();

            $userKey = 'login:user:'.hash('sha256', $normalizedLogin.'|'.$ip);
            $ipKey = 'login:ip:'.hash('sha256', $ip);

            return [
                Limit::perMinute(5)->by($userKey),
                Limit::perMinute(20)->by($ipKey),
            ];
        });

        RateLimiter::for('two-factor', function (Request $request) {
            $userId = (string) $request->session()->get('login.id');
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(5)->by('2fa:user:'.$userId.'|'.$ip),
                Limit::perMinute(20)->by('2fa:ip:'.$ip),
            ];
        });

        Event::listen(TwoFactorAuthenticationFailed::class, [LogTwoFactorSecurityEvents::class, 'handleFailed']);
        Event::listen(ValidTwoFactorAuthenticationCodeProvided::class, [LogTwoFactorSecurityEvents::class, 'handleValidCode']);
        Event::listen(TwoFactorAuthenticationConfirmed::class, [LogTwoFactorSecurityEvents::class, 'handleConfirmed']);
    }
}
