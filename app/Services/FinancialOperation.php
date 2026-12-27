<?php

namespace App\Services;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** One transaction for the operation receipt, business writes and audit records. */
class FinancialOperation
{
    public static function run(Request $request, Closure $operation): mixed
    {
        $key = strtolower($request->validate([
            '_operation_key' => ['required', 'string', 'uuid'],
        ])['_operation_key']);
        $userId = $request->user()?->getAuthIdentifier();
        abort_if($userId === null, 401);

        return DB::transaction(function () use ($request, $operation, $key, $userId) {
            try {
                // A concurrent request waits on the unique index. If the first
                // request rolls back, its key disappears and a retry may succeed.
                DB::table('financial_operation_keys')->insert([
                    'user_id' => $userId,
                    'operation_key' => $key,
                    'route_name' => $request->route()?->getName() ?? 'unknown',
                    'created_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                abort(409, 'This financial submission was already processed. Check the transaction history before submitting a new operation.');
            }

            return $operation();
        });
    }
}
