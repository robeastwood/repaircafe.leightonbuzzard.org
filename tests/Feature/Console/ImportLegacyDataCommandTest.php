<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\LegacyDatabase;

it('writes skipped accounts to a private file and never to the console', function () {
    Storage::fake('local');
    LegacyDatabase::create()->user(1, ['name' => '=HYPERLINK("bad")', 'email' => 'bot@example.net', 'email_verified_at' => null]);

    $exitCode = Artisan::call('legacy:import');

    expect($exitCode)->toBe(0)
        ->and(Artisan::output())->toContain('1 unused accounts')->not->toContain('bot@example.net')->not->toContain('HYPERLINK')
        ->and(Storage::disk('local')->get('legacy-import/skipped-accounts.csv'))
        ->toContain('bot@example.net')->toContain('\'=HYPERLINK');
});

it('refuses to replace data in production', function () {
    LegacyDatabase::create()->user(1);
    $existing = User::factory()->create();
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('legacy:import --replace')->assertFailed();

    $this->assertModelExists($existing);
});
