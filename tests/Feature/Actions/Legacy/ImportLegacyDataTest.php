<?php

use App\Actions\Legacy\ImportLegacyData;
use App\Actions\Legacy\ImportReport;
use App\Actions\Legacy\LegacyImportException;
use App\Enums\Attendance;
use App\Enums\ItemStatus;
use App\Enums\PowerSource;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Item;
use App\Models\Note;
use App\Models\Role;
use App\Models\RoleApplication;
use App\Models\Rsvp;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\LegacyDatabase;

function importLegacy(bool $dryRun = false, bool $replace = false, bool $resetTwoFactor = false): ImportReport
{
    return app(ImportLegacyData::class)->handle($dryRun, $replace, $resetTwoFactor);
}

it('keeps IDs, times, password hashes and deleted records', function () {
    LegacyDatabase::create()
        ->user(41, ['email' => 'Mixed.Case@Example.com'])
        ->event(7, '2025-07-26')
        ->item(1500, ['user_id' => 41, 'created_at' => '2025-07-20 21:15:00', 'deleted_at' => '2025-08-01 08:00:00']);

    importLegacy();

    $this->assertDatabaseHas('users', ['id' => 41, 'email' => 'mixed.case@example.com', 'password' => '$2y$10$invented-hash']);
    expect(Event::query()->findOrFail(7)->starts_at->format('Y-m-d H:i'))->toBe('2025-07-26 10:30');
    $item = Item::withTrashed()->findOrFail(1500);
    expect($item->created_at->format('Y-m-d H:i'))->toBe('2025-07-20 21:15')
        ->and($item->trashed())->toBeTrue()
        ->and($item->user_id)->toBe(41);
});

describe('unused accounts', function () {
    it('skips and lists an account that is unverified and never used', function () {
        LegacyDatabase::create()->user(1, ['email_verified_at' => null])->user(2);

        $report = importLegacy();

        expect(User::query()->pluck('id')->all())->toBe([2])
            ->and(array_column($report->skippedAccounts, 'id'))->toBe([1]);
    });

    it('keeps an unverified account with any sign of a real person', function (Closure $activity) {
        $legacy = LegacyDatabase::create()->event(1, '2025-07-26')->item(1)->insert('skills', ['id' => 1, 'name' => 'Sewing']);
        $legacy->user(5, ['email_verified_at' => null, 'volunteer' => 0]);
        $activity($legacy);

        importLegacy();

        expect(User::query()->find(5))->not->toBeNull();
    })->with([
        'item' => fn (LegacyDatabase $db) => $db->item(2, ['user_id' => 5]),
        'deleted item' => fn (LegacyDatabase $db) => $db->item(2, ['user_id' => 5, 'deleted_at' => '2025-08-01 08:00:00']),
        'rsvp' => fn (LegacyDatabase $db) => $db->insert('event_user', ['event_id' => 1, 'user_id' => 5]),
        'note' => fn (LegacyDatabase $db) => $db->note(1, 1, 'fixed', '2025-07-26 11:00:00', 5),
        'skill' => fn (LegacyDatabase $db) => $db->insert('skill_user', ['skill_id' => 1, 'user_id' => 5]),
        'volunteer flag' => fn (LegacyDatabase $db) => DB::connection('legacy')->table('users')->update(['volunteer' => 1]),
    ]);
});

describe('roles', function () {
    it('keeps admins and turns self-ticked helper boxes into applications', function () {
        LegacyDatabase::create()
            ->user(1, ['is_admin' => 1, 'volunteer' => 1])
            ->user(2, ['volunteer' => 1])
            ->user(3);

        importLegacy();

        expect(User::query()->findOrFail(1)->getRoleNames()->all())->toBe([Role::ADMIN])
            ->and(User::query()->findOrFail(2)->getRoleNames()->all())->toBe([])
            ->and(RoleApplication::query()->pending()->pluck('user_id')->all())->toBe([2]);
    });

    it('applies for the volunteer role on a fixer\'s behalf only if they have helped as one', function () {
        $legacy = LegacyDatabase::create()->event(1, '2025-07-26')->event(2, '2025-09-27');
        foreach ([10, 11] as $id) {
            $legacy->user($id, ['volunteer' => 1, 'fixer' => 1])
                ->insert('event_user', ['event_id' => 1, 'user_id' => $id, 'volunteer' => 1, 'fixer' => 1]);
        }
        $legacy->insert('event_user', ['event_id' => 2, 'user_id' => 11, 'volunteer' => 1, 'fixer' => 0]);

        importLegacy();

        $roles = fn (int $id) => RoleApplication::query()->with('role')->where('user_id', $id)->get()->pluck('role.name')->all();
        expect($roles(10))->toBe([Role::FIXER])
            ->and($roles(11))->toBe([Role::FIXER, Role::VOLUNTEER])
            ->and(RoleApplication::query()->where('user_id', 11)->value('message'))
            ->toBe('Imported from the old site. Helped at 2 events, most recently on 27 September 2025.');
    });
});

