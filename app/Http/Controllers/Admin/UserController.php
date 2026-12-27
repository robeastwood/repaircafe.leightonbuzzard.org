<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Access\ChangeUserRoles;
use App\Actions\Access\SecureUnconfirmedAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $role = $request->integer('role');

        $users = User::query()
            ->with('roles')
            ->withCount('items')
            ->when($search !== '', fn (Builder $query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"))
            ->when($role, fn (Builder $query) => $query->whereHas('roles', fn (Builder $query) => $query->whereKey($role)))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/users/Index', [
            'users' => array_map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_verified' => $user->hasVerifiedEmail(),
                'roles' => $user->roles->pluck('name')->sort()->values(),
                'items_count' => $user->items_count,
            ], $users->items()),
            'pages' => $this->pages($users),
            'filters' => ['search' => $search, 'role' => $role ? (string) $role : ''],
            'roles' => Role::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Request $request, User $user): Response
    {
        Gate::authorize('view', $user);

        $actor = $request->user();
        $user->load(['roles', 'skills'])->loadCount(['items', 'events']);

        return Inertia::render('admin/users/Edit', [
            'person' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_verified' => $user->hasVerifiedEmail(),
                'created_at' => $user->created_at,
                'roles' => $user->roles->pluck('id'),
                'skills' => $user->skills->pluck('name')->sort()->values(),
                'items_count' => $user->items_count,
                'events_count' => $user->events_count,
            ],
            'roles' => Role::query()->with('permissions')->orderBy('name')->get()->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'can_assign' => $actor->can('assign', $role),
            ]),
            'can' => [
                'update' => $actor->can('update', $user),
                'delete' => $actor->can('delete', $user),
            ],
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, ChangeUserRoles $changeUserRoles, SecureUnconfirmedAccount $secureAccount): RedirectResponse
    {
        $wasVerified = $user->hasVerifiedEmail();

        $emailChanged = DB::transaction(function () use ($request, $user, $changeUserRoles) {
            $changeUserRoles->handle(
                $request->user(),
                $user,
                Role::query()->findMany($request->validated('roles', [])),
            );

            $user->fill($request->safe(['name', 'email']));
            $emailChanged = $user->isDirty('email');

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();

            return $emailChanged;
        });

        if ($emailChanged) {
            // Someone who has never got in needs a password as well as a link.
            $wasVerified ? $user->sendEmailVerificationNotification() : $secureAccount->invite($user);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your changes are saved.')]);

        return to_route('admin.users.edit', $user);
    }

    /**
     * Send the link for choosing a password again.
     */
    public function invite(User $user, SecureUnconfirmedAccount $secureAccount): RedirectResponse
    {
        Gate::authorize('update', $user);
        abort_if($user->hasVerifiedEmail(), 404);

        $secureAccount->invite($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The invitation is on its way.')]);

        return back();
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The account is deleted.')]);

        return to_route('admin.users.index');
    }
}
