<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PowerSource;
use App\Enums\ReferenceList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveReferenceDataRequest;
use App\Models\Category;
use App\Models\Skill;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReferenceDataController extends Controller
{
    public function index(Request $request, ReferenceList $list): Response
    {
        Gate::authorize('viewAny', $list->model());

        $entries = $list->model()::query()
            ->when($list->keepsRemoved(), fn ($query) => $query->withoutGlobalScopes())
            ->withCount($list->usedBy())
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/Lists', [
            'list' => $list,
            'entries' => $entries->map(fn (Venue|Category|Skill $entry) => [
                'id' => $entry->id,
                'name' => $entry->name,
                'description' => $entry->description,
                'powered' => $list === ReferenceList::Categories ? $entry->getAttribute('powered') : null,
                'used_count' => $entry->getAttribute($list->usedBy().'_count'),
                'is_removed' => $list->keepsRemoved() && $entry->getAttribute('deleted_at') !== null,
            ]),
            'powerSources' => $list === ReferenceList::Categories ? PowerSource::options() : [],
            'keepsRemoved' => $list->keepsRemoved(),
            'canRestore' => $list->keepsRemoved() && $request->user()->can('restore', new ($list->model())),
        ]);
    }

    public function store(SaveReferenceDataRequest $request, ReferenceList $list): RedirectResponse
    {
        $list->model()::query()->create($request->validated());

        return $this->saved();
    }

    public function update(SaveReferenceDataRequest $request, ReferenceList $list, int $id): RedirectResponse
    {
        $list->model()::query()->findOrFail($id)->update($request->validated());

        return $this->saved();
    }

    public function destroy(ReferenceList $list, int $id): RedirectResponse
    {
        $entry = $list->model()::query()->findOrFail($id);

        Gate::authorize('delete', $entry);

        $entry->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name is removed.', ['name' => $entry->name])]);

        return back();
    }

    public function restore(ReferenceList $list, int $id): RedirectResponse
    {
        abort_unless($list->keepsRemoved(), 404);

        $entry = $list->model()::query()->withoutGlobalScopes()->findOrFail($id);

        Gate::authorize('restore', $entry);

        if (! $entry instanceof Skill) {
            $entry->restore();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name is back in use.', ['name' => $entry->name])]);

        return back();
    }

    private function saved(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your changes are saved.')]);

        return back();
    }
}
