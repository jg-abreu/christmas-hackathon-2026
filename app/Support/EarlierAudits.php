<?php

namespace App\Support;

use App\Models\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Finds published audits of the same street, so a new walk there can be compared
 * with the last one. Only published audits: those are public through Open311 already,
 * while the others stay reachable by their link alone.
 */
class EarlierAudits
{
    public const LIMIT = 3;

    /** @return Collection<int, Audit> newest walk first */
    public function forArea(string $area): Collection
    {
        $street = self::street($area);
        if (mb_strlen($street) < 3) {
            return collect();
        }

        return Audit::query()
            ->whereNotNull('published_at')
            ->where('is_demo', false)
            ->orderByDesc('walked_at')
            ->get(['id', 'area_name', 'walked_at'])
            ->filter(fn (Audit $audit) => self::street($audit->area_name) === $street)
            ->take(self::LIMIT)
            ->values();
    }

    /**
     * The street part of an area name: what comes before the first comma or dash,
     * without accents, case or extra spaces. "Rua Bela, Centro" and
     * "rua bela - da estação até a escola" both give "rua bela".
     */
    public static function street(string $area): string
    {
        $first = preg_split('/\s*(?:,|\s-\s|–|—)\s*/u', trim($area))[0] ?? '';

        return preg_replace('/\s+/', ' ', Str::lower(Str::ascii($first)));
    }
}
