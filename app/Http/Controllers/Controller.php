<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

abstract class Controller
{
    /**
     * Links for the Pagination component.
     *
     * @param  LengthAwarePaginator<int, covariant mixed>  $page
     * @return array{previous: string|null, next: string|null, total: int}
     */
    protected function pages(LengthAwarePaginator $page): array
    {
        return ['previous' => $page->previousPageUrl(), 'next' => $page->nextPageUrl(), 'total' => $page->total()];
    }
}
