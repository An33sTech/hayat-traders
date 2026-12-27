<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::query()
            ->with('user')
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', '%'.trim((string) $request->action).'%'))
            ->when($request->filled('date'), function ($q) use ($request) {
                $date = CarbonImmutable::parse($request->input('date'));
                $q->whereBetween('created_at', [$date->startOfDay(), $date->endOfDay()]);
            })
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name', 'username']),
        ]);
    }
}
