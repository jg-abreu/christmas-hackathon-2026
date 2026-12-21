<?php

namespace App\Http\Controllers;

use App\Models\Point;
use App\Support\Checklist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Read-only Open311 GeoReport v2 (https://wiki.open311.org/GeoReport_v2/),
 * JSON only, so a city system can pull what groups chose to publish.
 *
 * Only points of published audits show up. Coordinates are rounded to three
 * decimals (about 100 m), and the note is left out. The typed reference
 * ("em frente ao nº 120") goes in the address: it's what a crew needs to find
 * the place, it already passed the personal data check, and the published
 * report shows it anyway. Newest first, in pages of up to MAX_RESULTS
 * (`page` and `page_size`, an extension to the spec).
 */
class Open311Controller extends Controller
{
    /** Three decimals of a degree is about 110 m of latitude. */
    public const DECIMALS = 3;

    public const MAX_RESULTS = 1000;

    public function services(Checklist $checklist): JsonResponse
    {
        $services = [];
        foreach ($checklist->categories() as $code => $category) {
            $services[] = [
                'service_code' => $code,
                'service_name' => $category['name'],
                'description' => $category['question'],
                'metadata' => false,
                'type' => 'batch',
                'keywords' => '',
                'group' => $checklist->bodies()[$category['body']]['name'],
            ];
        }

        return $this->json($services);
    }

    public function requests(Request $request, Checklist $checklist): JsonResponse
    {
        $size = min(self::MAX_RESULTS, max(1, (int) $request->query('page_size', self::MAX_RESULTS)));
        $page = max(1, (int) $request->query('page', 1));
        $query = $this->published()->with('audit')->orderByDesc('created_at')->orderByDesc('id')
            ->offset(($page - 1) * $size)->limit($size);

        if ($request->filled('service_request_id')) {
            $query->whereIn('id', array_map('trim', explode(',', (string) $request->query('service_request_id'))));
        }
        if ($request->filled('service_code')) {
            $query->whereIn('category', array_map('trim', explode(',', (string) $request->query('service_code'))));
        }
        if ($request->filled('status') && ! in_array('open', explode(',', (string) $request->query('status')), true)) {
            // Every point is "open": the app can't know when the city fixed something.
            $query->whereRaw('1 = 0');
        }
        foreach (['start_date' => '>=', 'end_date' => '<='] as $param => $op) {
            if ($request->filled($param)) {
                $date = $this->parseDate((string) $request->query($param));
                if ($date === null) {
                    return $this->error(400, "Invalid $param. Use a w3 date, like 2026-12-01T00:00:00-03:00.");
                }
                $query->whereHas('audit', fn (Builder $a) => $a->where('walked_at', $op, $date));
            }
        }

        return $this->json($query->get()->map(fn (Point $p) => $this->toRequest($p, $checklist))->all());
    }

    public function request(string $id, Checklist $checklist): JsonResponse
    {
        $point = $this->published()->with('audit')->find($id);
        if ($point === null) {
            return $this->error(404, 'Service request not found.');
        }

        return $this->json([$this->toRequest($point, $checklist)]);
    }

    private function published(): Builder
    {
        // Same rule as the panel: each street by its latest audit, so a re-audit doesn't repeat open requests.
        $current = \App\Reports\Panel::build(app(\App\Support\Checklist::class))->current->pluck('id');

        return Point::query()->whereIn('audit_id', $current)->whereHas('audit', fn (Builder $a) => $a->whereNotNull('published_at'));
    }

    private function toRequest(Point $point, Checklist $checklist): array
    {
        $audit = $point->audit;
        $known = $checklist->has($point->category);
        $name = $known ? $checklist->category($point->category)['name'] : $point->category;
        $agency = $known ? $checklist->bodies()[$checklist->bodyIdOf($point->category)]['name'] : null;
        // Never say it's one person's route: that would show someone walks there alone.
        $walk = $audit->isRoute() ? 'auditoria' : 'auditoria em grupo';

        return [
            'service_request_id' => $point->id,
            'status' => 'open',
            'status_notes' => null,
            'service_name' => $name,
            'service_code' => $point->category,
            'description' => "$name, ".mb_strtolower(Point::SEVERITY_LABELS[$point->severity] ?? "gravidade {$point->severity}")
                .($point->reference !== null ? ", {$point->reference}" : '')
                ." ($walk em {$audit->area_name}). Relatório: ".route('audits.report', $audit),
            'agency_responsible' => $agency,
            'service_notice' => null,
            // Only the day, never the hour: the hour tells when people walk there.
            'requested_datetime' => $audit->walked_at->copy()->startOfDay()->toIso8601String(),
            'updated_datetime' => $audit->published_at->copy()->startOfDay()->toIso8601String(),
            'expected_datetime' => null,
            'address' => $point->reference !== null ? "{$point->reference}, {$audit->area_name}" : $audit->area_name,
            'address_id' => null,
            'zipcode' => null,
            'lat' => $point->hasCoordinates() ? round($point->latitude, self::DECIMALS) : null,
            'long' => $point->hasCoordinates() ? round($point->longitude, self::DECIMALS) : null,
            'media_url' => null,
        ];
    }

    private function parseDate(string $value): ?Carbon
    {
        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, ['Access-Control-Allow-Origin' => '*'],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** GeoReport v2 errors are a list of {code, description}. */
    private function error(int $code, string $description): JsonResponse
    {
        return $this->json([['code' => $code, 'description' => $description]], $code);
    }
}
