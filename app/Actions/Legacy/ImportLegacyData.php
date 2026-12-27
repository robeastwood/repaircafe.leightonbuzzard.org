<?php

namespace App\Actions\Legacy;

use App\Actions\Access\SyncPermissions;
use App\Enums\ApplicationStatus;
use App\Enums\Attendance;
use App\Enums\ItemStatus;
use App\Enums\PowerSource;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * Copy everything from the previous version of the app, keeping its IDs.
 *
 * Rows are written with the query builder so that password hashes and original
 * timestamps are stored exactly as they were. The whole import is one
 * transaction: it either completes and reconciles, or changes nothing.
 */
class ImportLegacyData
{
    /** Tables that must be empty first, in an order that is safe to delete. */
    private const array TABLES = [
        'role_applications', 'notes', 'event_item', 'event_user', 'skill_user',
        'items', 'events', 'venues', 'categories', 'skills', 'users',
    ];

    /** Notes written this many days after an event still describe that event. */
    private const int LATE_NOTE_DAYS = 3;

    private ImportReport $report;

    /** @var array<int, true> */
    private array $importedUsers = [];

    public function __construct(private SyncPermissions $syncPermissions) {}

    /**
     * @throws LegacyImportException
     */
    public function handle(bool $dryRun = false, bool $replace = false, bool $resetTwoFactor = false): ImportReport
    {
        $this->report = new ImportReport;
        $this->importedUsers = [];

        DB::beginTransaction();

        try {
            $this->prepareTarget($replace);

            $this->importReferenceData();
            $this->importUsers($resetTwoFactor);
            $this->importRoles();
            $this->importEvents();
            $this->importItems();
            $this->importNotes();
            $this->importBookings();
            $this->importRsvps();
            $this->importUserSkills();

            if ($this->report->unreconciled() !== []) {
                throw new LegacyImportException(
                    'Counts do not add up for: '.implode(', ', $this->report->unreconciled()).'. Nothing was imported.',
                );
            }
        } catch (\Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        $dryRun ? DB::rollBack() : DB::commit();

        return $this->report;
    }

    private function legacy(): ConnectionInterface
    {
        return DB::connection('legacy');
    }

    private function prepareTarget(bool $replace): void
    {
        $occupied = array_filter(self::TABLES, fn (string $table) => DB::table($table)->exists());

        if ($occupied !== []) {
            if (! $replace) {
                throw new LegacyImportException('These tables already contain data: '.implode(', ', $occupied).'.');
            }

            foreach (self::TABLES as $table) {
                DB::table($table)->delete();
            }

            DB::table('model_has_roles')->where('model_type', (new User)->getMorphClass())->delete();
            DB::table('sessions')->delete();
            DB::table('password_reset_tokens')->delete();
        }

        $this->syncPermissions->handle();
    }

    private function importReferenceData(): void
    {
        $this->copy('venues', fn (stdClass $venue) => $this->only($venue, ['id', 'name', 'description', 'created_at', 'updated_at', 'deleted_at']));

        $this->copy('categories', fn (stdClass $category) => [
            ...$this->only($category, ['id', 'name', 'description', 'created_at', 'updated_at', 'deleted_at']),
            'powered' => $this->power($category->powered, 'categories', $category->id),
        ]);

        // The old site added "(Added by: <name>)" to skills people created.
        $this->copy('skills', fn (stdClass $skill) => [
            ...$this->only($skill, ['id', 'name', 'created_at', 'updated_at']),
            'description' => preg_match('/\(Added by: .*\)\s*$/su', (string) $skill->description) === 1 ? null : $skill->description,
        ]);
    }

    private function importUsers(bool $resetTwoFactor): void
    {
        $unused = $this->unusedAccountIds();
        $rows = [];

        foreach ($this->legacy()->table('users')->orderBy('id')->get() as $user) {
            if (isset($unused[$user->id])) {
                $this->report->skippedAccounts[] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'registered' => $user->created_at,
                ];

                continue;
            }

            $this->importedUsers[$user->id] = true;

            $rows[] = [
                ...$this->only($user, ['id', 'name', 'email_verified_at', 'password', 'created_at', 'updated_at']),
                'email' => Str::lower($user->email),
                ...$this->twoFactor($user, $resetTwoFactor),
            ];
        }

        $this->insert('users', $rows);

        $this->report->table(
            'users',
            $this->legacy()->table('users')->count(),
            DB::table('users')->count(),
            count($this->report->skippedAccounts),
        );

        if ($resetTwoFactor) {
            $affected = $this->legacy()->table('users')->whereNotNull('two_factor_secret')->count();
            $this->report->notice("Two-factor login was switched off for {$affected} people. They need to set it up again.");
        }
    }

