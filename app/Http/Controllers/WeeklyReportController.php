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
        for ($i = 1; $i <= self::WEEKS; $i++) {
            $report = WeeklyReport::build(WeeklyReport::keyOf($monday->subWeeks($i)), $checklist);
            if (! $report->isEmpty()) {
                $weeks[] = $report;
            }
        }

        return view('weekly.index', ['weeks' => $weeks]);
    }

    public function show(string $week, Checklist $checklist): View
    {
        $start = WeeklyReport::startOf($week);
        // Only weeks that are over: the report of a week is what it was on Sunday night.
        abort_if($start === null || $start->endOfWeek(CarbonImmutable::SUNDAY)->endOfDay()->isFuture(), 404);

        return view('weekly.show', ['report' => WeeklyReport::build($week, $checklist)]);
    }
}
