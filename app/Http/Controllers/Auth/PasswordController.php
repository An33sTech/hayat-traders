<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\UserSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.change-password');
    }

    public function update(Request $request, AuditLogger $auditLogger, UserSessionService $userSessionService)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        // Destroy the previous session identifier and invalidate every other
        // remembered/database session so a changed password takes effect everywhere.
        $request->session()->regenerate(true);
        $userSessionService->invalidate($user, $request->session()->getId());

        $auditLogger->log('auth.password_changed', $user, 'User changed their password.');

        return redirect()->route('dashboard')->with('success', 'Password updated successfully.');
    }
}
