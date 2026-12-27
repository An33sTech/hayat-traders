<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;

class LogTwoFactorSecurityEvents
{
    public function __construct(
        protected AuditLogger $auditLogger
    ) {}

    public function handleFailed(TwoFactorAuthenticationFailed $event): void
    {
        $this->auditLogger->log(
            'auth.two_factor_challenge_failed',
            $event->user instanceof User ? $event->user : null,
            'Two-factor authentication challenge failed.'
        );
    }

    public function handleValidCode(ValidTwoFactorAuthenticationCodeProvided $event): void
    {
        if (request()->filled('recovery_code')) {
            $this->auditLogger->log(
                'auth.two_factor_recovery_code_used',
                $event->user instanceof User ? $event->user : null,
                'User authenticated using a two-factor recovery code.'
            );
        }
    }

    public function handleConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->auditLogger->log(
            'auth.two_factor_enabled',
            $event->user instanceof User ? $event->user : null,
            'User enabled two-factor authentication.'
        );
    }
}
