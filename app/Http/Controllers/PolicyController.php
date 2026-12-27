<?php

namespace App\Http\Controllers;

use App\Enums\PolicyPage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PolicyController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('policies/Index', [
            'policies' => array_map(
                fn (PolicyPage $policy) => ['slug' => $policy->value, 'title' => $policy->title()],
                PolicyPage::cases(),
            ),
        ]);
    }

    public function show(PolicyPage $policy): Response
    {
        return Inertia::render('policies/Show', [
            'title' => $policy->title(),
            // Our own files, but escape any HTML in them all the same.
            'html' => Str::markdown($policy->markdown(), ['html_input' => 'escape', 'allow_unsafe_links' => false]),
        ]);
    }
}