describe('two-factor login', function () {
    it('re-encrypts secrets with the new key', function () {
        $oldKey = random_bytes(32);
        $old = new Encrypter($oldKey, 'AES-256-CBC');
        app('encrypter')->previousKeys([$oldKey]);
        LegacyDatabase::create()->user(1, [
            'two_factor_secret' => $old->encrypt('SECRET'),
            'two_factor_recovery_codes' => $old->encrypt('["one"]'),
            'two_factor_confirmed_at' => '2024-02-01 10:00:00',
        ]);

        importLegacy();

        $user = User::query()->findOrFail(1);
        $newOnly = new Encrypter(app('encrypter')->getKey(), 'AES-256-CBC');
        expect($newOnly->decrypt($user->two_factor_secret))->toBe('SECRET')
            ->and($newOnly->decrypt($user->two_factor_recovery_codes))->toBe('["one"]')
            ->and($user->two_factor_confirmed_at)->not->toBeNull();
    });

    it('stops without saving anything when the old key is missing', function () {
        LegacyDatabase::create()->user(1, ['two_factor_secret' => 'unreadable']);

        expect(fn () => importLegacy())->toThrow(LegacyImportException::class, 'APP_PREVIOUS_KEYS');
        $this->assertDatabaseEmpty('users');
        $this->assertDatabaseEmpty('venues');
    });

    it('can switch two-factor login off instead', function () {
        LegacyDatabase::create()->user(1, ['two_factor_secret' => 'unreadable', 'two_factor_confirmed_at' => '2024-02-01 10:00:00']);

        importLegacy(resetTwoFactor: true);

        expect(User::query()->findOrFail(1))->two_factor_secret->toBeNull()->two_factor_confirmed_at->toBeNull();
    });
});

describe('outcomes', function () {
    it('takes the result of an event from the notes written at the time', function (array $notes, ?ItemStatus $expected) {
        $legacy = LegacyDatabase::create()->event(1, '2025-07-26')->event(2, '2025-07-28')->item(1);
        $legacy->insert('event_item', ['event_id' => 1, 'item_id' => 1, 'checkedin' => '2025-07-26 10:40:00']);
        foreach ($notes as $index => [$status, $writtenAt]) {
            $legacy->note($index + 1, 1, $status, $writtenAt);
        }

        importLegacy();

        expect(Booking::query()->sole()->outcome)->toBe($expected);
    })->with([
        'no notes' => [[], null],
        'last note of the day wins' => [[['assessed', '2025-07-26 11:00:00'], ['fixed', '2025-07-26 13:00:00']], ItemStatus::Fixed],
        'a note from the day beats a later one' => [[['awaitingparts', '2025-07-26 11:00:00'], ['fixed', '2025-07-27 18:00:00']], ItemStatus::AwaitingParts],
        'written up three days later' => [[['unfixable', '2025-07-29 23:00:00']], ItemStatus::Unfixable],
        'too late to belong to the event' => [[['fixed', '2025-07-30 00:00:00']], null],
        'written before the event' => [[['assessed', '2025-07-25 20:00:00']], null],
    ]);

    it('does not credit an earlier event with the result of the next one', function () {
        LegacyDatabase::create()->event(1, '2025-07-26')->event(2, '2025-07-28')->item(1)
            ->insert('event_item', ['event_id' => 1, 'item_id' => 1, 'checkedin' => '2025-07-26 10:40:00'])
            ->insert('event_item', ['event_id' => 2, 'item_id' => 1, 'checkedin' => '2025-07-28 10:40:00'])
            ->note(1, 1, 'fixed', '2025-07-28 12:00:00');

        importLegacy();

        expect(Booking::query()->orderBy('event_id')->get()->map->outcome->all())->toBe([null, ItemStatus::Fixed]);
    });

    it('leaves a booking that was never checked in without an outcome', function () {
        LegacyDatabase::create()->event(1, '2025-07-26')->item(1)
            ->insert('event_item', ['event_id' => 1, 'item_id' => 1])
            ->note(1, 1, 'fixed', '2025-07-26 12:00:00');

        importLegacy();

        expect(Booking::query()->sole()->outcome)->toBeNull();
    });
});

