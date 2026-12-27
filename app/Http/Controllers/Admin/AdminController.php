<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\RoleApplication;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function __invoke(Request $request): Response
    {
        abort_unless($request->user()->canAny(Permission::ADMIN_AREA), 403);

        return Inertia::render('admin/Index', [
            'applicationsToReview' => $request->user()->can('viewAny', RoleApplication::class)
                ? RoleApplication::query()->pending()->count()
                : 0,
        ]);
    }
}
