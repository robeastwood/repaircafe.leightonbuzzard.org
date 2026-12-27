<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Access\SaveRole;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveRoleRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Role::class);

        $roles = Role::query()->with('permissions')->withCount('users')->orderBy('name')->get();

        return Inertia::render('admin/roles/Index', [
            'roles' => $roles->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'is_open_to_applications' => $role->is_open_to_applications,
                'users_count' => $role->users_count,
                'can_update' => $request->user()->can('update', $role),
            ]),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Role::class);

        return Inertia::render('admin/roles/Create', ['permissions' => $this->permissionOptions($request->user())]);
    }

    public function store(SaveRoleRequest $request, SaveRole $saveRole): RedirectResponse
    {
        $saveRole->handle($request->user(), new Role, $request->roleAttributes(), $request->permissions());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The role is added.')]);

        return to_route('admin.roles.index');
    }

    public function edit(Request $request, Role $role): Response
    {
        Gate::authorize('update', $role);

        return Inertia::render('admin/roles/Edit', [
            'role' => [
                ...$role->only(['id', 'name', 'description', 'is_open_to_applications']),
                'permissions' => $role->permissionNames(),
                'users_count' => $role->users()->count(),
            ],
            'permissions' => $this->permissionOptions($request->user()),
        ]);
    }

    public function update(SaveRoleRequest $request, Role $role, SaveRole $saveRole): RedirectResponse
    {
        $saveRole->handle($request->user(), $role, $request->roleAttributes(), $request->permissions());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your changes are saved.')]);

        return to_route('admin.roles.index');
    }

    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('delete', $role);

        $role->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The role is deleted.')]);

        return to_route('admin.roles.index');
    }

    /**
     * @return list<array{value: string, label: string, can_grant: bool}>
     */
    private function permissionOptions(User $user): array
    {
        return array_map(fn (Permission $permission) => [
            'value' => $permission->value,
            'label' => $permission->label(),
            'can_grant' => $user->can($permission),
        ], Permission::cases());
    }
}
