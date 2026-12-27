<?php

namespace App\Http\Controllers;

use App\Actions\Items\CreateItem;
use App\Enums\ItemStatus;
use App\Enums\Permission;
use App\Enums\PowerSource;
use App\Http\Requests\Items\SaveItemRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\ItemResource;
use App\Models\Category;
use App\Models\Event;
use App\Models\Item;
use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ItemController extends Controller
{
    /**
     * The signed-in person's own items.
     */
    public function index(Request $request): Response
    {
        $items = $request->user()->items()
            ->with(['category', 'bookings.event.venue'])
            ->latest()
            ->latest('id')
            ->get();

        return Inertia::render('items/Index', ['items' => ItemResource::collection($items)]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('items/Create', [
            ...$this->formOptions(),
            'events' => EventResource::collection(Event::query()->upcoming()->with('venue')->get()),
            'eventId' => $request->integer('event') ?: null,
        ]);
    }

    public function store(SaveItemRequest $request, CreateItem $createItem): RedirectResponse
    {
        $event = $request->filled('event_id') ? Event::query()->findOrFail($request->integer('event_id')) : null;

        $item = $createItem->handle($request->user(), $request->itemAttributes(), $event);

        Inertia::flash('toast', ['type' => 'success', 'message' => $event
            ? __('Added and booked in. Your item number is :id.', ['id' => $item->id])
            : __('Added. Your item number is :id.', ['id' => $item->id])]);

        return to_route('items.show', $item);
    }

    public function show(Request $request, Item $item): Response
    {
        Gate::authorize('view', $item);

        $user = $request->user();
        $item->load(['category', 'bookings.event.venue']);

        if ($user->can('viewAny', Item::class)) {
            // Names, which ItemResource shows only when they are loaded.
            $item->load(['user', 'bookings.repairer']);
        }

        return Inertia::render('items/Show', [
            'item' => new ItemResource($item),
            'notes' => $item->notes()->with('user')->latest()->latest('id')->get()->map(fn (Note $note) => [
                'id' => $note->id,
                'note' => $note->note,
                'author' => $note->user?->name,
                'created_at' => $note->created_at,
                'new_status' => $note->changedStatus() ? $note->status_new->label() : null,
            ]),
            'bookableEvents' => $user->can('update', $item)
                ? EventResource::collection(Event::query()->upcoming()->with('venue')
                    ->whereDoesntHave('bookings', fn ($query) => $query->whereBelongsTo($item))->get())
                : [],
            'can' => [
                'update' => $user->can('update', $item),
                'delete' => $user->can('delete', $item),
                'addNote' => $user->can('addNote', $item),
                'updateStatus' => $user->can('updateStatus', $item),
                'take' => $user->can(Permission::FixAtEvents),
                'manageNotes' => $user->can(Permission::ManageItems),
            ],
            'statuses' => ItemStatus::options(),
        ]);
    }

    public function edit(Request $request, Item $item): Response
    {
        Gate::authorize('update', $item);

        $canEditName = $item->user_id === null && $request->user()->can(Permission::ManageItems);

        return Inertia::render('items/Edit', [
            'item' => new ItemResource($item->load('category')),
            // Only items brought by someone without an account have one.
            'canEditVisitorName' => $canEditName,
            'visitorName' => $canEditName ? $item->visitor_name : null,
            ...$this->formOptions($item),
        ]);
    }

    public function update(SaveItemRequest $request, Item $item): RedirectResponse
    {
        $item->fill($request->itemAttributes());

        if ($request->mayChangeVisitorName()) {
            $item->visitor_name = $request->validated('visitor_name');
        }

        $item->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your changes are saved.')]);

        return to_route('items.show', $item);
    }

    public function destroy(Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        DB::transaction(function () use ($item) {
            $item->bookings()->whereNull('checked_in_at')->delete();
            $item->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The item is removed.')]);

        return to_route('items.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?Item $item = null): array
    {
        return [
            'categories' => Category::query()
                ->when($item, fn ($query) => $query->withTrashed()->where(
                    fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $item?->category_id),
                ))
                ->orderBy('name')
                ->get(['id', 'name', 'powered']),
            'powerSources' => PowerSource::options(),
        ];
    }
}
