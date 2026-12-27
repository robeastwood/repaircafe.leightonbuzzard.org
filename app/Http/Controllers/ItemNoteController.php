<?php

namespace App\Http\Controllers;

use App\Actions\Items\RecordRepairNote;
use App\Http\Requests\Items\StoreNoteRequest;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ItemNoteController extends Controller
{
    public function __invoke(StoreNoteRequest $request, Item $item, RecordRepairNote $recordRepairNote): RedirectResponse
    {
        $recordRepairNote->handle($item, $request->user(), $request->input('note'), $request->status());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Added to the repair history.')]);

        return back();
    }
}
