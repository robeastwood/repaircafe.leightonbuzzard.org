<?php

namespace Database\Seeders;

use App\Actions\Access\SyncPermissions;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(SyncPermissions $syncPermissions): void
    {
        $syncPermissions->handle();
    }
}
