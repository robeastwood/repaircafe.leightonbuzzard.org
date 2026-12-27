<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Access\ReviewRoleApplication;
use App\Enums\ApplicationStatus;
use App\Enums\Attendance;
use App\Http\Controllers\Controller;
use App\Models\RoleApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RoleApplication::class);

        $applications = RoleApplication::query()
            ->pending()
            ->with([
                'role.permissions',
                'user' => fn ($query) => $query
                    ->with('skills')
                    // How often they have already helped, for people from the old site.
                    ->withCount(['events as helped_count' => fn ($query) => $query
                        ->where('event_user.attendance', '!=', Attendance::Visiting)
                        ->where('starts_at', '<', now())]),
            ])
            ->oldest()
            ->oldest('id')
            ->get();

        return Inertia::render('admin/Applications', [
            'applications' => $applications->map(fn (RoleApplication $application) => [
                'id' => $application->id,
                'role' => $application->role->name,
                'message' => $application->message,
                'created_at' => $application->created_at,
                'name' => $application->user->name,
                'email' => $application->user->email,
                'is_verified' => $application->user->hasVerifiedEmail(),
                'skills' => $application->user->skills->pluck('name')->sort()->values(),
                'helped_count' => $application->user->getAttribute('helped_count'),
                'can_approve' => $request->user()->can('assign', $application->role),
            ]),
        ]);
    }

    public function review(Request $request, ReviewRoleApplication $review): RedirectResponse
    {
        Gate::authorize('viewAny', RoleApplication::class);

        $input = $request->validate([
            'decision' => ['required', Rule::enum(ApplicationStatus::class)->except(ApplicationStatus::Pending)],
            'applications' => ['required', 'array', 'max:200'],
            'applications.*' => ['integer'],
        ]);
        $approves = $input['decision'] === ApplicationStatus::Approved->value;

        $count = DB::transaction(function () use ($request, $review, $input, $approves) {
            // Leaves out any that someone else has reviewed in the meantime.
            $applications = RoleApplication::query()->pending()->whereKey($input['applications'])->get();

            foreach ($applications as $application) {
                $approves
                    ? $review->approve($request->user(), $application)
                    : $review->decline($request->user(), $application);
            }

            return $applications->count();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $approves
            ? trans_choice('{0} These were already reviewed.|{1} The offer is approved.|[2,*] :count offers are approved.', $count)
            : trans_choice('{0} These were already reviewed.|{1} The offer is declined.|[2,*] :count offers are declined.', $count)]);

        return back();
    }
}
