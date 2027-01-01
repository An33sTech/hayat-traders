<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\UserSessionService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordRecoveryController extends Controller
{
    public function send(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:190']]);

        // Keep the response independent of account status and mail delivery time.
        defer(function () use ($data) {
            if (app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true)) {
                Log::error('Password recovery requires a delivery mailer in production.');

                return;
            }

            try {
                Password::sendResetLink($data + ['is_active' => true]);
            } catch (TransportExceptionInterface $exception) {
                Log::error('Password reset email delivery failed.', ['type' => $exception::class]);
            }
        });

        return to_route('password.request')->with('status',
            'If this email belongs to an active account, you will receive a reset link. Check your inbox and spam folder.');
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->string('email'),
        ]);
    }

    public function reset(Request $request, AuditLogger $audit, UserSessionService $sessions)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        // Serialize competing submissions before checking and consuming the token.
        $status = DB::transaction(fn () => Password::reset($data + [
            'is_active' => true,
            fn ($query) => $query->lockForUpdate(),
        ], function (User $user, string $password) use ($audit, $sessions) {
            $user->forceFill([
                'password' => Hash::make($password),
                'must_change_password' => false,
            ])->save();
            $sessions->invalidate($user);
            $audit->log('auth.password_reset', $user, 'Password reset by email.');
            event(new PasswordReset($user));
        }));

        if ($status !== Password::PASSWORD_RESET) {
            return to_route('password.request')->withErrors(['email' => 'This reset link is invalid or has expired. Request a new link.']);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('status', 'Password reset successfully. Sign in with your new password.');
    }
}
