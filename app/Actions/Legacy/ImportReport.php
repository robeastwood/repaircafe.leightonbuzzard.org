<?php

namespace App\Actions\Legacy;

/**
 * What an import did. Holds counts and record IDs, which are safe to print, and
 * the skipped accounts, which are personal data and must only go to a file.
 */
class ImportReport
{
    /** @var array<string, array{legacy: int, imported: int, skipped: int}> */
    public array $tables = [];

    /** @var list<string> */
    public array $notices = [];

    /** @var list<array{id: int, name: string, email: string, registered: string|null}> */
    public array $skippedAccounts = [];

    public function table(string $name, int $legacy, int $imported, int $skipped = 0): void
    {
        $this->tables[$name] = ['legacy' => $legacy, 'imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * @param  list<int>  $ids
     */
    public function notice(string $message, array $ids = []): void
    {
        $this->notices[] = $ids === [] ? $message : $message.' IDs: '.implode(', ', $ids).'.';
    }

    /**
     * Tables where a record is neither imported nor explained.
     *
     * @return list<string>
     */
    public function unreconciled(): array
    {
        return array_keys(array_filter(
            $this->tables,
            fn (array $table) => $table['legacy'] !== $table['imported'] + $table['skipped'],
        ));
    }
}
