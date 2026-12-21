<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Reports\CityRequest;
use App\Reports\Comparison;
use App\Reports\Confirmation;
use App\Reports\Assessment;
use App\Support\Checklist;
use App\Support\Demo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** Only finished audits have a report: points are never shown while the walk is going on. */
    public function show(Request $request, Audit $audit, Checklist $checklist): View|RedirectResponse
    {
        if (! $audit->isFinished()) {
            return redirect()->route('audits.show', $audit);
        }
        $audit->load('points', 'previous.points');
        $previous = $audit->previous;
        $comparison = $previous?->isFinished() ? Comparison::of($audit, $previous, $checklist) : null;
        // The group sees its exact GPS points; anyone else with the link sees them rounded to about 100 m.
        $precise = $audit->acceptsKey($request->cookie('edit_'.$audit->id));
        // Taken off the panel means taken off the web: only the group's own key still opens it.
        abort_if(! $precise && $audit->isWithdrawn(), 410);

        return view('audits.report', [
            'audit' => $audit,
            'assessment' => Assessment::of($audit, $checklist),
            'requests' => CityRequest::of($audit, $checklist, $precise),
            'precise' => $precise,
            'checklist' => $checklist,
            'comparison' => $comparison,
            'confirmation' => Confirmation::of($audit),
        ]);
    }

    /** The fictitious example, only when the demo is turned on. */
    public function demo(): RedirectResponse
    {
        $audit = Demo::enabled() ? Demo::entry() : null;
        abort_if($audit === null, 404);

        return redirect()->route('audits.report', $audit);
    }
}