    /**
     * Accounts that never confirmed their email address and never did anything.
     *
     * @return array<int, true>
     */
    private function unusedAccountIds(): array
    {
        $query = $this->legacy()->table('users')->whereNull('email_verified_at');

        foreach (['is_admin', 'volunteer', 'fixer'] as $flag) {
            $query->where(fn ($query) => $query->whereNull($flag)->orWhere($flag, 0));
        }

        $activity = ['items' => 'user_id', 'event_user' => 'user_id', 'notes' => 'user_id', 'skill_user' => 'user_id', 'event_item' => 'repairer_id'];

        foreach ($activity as $table => $column) {
            $query->whereNotExists(fn ($query) => $query->from($table)->whereColumn("{$table}.{$column}", 'users.id'));
        }

        return array_fill_keys($query->pluck('id')->all(), true);
    }

    /**
     * Two-factor secrets are encrypted with the old site's key. Encrypt them
     * again with ours so that the old key can be dropped after the import.
     *
     * @return array{two_factor_secret: string|null, two_factor_recovery_codes: string|null, two_factor_confirmed_at: string|null}
     */
    private function twoFactor(stdClass $user, bool $reset): array
    {
        if ($reset || $user->two_factor_secret === null) {
            return ['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null];
        }

        try {
            return [
                'two_factor_secret' => encrypt(decrypt($user->two_factor_secret)),
                'two_factor_recovery_codes' => $user->two_factor_recovery_codes === null
                    ? null
                    : encrypt(decrypt($user->two_factor_recovery_codes)),
                'two_factor_confirmed_at' => $user->two_factor_confirmed_at,
            ];
        } catch (DecryptException) {
            throw new LegacyImportException(
                'Two-factor secrets cannot be read. Put the old site\'s APP_KEY in APP_PREVIOUS_KEYS, or use --reset-two-factor to switch two-factor login off for the people who use it.',
            );
        }
    }

    /**
     * Admins keep their access. On the old site anyone could tick "volunteer"
     * or "fixer" for themselves, so those become applications to approve.
     */
    private function importRoles(): void
    {
        $roles = Role::query()->pluck('id', 'name');
        $people = $this->legacy()->table('users')->whereIn('id', array_keys($this->importedUsers))->orderBy('id')->get();

        $admins = $people->where('is_admin', 1);
        DB::table('model_has_roles')->insert($admins->map(fn (stdClass $user) => [
            'role_id' => $roles[Role::ADMIN],
            'model_type' => (new User)->getMorphClass(),
            'model_id' => $user->id,
        ])->values()->all());

        $rows = [];

        $helpers = $people->filter(fn (stdClass $user) => ! $user->is_admin && ($user->volunteer || $user->fixer));

        foreach ($helpers as $user) {
            $history = $this->helpingHistory($user->id);

            // Fixers had to tick "volunteer" too, so that alone does not mean
            // a fixer also wants to be a front-of-house volunteer.
            $wanted = array_filter([
                Role::FIXER => (bool) $user->fixer,
                Role::VOLUNTEER => $user->volunteer && (! $user->fixer || $history['helping'] > 0),
            ]);

            foreach (array_keys($wanted) as $role) {
                $rows[] = [
                    'user_id' => $user->id,
                    'role_id' => $roles[$role],
                    'message' => $history['summary'],
                    'status' => ApplicationStatus::Pending->value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        $this->insert('role_applications', $rows);

        $applicants = count(array_unique(array_column($rows, 'user_id')));
        $this->report->notice("{$admins->count()} admins kept their access.");
        $this->report->notice("{$applicants} helpers have ".count($rows).' applications waiting for approval.');
    }

    /**
     * @return array{helping: int, summary: string}
     */
    private function helpingHistory(int $userId): array
    {
        $rsvps = $this->legacy()->table('event_user')
            ->join('events', 'events.id', '=', 'event_user.event_id')
            ->where('event_user.user_id', $userId)
            ->where('events.starts_at', '<=', now())
            ->where(fn ($query) => $query->where('event_user.volunteer', 1)->orWhere('event_user.fixer', 1))
            ->orderBy('events.starts_at')
            ->get(['events.starts_at', 'event_user.volunteer', 'event_user.fixer']);

        $summary = 'Imported from the old site. ';
        $last = $rsvps->last();

        $summary .= $last === null
            ? 'Has not helped at an event yet.'
            : 'Helped at '.$rsvps->count().' '.Str::plural('event', $rsvps->count())
                .', most recently on '.CarbonImmutable::parse($last->starts_at)->format('j F Y').'.';

        return [
            'helping' => $rsvps->filter(fn (stdClass $rsvp) => $this->attendance($rsvp) === Attendance::Helping)->count(),
            'summary' => $summary,
        ];
    }

    private function importEvents(): void
    {
        $this->copy('events', fn (stdClass $event) => $this->only($event, [
            'id', 'venue_id', 'starts_at', 'ends_at', 'created_at', 'updated_at', 'deleted_at',
        ]));
    }

    private function importItems(): void
    {
        $this->copy('items', fn (stdClass $item) => [
            ...$this->only($item, ['id', 'category_id', 'description', 'issue', 'created_at', 'updated_at', 'deleted_at']),
            'user_id' => $this->existingUser($item->user_id),
            'status' => $this->status($item->status, 'items', $item->id),
            'powered' => $this->power($item->powered, 'items', $item->id),
        ]);
    }

    private function importNotes(): void
    {
        $items = $this->legacy()->table('items')->pluck('id')->flip();
        $lostItem = [];
        $lostAuthor = [];
        $rows = [];

        foreach ($this->legacy()->table('notes')->orderBy('id')->get() as $note) {
            if (! $items->has($note->item_id)) {
                $lostItem[] = $note->id;

                continue;
            }

            $author = $this->existingUser($note->user_id);

            if ($author === null && $note->user_id !== null) {
                $lostAuthor[] = $note->id;
            }

            $rows[] = [
                ...$this->only($note, ['id', 'item_id', 'note', 'created_at', 'updated_at']),
                'user_id' => $author,
                'status_orig' => $this->status($note->status_orig, 'notes', $note->id),
                'status_new' => $this->status($note->status_new, 'notes', $note->id),
            ];
        }

        $this->insert('notes', $rows);
        $this->report->table('notes', count($rows) + count($lostItem), DB::table('notes')->count(), count($lostItem));

        if ($lostItem !== []) {
            $this->report->notice('Notes skipped because their item no longer exists.', $lostItem);
        }

        if ($lostAuthor !== []) {
            $this->report->notice('Notes kept without an author, because the account was deleted.', $lostAuthor);
        }
    }

    private function importBookings(): void
    {
        $bookings = $this->legacy()->table('event_item')
            ->join('events', 'events.id', '=', 'event_item.event_id')
            ->orderBy('events.starts_at')->orderBy('event_item.event_id')->orderBy('event_item.item_id')
            ->get(['event_item.event_id', 'event_item.item_id', 'event_item.repairer_id', 'event_item.checkedin', 'events.starts_at']);
        $notes = $this->legacy()->table('notes')->orderBy('id')->get(['id', 'item_id', 'status_new', 'created_at'])->groupBy('item_id');

        $rows = [];

        foreach ($bookings->groupBy(fn (stdClass $booking) => "{$booking->event_id}-{$booking->item_id}") as $duplicates) {
            $booking = $duplicates->firstOrFail();
            $checkedInAt = $duplicates->whereNotNull('checkedin')->min('checkedin');

            $nextEvent = $bookings
                ->where('item_id', $booking->item_id)
                ->where('starts_at', '>', $booking->starts_at)
                ->min('starts_at');

            $rows[] = [
                'event_id' => $booking->event_id,
                'item_id' => $booking->item_id,
                'repairer_id' => $this->existingUser($duplicates->pluck('repairer_id')->filter()->first()),
                'checked_in_at' => $checkedInAt,
                'outcome' => $checkedInAt === null
                    ? null
                    : $this->outcome($notes->get($booking->item_id) ?? collect(), $booking->starts_at, $nextEvent),
            ];
        }

        $this->insert('event_item', $rows);
        $this->report->table('event_item', $bookings->count(), DB::table('event_item')->count(), $bookings->count() - count($rows));

        $checkedIn = count(array_filter($rows, fn (array $row) => $row['checked_in_at'] !== null));
        $known = count(array_filter($rows, fn (array $row) => $row['outcome'] !== null));
        $this->report->notice("{$known} of {$checkedIn} checked-in bookings have a recorded outcome. The rest had no note from the day.");
    }

    /**
     * The last status recorded on the day of the event or, failing that, in the
     * few days after it, as long as the item had not been to another event.
     *
     * @param  Collection<int, stdClass>  $notes
     */
    private function outcome(Collection $notes, string $startsAt, ?string $nextEvent): ?string
    {
        $day = CarbonImmutable::parse($startsAt)->startOfDay();
        $cutOff = $day->addDays(self::LATE_NOTE_DAYS + 1);

        if ($nextEvent !== null) {
            $cutOff = $cutOff->min(CarbonImmutable::parse($nextEvent)->startOfDay());
        }

        $between = fn (CarbonImmutable $from, CarbonImmutable $until) => $notes->last(function (stdClass $note) use ($from, $until) {
            $written = CarbonImmutable::parse($note->created_at);

            return $written->gte($from) && $written->lt($until);
        });

        $note = $between($day, $day->addDay()) ?? $between($day, $cutOff);

        return ItemStatus::tryFrom($note->status_new ?? '')?->value;
    }

    private function importRsvps(): void
    {
        $rsvps = $this->legacy()->table('event_user')->orderBy('event_id')->orderBy('user_id')->get();
        $involvement = [Attendance::Visiting->value, Attendance::Helping->value, Attendance::Fixing->value];

        $rows = $rsvps
            ->groupBy(fn (stdClass $rsvp) => "{$rsvp->event_id}-{$rsvp->user_id}")
            ->map(fn (Collection $duplicates) => [
                'event_id' => $duplicates->firstOrFail()->event_id,
                'user_id' => $duplicates->firstOrFail()->user_id,
                'attendance' => $duplicates
                    ->map(fn (stdClass $rsvp) => $this->attendance($rsvp)->value)
                    ->sortBy(fn (string $attendance) => array_search($attendance, $involvement, true))
                    ->last(),
            ])
            ->values()
            ->all();

        $this->insert('event_user', $rows);
        $this->report->table('event_user', $rsvps->count(), DB::table('event_user')->count(), $rsvps->count() - count($rows));
    }

    private function importUserSkills(): void
    {
        $links = $this->legacy()->table('skill_user')->get(['skill_id', 'user_id']);
        $rows = $links->unique(fn (stdClass $link) => "{$link->skill_id}-{$link->user_id}")
            ->map(fn (stdClass $link) => (array) $link)->values()->all();

        $this->insert('skill_user', $rows);
        $this->report->table('skill_user', $links->count(), DB::table('skill_user')->count(), $links->count() - count($rows));
    }

    private function attendance(stdClass $rsvp): Attendance
    {
        return match (true) {
            (bool) $rsvp->fixer => Attendance::Fixing,
            (bool) $rsvp->volunteer => Attendance::Helping,
            default => Attendance::Visiting,
        };
    }

    private function status(string $value, string $table, int $id): string
    {
        $status = ItemStatus::tryFrom($value);

        if ($status === null) {
            $this->report->notice("Unknown status \"{$value}\" in {$table} was imported as \"broken\".", [$id]);
        }

        return ($status ?? ItemStatus::Broken)->value;
    }

    private function power(string $value, string $table, int $id): string
    {
        $power = PowerSource::tryFrom($value);

        if ($power === null) {
            $this->report->notice("Unknown power source \"{$value}\" in {$table} was imported as \"unknown\".", [$id]);
        }

        return ($power ?? PowerSource::Unknown)->value;
    }

    private function existingUser(?int $id): ?int
    {
        return $id !== null && isset($this->importedUsers[$id]) ? $id : null;
    }

    /**
     * Copy a table one row to one row.
     *
     * @param  callable(stdClass): array<string, mixed>  $transform
     */
    private function copy(string $table, callable $transform): void
    {
        $source = $this->legacy()->table($table)->orderBy('id')->get();

        $this->insert($table, $source->map($transform)->all());
        $this->report->table($table, $source->count(), DB::table($table)->count());
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function insert(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    /**
     * @param  list<string>  $columns
     * @return array<string, mixed>
     */
    private function only(stdClass $row, array $columns): array
    {
        return array_intersect_key((array) $row, array_flip($columns));
    }
}
