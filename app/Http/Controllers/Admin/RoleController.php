<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('name')->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function create(Request $request)
    {
        return view('admin.roles.create', [
            'permissionGroups' => $this->assignablePermissions($request->user())
                ->groupBy('group'),
        ]);
    }

    public function store(StoreRoleRequest $request, AuditLogger $auditLogger)
    {
        $this->ensurePermissionsCanBeAssigned($request->user(), $request->input('permissions', []));

        $role = DB::transaction(function () use ($request) {
            $data = $request->safe()->except('permissions');
            $data['is_system'] = false;
            $role = Role::create($data);
            $role->permissions()->sync($request->input('permissions', []));

            return $role;
        });

        $auditLogger->log('roles.created', $role, "Role {$role->name} created.");

        return redirect()->route('admin.roles.index')->with('success', 'Role created successfully.');
    }

    public function edit(Request $request, Role $role)
    {
        if (! $request->user()->hasRole('owner') && $role->is_system) {
            abort(403);
        }

        $role->load('permissions');

        return view('admin.roles.edit', [
            'managedRole' => $role,
            'permissionGroups' => $this->assignablePermissions($request->user())
                ->groupBy('group'),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role, AuditLogger $auditLogger)
    {
        if ($role->slug === 'owner') {
            return back()->withErrors(['role' => 'The owner role is protected and cannot be edited.']);
        }

        if (! $request->user()->hasRole('owner') && $role->is_system) {
            abort(403);
        }

        $this->ensurePermissionsCanBeAssigned($request->user(), $request->input('permissions', []));

        $old = $role->only(['name', 'slug', 'description']);

        DB::transaction(function () use ($request, $role) {
            $data = $request->safe()->except('permissions');

            // System role slugs are referenced by authorization logic and seeders.
            // Keep them stable even when the owner edits the display name or permissions.
            if ($role->is_system) {
                $data['slug'] = $role->slug;
            }

            $role->update($data);
            $role->permissions()->sync($request->input('permissions', []));
        });

        $auditLogger->log('roles.updated', $role, "Role {$role->name} updated.", $old, $role->fresh()->only(['name', 'slug', 'description']));

        return redirect()->route('admin.roles.index')->with('success', 'Role updated successfully.');
    }

    private function assignablePermissions(User $user): Collection
    {
        if ($user->hasRole('owner')) {
            return Permission::orderBy('group')->orderBy('name')->get();
        }

        $user->loadMissing('roles.permissions');
        $permissionIds = $user->roles
            ->flatMap(fn (Role $role) => $role->permissions)
            ->pluck('id')
            ->unique()
            ->values();

        return Permission::query()
            ->whereIn('id', $permissionIds)
            ->orderBy('group')
            ->orderBy('name')
            ->get();
    }

    private function ensurePermissionsCanBeAssigned(User $user, array $requestedPermissionIds): void
    {
        if ($user->hasRole('owner') || $requestedPermissionIds === []) {
            return;
        }

        $allowedIds = $this->assignablePermissions($user)->pluck('id')->map(fn ($id) => (int) $id);
        $requestedIds = collect($requestedPermissionIds)->map(fn ($id) => (int) $id)->unique();

        if ($requestedIds->diff($allowedIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'permissions' => 'You can only assign permissions that you already have.',
            ]);
        }
    }
}
