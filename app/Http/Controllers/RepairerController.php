<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\AssignRepairer;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RepairerController extends Controller
{
    public function __invoke(Request $request, Event $event, Item $item, AssignRepairer $assignRepairer): RedirectResponse
    {
        $booking = $item->bookings()->whereBelongsTo($event)->firstOrFail();

        Gate::authorize('viewAny', Item::class);

        $request->validate(['repairer_id' => ['present', 'nullable', 'integer', Rule::exists(User::class, 'id')]]);

        $repairer = $request->filled('repairer_id')
            ? User::query()->findOrFail($request->integer('repairer_id'))
            : null;

        Gate::authorize('assignRepairer', [$booking, $repairer]);

        $assignRepairer->handle($request->user(), $event, $booking, $repairer);

        return back();
    }
}
