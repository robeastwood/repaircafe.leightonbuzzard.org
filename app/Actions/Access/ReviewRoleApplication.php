<?php

namespace App\Actions\Access;

use App\Enums\ApplicationStatus;
use App\Models\RoleApplication;
use App\Models\User;
use App\Notifications\ApplicationReviewed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReviewRoleApplication
{
    public function approve(User $reviewer, RoleApplication $application): void
    {
        $this->review($reviewer, $application, ApplicationStatus::Approved);
    }

    public function decline(User $reviewer, RoleApplication $application): void
    {
        $this->review($reviewer, $application, ApplicationStatus::Declined);
    }

    private function review(User $reviewer, RoleApplication $application, ApplicationStatus $decision): void
    {
        Gate::forUser($reviewer)->authorize('review', $application);

        DB::transaction(function () use ($reviewer, $application, $decision) {
            $locked = RoleApplication::query()
                ->with(['role.permissions', 'user'])
                ->lockForUpdate()
                ->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::Pending) {
                throw ValidationException::withMessages([
                    'application' => __('This application has already been reviewed.'),
                ]);
            }

            if ($decision === ApplicationStatus::Approved) {
                Gate::forUser($reviewer)->authorize('assign', $locked->role);

                $locked->user->assignRole($locked->role);
            }

            $locked->status = $decision;
            $locked->reviewer()->associate($reviewer);
            $locked->reviewed_at = now();
            $locked->save();

            $locked->user->notify(new ApplicationReviewed($locked->withoutRelations()));
        });

        $application->refresh();
    }
}
