<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reports\BuildReport;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const array COLUMNS = [
        'booked' => 'Items booked',
        'checked_in' => 'Items checked in',
        'no_shows' => 'No-shows',
        'fixed' => 'Fixed',
        'awaiting_parts' => 'Awaiting parts',
        'unfixable' => 'Unfixable',
        'unfinished' => 'Not finished',
        'not_recorded' => 'Outcome not recorded',
        'repair_rate' => 'Repair rate (%)',
        'visitors' => 'Visitors signed up',
        'fixers' => 'Fixers signed up',
        'helpers' => 'Helpers signed up',
    ];

    public function show(Request $request, BuildReport $buildReport): Response
    {
        [$from, $to] = $this->period($request);

        return Inertia::render('admin/Reports', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            ...$buildReport->handle($from, $to),
        ]);
    }

    /**
     * One row per event, for a spreadsheet. Contains no names of people.
     */
    public function download(Request $request, BuildReport $buildReport): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $events = $buildReport->handle($from, $to)['events'];

        return response()->streamDownload(function () use ($events) {
            $file = fopen('php://output', 'w') ?: throw new \RuntimeException('Could not write the report.');

            // Tells Excel that this is UTF-8.
            fwrite($file, "\u{FEFF}");
            fputcsv($file, ['Date', 'Venue', ...array_values(self::COLUMNS)], escape: '');

            foreach ($events as $event) {
                fputcsv($file, [
                    $event['starts_at']->toDateString(),
                    $this->plainText($event['venue']),
                    ...array_map(fn (string $column) => $event[$column], array_keys(self::COLUMNS)),
                ], escape: '');
            }

            fclose($file);
        }, "repair-cafe-{$from->toDateString()}-to-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * The past year, unless other dates are chosen.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function period(Request $request): array
    {
        Gate::authorize(Permission::ViewReports);

        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $to = CarbonImmutable::parse($request->input('to') ?? 'today');

        return [
            $request->filled('from') ? CarbonImmutable::parse($request->input('from')) : $to->subYear()->addDay(),
            $to,
        ];
    }

    /**
     * Stop spreadsheets treating typed-in text as a formula.
     */
    private function plainText(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'{$value}" : $value;
    }
}