describe('untidy data', function () {
    it('merges duplicate bookings, keeping the earliest check-in', function () {
        LegacyDatabase::create()->event(1, '2025-07-26')->item(1)
            ->insert('event_item', ['event_id' => 1, 'item_id' => 1])
            ->insert('event_item', ['event_id' => 1, 'item_id' => 1, 'checkedin' => '2025-07-26 12:00:00'])
            ->insert('event_item', ['event_id' => 1, 'item_id' => 1, 'checkedin' => '2025-07-26 10:45:00']);

        $report = importLegacy();

        expect(Booking::query()->sole()->checked_in_at->format('H:i'))->toBe('10:45')
            ->and($report->tables['event_item'])->toBe(['legacy' => 3, 'imported' => 1, 'skipped' => 2]);
    });

    it('merges duplicate RSVPs, keeping the most involved', function () {
        LegacyDatabase::create()->event(1, '2025-07-26')->user(1)
            ->insert('event_user', ['event_id' => 1, 'user_id' => 1, 'volunteer' => 1, 'fixer' => 1])
            ->insert('event_user', ['event_id' => 1, 'user_id' => 1, 'volunteer' => 1])
            ->insert('event_user', ['event_id' => 1, 'user_id' => 1]);

        importLegacy();

        expect(Rsvp::query()->sole()->attendance)->toBe(Attendance::Fixing);
    });

    it('reports notes whose item is missing and keeps notes whose author is missing', function () {
        LegacyDatabase::create()->item(1)
            ->note(8, 999, 'fixed', '2025-07-26 12:00:00')
            ->note(9, 1, 'fixed', '2025-07-26 12:00:00', 888);

        $report = importLegacy();

        expect(Note::query()->sole())->id->toBe(9)->user_id->toBeNull()
            ->and(implode(' ', $report->notices))
            ->toContain('no longer exists. IDs: 8.')
            ->toContain('account was deleted. IDs: 9.');
    });

    it('reports unknown statuses and power sources instead of dropping the item', function () {
        LegacyDatabase::create()->item(3, ['status' => 'melted', 'powered' => 'steam']);

        $report = importLegacy();

        expect(Item::query()->sole())->status->toBe(ItemStatus::Broken)->powered->toBe(PowerSource::Unknown)
            ->and(implode(' ', $report->notices))->toContain('"melted"')->toContain('"steam"');
    });

    it('removes people\'s names from skill descriptions', function () {
        LegacyDatabase::create()
            ->insert('skills', ['id' => 1, 'name' => 'Clocks', 'description' => 'Clocks (Added by: Someone Real)'])
            ->insert('skills', ['id' => 2, 'name' => 'Sewing', 'description' => 'By hand or machine']);

        importLegacy();

        expect(Skill::query()->orderBy('id')->pluck('description')->all())->toBe([null, 'By hand or machine']);
    });
});

describe('safety', function () {
    it('refuses to import over existing data', function () {
        LegacyDatabase::create()->user(1);
        $existing = User::factory()->create();

        expect(fn () => importLegacy())->toThrow(LegacyImportException::class, 'already contain data');
        $this->assertModelExists($existing);
    });

    it('gives the same result when run again with replace', function () {
        LegacyDatabase::create()->user(1, ['is_admin' => 1])->user(2, ['fixer' => 1])->item(1, ['user_id' => 2]);
        importLegacy();

        importLegacy(replace: true);

        expect(User::query()->count())->toBe(2)
            ->and(RoleApplication::query()->count())->toBe(1)
            ->and(User::query()->findOrFail(1)->hasRole(Role::ADMIN))->toBeTrue();
        $this->assertDatabaseCount('model_has_roles', 1);
    });

    it('saves nothing on a dry run', function () {
        LegacyDatabase::create()->user(1)->item(1);

        $report = importLegacy(dryRun: true);

        expect($report->tables['users']['imported'])->toBe(1);
        $this->assertDatabaseEmpty('users');
        $this->assertDatabaseEmpty('items');
    });
});
