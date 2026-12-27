<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\UserSessionService;
use Illuminate\Http\Request;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Fortify;

class TwoFactorSecurityController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isPendingConfirmation = $user->two_factor_secret && ! $user->two_factor_confirmed_at;

        $qrCodeSvg = null;
        $manualKey = null;

        if ($isPendingConfirmation) {
            $qrCodeSvg = $user->twoFactorQrCodeSvg();
            $manualKey = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
        }

        $recoveryCodes = session('recovery_codes', []);

        return view('security.two-factor', [
            'user' => $user,
            'isPendingConfirmation' => $isPendingConfirmation,
            'qrCodeSvg' => $qrCodeSvg,
            'manualKey' => $manualKey,
            'recoveryCodes' => $recoveryCodes,
        ]);
    }

    public function enable(Request $request, EnableTwoFactorAuthentication $enable)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $enable($request->user());

        return redirect()->route('security.two-factor')
            ->with('status', 'two-factor-setup-initiated');
    }

    public function confirm(
        Request $request,
        ConfirmTwoFactorAuthentication $confirm,
        UserSessionService $userSessionService,
        AuditLogger $auditLogger
    ) {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user();
        $confirm($user, $request->input('code'));

        $userSessionService->invalidate($user, $request->session()->getId());

        $recoveryCodes = $user->recoveryCodes();
        session()->flash('recovery_codes', $recoveryCodes);

        return redirect()->route('security.two-factor')
            ->with('success', 'Two-Factor Authentication is now enabled. Please store your recovery codes in a secure place.');
    }

    public function disable(
        Request $request,
        DisableTwoFactorAuthentication $disable,
        UserSessionService $userSessionService,
        AuditLogger $auditLogger
    ) {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            $request->validate([
                'current_password' => ['required', 'current_password'],
            ]);
        }

        $disable($user);

        $userSessionService->invalidate($user, $request->session()->getId());

        $auditLogger->log('auth.two_factor_disabled', $user, 'User disabled two-factor authentication.');

        return redirect()->route('security.two-factor')
            ->with('success', 'Two-Factor Authentication has been disabled.');
    }

    public function regenerateRecoveryCodes(
        Request $request,
        GenerateNewRecoveryCodes $generate,
        UserSessionService $userSessionService,
        AuditLogger $auditLogger
    ) {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            abort(400, 'Two-factor authentication is not enabled.');
        }

        $generate($user);

        $userSessionService->invalidate($user, $request->session()->getId());

        $recoveryCodes = $user->recoveryCodes();
        session()->flash('recovery_codes', $recoveryCodes);

        $auditLogger->log('auth.two_factor_recovery_codes_regenerated', $user, 'User regenerated two-factor recovery codes.');

        return redirect()->route('security.two-factor')
            ->with('success', 'New recovery codes generated. All previous recovery codes have been invalidated.');
    }
}
