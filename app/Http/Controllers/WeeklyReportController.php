<?php

namespace App\Http\Controllers;

use App\Reports\WeeklyReport;
use App\Support\Checklist;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

/** The weekly reports the project sends to the city, public like the panel. */
class WeeklyReportController extends Controller
{
    /** How many past weeks the list looks back. */
    private const WEEKS = 12;

    public function index(Checklist $checklist): View
    {
        $weeks = [];
        $monday = CarbonImmutable::now()->startOfWeek(CarbonImmutable::MONDAY);
        // The current week first, as a preview of what goes out next Monday.
        for ($i = 0; $i <= self::WEEKS; $i++) {
            $report = WeeklyReport::build(WeeklyReport::keyOf($monday->subWeeks($i)), $checklist);
            // Weeks with no new audit sent nothing: listing them only repeats the same problems.
            if (! $report->isEmpty() && ($report->isOpen() || $report->isWorthSending())) {
                $weeks[] = $report;
            }
        }

        return view('weekly.index', ['weeks' => $weeks]);
    }

    public function show(string $week, Checklist $checklist): View
    {
        $start = WeeklyReport::startOf($week);
        // Weeks that are over, and the current one as a preview of next Monday's report.
        abort_if($start === null || $start->isFuture(), 404);

        return view('weekly.show', ['report' => WeeklyReport::build($week, $checklist)]);
    }
}
