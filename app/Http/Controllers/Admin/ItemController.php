<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ItemResource;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ItemController extends Controller
{
    /**
     * Everyone's items, for people who help at events.
     */
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAny', Item::class);

        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $status = $request->enum('status', ItemStatus::class);
        $category = $request->integer('category');
        $number = ltrim($search, '#');

        $items = Item::query()
            ->with(['category', 'user'])
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($category, fn (Builder $query) => $query->where('category_id', $category))
            ->when($search !== '', fn (Builder $query) => ctype_digit($number)
                ? $query->whereKey((int) $number)
                : $query->where(fn (Builder $query) => $query
                    ->whereAny(['description', 'issue', 'visitor_name'], 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $query) => $query->whereLike('name', "%{$search}%"))))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/Items', [
            'items' => ItemResource::collection($items->items()),
            'pages' => $this->pages($items),
            'filters' => ['search' => $search, 'status' => $status->value ?? '', 'category' => $category ? (string) $category : ''],
            'statuses' => ItemStatus::options(),
            'categories' => Category::query()->withTrashed()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
