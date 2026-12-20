<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Support\EarlierAudits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EarlierAuditController extends Controller
{
    public function index(Request $request, EarlierAudits $earlier): JsonResponse
    {
        $area = $request->query('area', '');
        $audits = is_string($area) ? $earlier->forArea(mb_substr($area, 0, 120)) : collect();

        return response()->json(['audits' => $audits->map(fn (Audit $audit) => [
            'area' => $audit->area_name,
            'date' => $audit->walked_at->format('d/m/Y'),
            'compare_url' => route('audits.create', ['previous' => $audit->id]),
            'report_url' => route('audits.report', $audit),
        ])]);
    }
}
