<?php

namespace App\Http\Controllers;

use App\Reports\Assessment;
use App\Reports\Panel;
use App\Support\Checklist;
use Illuminate\View\View;

/** The public panel by neighborhood. Only published audits, places rounded. */
class PanelController extends Controller
{
    public function index(Checklist $checklist): View
    {
        return view('panel.index', ['rows' => Panel::build($checklist)->neighborhoods()]);
    }

    public function show(string $neighborhood, Checklist $checklist): View
    {
        $panel = Panel::build($checklist);
        $streets = $panel->streets($neighborhood);
        abort_if($streets->isEmpty(), 404);

        return view('panel.show', [
            'name' => $streets->first()->neighborhood,
            'streets' => $streets->map(fn ($audit) => [
                'audit' => $audit,
                'assessment' => Assessment::of($audit, $checklist),
            ]),
            'open' => $panel->openMarks($streets),
            'checklist' => $checklist,
        ]);
    }
}
