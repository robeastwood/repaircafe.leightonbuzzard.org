<?php

namespace App\Console\Commands;

use App\Actions\Legacy\ImportLegacyData;
use App\Actions\Legacy\ImportReport;
use App\Actions\Legacy\LegacyImportException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('legacy:import
    {--dry-run : Do everything, report the result, then undo it}
    {--replace : Delete existing people, items and events first (never in production)}
    {--reset-two-factor : Switch off two-factor login instead of carrying it over}')]
#[Description('Import all data from the previous version of the app')]
class ImportLegacyDataCommand extends Command
{
    public function handle(ImportLegacyData $importLegacyData): int
    {
        if ($this->option('replace') && app()->isProduction()) {
            $this->components->error('--replace deletes live data, so it cannot be used in production.');

            return self::FAILURE;
        }

        try {
            $report = $importLegacyData->handle(
                dryRun: (bool) $this->option('dry-run'),
                replace: (bool) $this->option('replace'),
                resetTwoFactor: (bool) $this->option('reset-two-factor'),
            );
        } catch (LegacyImportException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->showReport($report);

        $this->option('dry-run')
            ? $this->components->warn('Dry run: nothing was saved.')
            : $this->components->info('Import complete.');

        return self::SUCCESS;
    }

    private function showReport(ImportReport $report): void
    {
        $this->table(
            ['Table', 'Old site', 'Imported', 'Skipped or merged'],
            collect($report->tables)->map(fn (array $counts, string $table) => [$table, ...array_values($counts)])->all(),
        );

        foreach ($report->notices as $notice) {
            $this->components->bulletList([$notice]);
        }

        if ($report->skippedAccounts !== []) {
            // Names and addresses go to a private file, never to the console or logs.
            $path = 'legacy-import/skipped-accounts.csv';
            Storage::disk('local')->put($path, $this->toCsv($report->skippedAccounts));

            $this->components->bulletList([
                count($report->skippedAccounts).' unused accounts were skipped. Check them in '.Storage::disk('local')->path($path),
            ]);
        }
    }

    /**
     * @param  list<array<string, int|string|null>>  $rows
     */
    private function toCsv(array $rows): string
    {
        $stream = fopen('php://temp', 'r+') ?: throw new \RuntimeException('Could not open a temporary file.');
        fputcsv($stream, array_keys($rows[0]), escape: '');

        foreach ($rows as $row) {
            // Bots choose these names. A leading = + - or @ would run as a formula in Excel.
            fputcsv($stream, array_map(
                fn (int|string|null $value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value,
                $row,
            ), escape: '');
        }

        rewind($stream);

        return (string) stream_get_contents($stream);
    }
}
