<?php

namespace App\Console\Commands;

use App\Actions\Access\SyncPermissions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('permissions:sync')]
#[Description('Bring permissions in line with the code, and create the default roles on first install')]
class SyncPermissionsCommand extends Command
{
    public function handle(SyncPermissions $syncPermissions): int
    {
        $syncPermissions->handle();

        $this->components->info('Permissions are up to date.');

        return self::SUCCESS;
    }
}
