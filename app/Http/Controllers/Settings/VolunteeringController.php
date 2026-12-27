<?php

namespace App\Http\Controllers\Settings;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ApplyForRoleRequest;
use App\Http\Requests\Settings\UpdateSkillsRequest;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use App\Notifications\ApplicationReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class VolunteeringController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $held = $user->roles()->pluck('roles.id');
        $pending = $user->roleApplications()->pending()->pluck('role_id');

        return Inertia::render('settings/Volunteering', [
            'roles' => Role::query()->openToApplications()->orderBy('name')->get()->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'state' => match (true) {
                    $held->contains($role->id) => 'held',
                    $pending->contains($role->id) => 'pending',
                    default => 'open',
                },
            ]),
            'skills' => Skill::query()->orderBy('name')->get(['id', 'name', 'description']),
            'mySkills' => $user->skills()->pluck('skills.id'),
        ]);
    }

    public function updateSkills(UpdateSkillsRequest $request): RedirectResponse
    {
        $request->user()->skills()->sync($request->validated('skills', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your skills are saved.')]);

        return back();
    }

    public function apply(ApplyForRoleRequest $request): RedirectResponse
    {
        $application = $request->user()->roleApplications()->create($request->validated());

        Notification::send(User::permission(Permission::ReviewApplications)->get(), new ApplicationReceived($application));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thank you! An organiser will review your offer.')]);

        return back();
    }

    public function withdraw(Request $request, Role $role): RedirectResponse
    {
        $request->user()->roleApplications()->pending()->where('role_id', $role->id)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your offer is withdrawn.')]);

        return back();
    }
}
