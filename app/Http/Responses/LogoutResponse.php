<?php

namespace App\Http\Responses;

use Inertia\Inertia;
use Laravel\Fortify\Http\Responses\LogoutResponse as FortifyLogoutResponse;

class LogoutResponse extends FortifyLogoutResponse
{
    public function toResponse($request)
    {
        // Stops the Back button showing pages with people's details to the next
        // person who uses this device.
        Inertia::clearHistory();

        return parent::toResponse($request);
    }
}
