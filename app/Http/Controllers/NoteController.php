<?php

namespace App\Http\Controllers;

use App\Http\Requests\Items\UpdateNoteRequest;
use App\Models\Item;
use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class NoteController extends Controller
{
    public function update(UpdateNoteRequest $request, Item $item, Note $note): RedirectResponse
    {
        $note->update(['note' => $request->input('note') ?? '']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The note is changed.')]);

        return back();
    }

    /**
     * Gone for good, as the point may be to remove someone's details.
     */
    public function destroy(Item $item, Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $note->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The note is deleted.')]);

        return back();
    }
}
