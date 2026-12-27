<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserSessionService
{
    /**
     * Invalidate remembered logins and, when database sessions are enabled,
     * remove the user's server-side sessions. The current session can be kept
     * when a user changes their own password.
     */
    public function invalidate(User $user, ?string $exceptSessionId = null): int
    {
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') !== 'database') {
            return 0;
        }

        $table = (string) config('session.table', 'sessions');
        $connection = (string) (config('session.connection') ?: config('database.default'));
        if ($table === '' || ! Schema::connection($connection)->hasTable($table)) {
            return 0;
        }

        $query = DB::connection($connection)->table($table)->where('user_id', $user->getKey());

        if ($exceptSessionId !== null && $exceptSessionId !== '') {
            $query->where('id', '!=', $exceptSessionId);
        }

        return $query->delete();
    }
}
