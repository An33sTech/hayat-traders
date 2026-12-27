<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\UserSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->with('roles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(Request $request)
    {
        return view('admin.users.create', [
            'roles' => $this->manageableRoles($request),
        ]);
    }

    public function store(StoreUserRequest $request, AuditLogger $auditLogger)
    {
        $data = $request->validated();
        $this->ensureRolesCanBeAssigned($request, $data['roles']);

        $user = DB::transaction(function () use ($request, $data) {
            $roleIds = $data['roles'];
            unset($data['roles']);

            $data['is_active'] = $request->boolean('is_active', true);
            $data['must_change_password'] = $request->boolean('must_change_password', true);
            $data['password'] = Hash::make($data['password']);

            $user = User::create($data);
            $user->roles()->sync($roleIds);

            return $user->load('roles');
        });

        $auditLogger->log('users.created', $user, "User {$user->username} created.", null, $user->only(['name', 'username', 'email', 'phone', 'is_active']));

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function edit(Request $request, User $user)
    {
        $this->ensureOwnerAccountCanBeManaged($request, $user);
        $user->load('roles');

        return view('admin.users.edit', [
            'managedUser' => $user,
            'roles' => $this->manageableRoles($request),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, AuditLogger $auditLogger, UserSessionService $userSessionService)
    {
        $this->ensureOwnerAccountCanBeManaged($request, $user);
        $data = $request->validated();
        $this->ensureRolesCanBeAssigned($request, $data['roles']);

        $ownerRoleId = Role::query()->where('slug', 'owner')->value('id');
        if ($user->hasRole('owner') && $ownerRoleId && ! in_array((int) $ownerRoleId, array_map('intval', $data['roles']), true)) {
            throw ValidationException::withMessages([
                'roles' => 'The Owner role cannot be removed from an owner account.',
            ]);
        }

        $requestedActive = $request->boolean('is_active');
        $passwordChanged = filled($data['password'] ?? null);
        if (! $requestedActive && $request->user()->is($user)) {
            throw ValidationException::withMessages([
                'is_active' => 'You cannot disable your own account.',
            ]);
        }
        if (! $requestedActive && $user->hasRole('owner')) {
            throw ValidationException::withMessages([
                'is_active' => 'An owner account cannot be disabled.',
            ]);
        }

        $old = $user->only(['name', 'username', 'email', 'phone', 'is_active', 'must_change_password']);

        DB::transaction(function () use ($request, $user, $data) {
            $roleIds = $data['roles'];
            unset($data['roles']);

            $data['is_active'] = $request->boolean('is_active');
            $data['must_change_password'] = $request->boolean('must_change_password');

            if (blank($data['password'] ?? null)) {
                unset($data['password']);
            } else {
                $data['password'] = Hash::make($data['password']);
            }

            $user->update($data);
            $user->roles()->sync($roleIds);
        });

        if ($passwordChanged || ! $user->is_active) {
            if ($passwordChanged && $request->user()->is($user)) {
                $request->session()->regenerate(true);
            }

            $exceptSessionId = $request->user()->is($user) ? $request->session()->getId() : null;
            $userSessionService->invalidate($user, $exceptSessionId);
        }

        $auditLogger->log('users.updated', $user, "User {$user->username} updated.", $old, $user->fresh()->only(['name', 'username', 'email', 'phone', 'is_active', 'must_change_password']));

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function toggleStatus(Request $request, User $user, AuditLogger $auditLogger, UserSessionService $userSessionService)
    {
        abort_unless($request->user()->hasPermission('users.toggle'), 403);
        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'You cannot disable your own account.']);
        }

        if ($user->hasRole('owner')) {
            return back()->withErrors(['user' => 'The owner account cannot be disabled.']);
        }

        $old = ['is_active' => $user->is_active];
        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            $userSessionService->invalidate($user);
        }

        $auditLogger->log('users.status_changed', $user, "User {$user->username} status changed.", $old, ['is_active' => $user->is_active]);

        return back()->with('success', $user->is_active ? 'User enabled.' : 'User disabled.');
    }

    public function resetTwoFactor(
        Request $request,
        User $user,
        AuditLogger $auditLogger,
        UserSessionService $userSessionService
    ) {
        abort_unless($request->user()->hasRole('owner'), 403, 'Only owners can reset two-factor authentication.');

        if ($request->user()->is($user)) {
            abort(403, 'You cannot reset your own two-factor authentication via admin reset. Use the Security & Two-Factor Authentication page.');
        }

        if ($user->hasRole('owner')) {
            abort(403, 'An owner account cannot be reset by another user.');
        }

        $request->validate([
            'admin_password' => ['required', 'string'],
        ]);

        if (! Hash::check($request->input('admin_password'), $request->user()->password)) {
            throw ValidationException::withMessages([
                'admin_password' => 'The provided password confirmation is incorrect.',
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->saveQuietly();

        $userSessionService->invalidate($user);

        $auditLogger->log(
            'auth.two_factor_reset_by_admin',
            $user,
            "Two-factor authentication reset by owner {$request->user()->username} for user {$user->username}.",
            ['two_factor_confirmed' => true],
            ['two_factor_confirmed' => false]
        );

        return back()->with('success', "Two-factor authentication has been reset for {$user->name}. All active sessions have been terminated.");
    }

    private function manageableRoles(Request $request)
    {
        $roles = Role::query()->with('permissions')->orderBy('name')->get();

        if ($request->user()?->hasRole('owner')) {
            return $roles;
        }

        $actor = $request->user();

        return $roles->filter(function (Role $role) use ($actor) {
            if ($role->slug === 'owner') {
                return false;
            }

            // A non-owner may only delegate permissions they already possess.
            return $role->permissions->every(
                fn ($permission) => $actor?->hasPermission($permission->slug) ?? false
            );
        })->values();
    }

    private function ensureRolesCanBeAssigned(Request $request, array $roleIds): void
    {
        if ($request->user()?->hasRole('owner')) {
            return;
        }

        $actor = $request->user();
        $roles = Role::query()->with('permissions')->whereIn('id', $roleIds)->get();

        if ($roles->count() !== count(array_unique(array_map('intval', $roleIds)))) {
            throw ValidationException::withMessages([
                'roles' => 'One or more selected roles are invalid.',
            ]);
        }

        foreach ($roles as $role) {
            if ($role->slug === 'owner' || $role->permissions->contains(
                fn ($permission) => ! ($actor?->hasPermission($permission->slug) ?? false)
            )) {
                throw ValidationException::withMessages([
                    'roles' => 'You cannot assign a role containing permissions you do not have.',
                ]);
            }
        }
    }

    private function ensureOwnerAccountCanBeManaged(Request $request, User $target): void
    {
        if ($target->hasRole('owner') && ! $request->user()?->hasRole('owner')) {
            abort(403, 'Only an owner can modify another owner account.');
        }
    }
}
