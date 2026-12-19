<?php

namespace App\Reports;

use App\Models\Audit;
use App\Models\Point;
use App\Support\Checklist;
use Illuminate\Support\Collection;

/**
 * Before and after for a re-audit of the same area.
 *
 * A point from the first audit counts as "seen again" when the new audit has a
 * point in the same category that is either within MATCH_METERS of it or has
 * the same written reference. Points not seen again are reported as "not found
 * this time", which is the closest the app can get to "fixed": nobody checks
 * them one by one.
 */
final class Comparison
{
    public const MATCH_METERS = 30;

    /**
     * @param  list<array{id: string, name: string, before: int, after: int, change: int}>  $criteria
     * @param  Collection<int, Point>  $notFoundAgain
     */
    public function __construct(
        public readonly Audit $previous,
        public readonly Score $before,
        public readonly Score $after,
        public readonly array $criteria,
        public readonly Collection $notFoundAgain,
        public readonly int $seenAgain,
    ) {
    }

    public function overallChange(): int
    {
        return $this->after->overall - $this->before->overall;
    }

    public static function of(Audit $current, Audit $previous, Checklist $checklist): self
    {
        $before = Score::of($previous, $checklist);
        $after = Score::of($current, $checklist);

        $criteria = [];
        foreach ($before->criteria as $i => $old) {
            $new = $after->criteria[$i];
            $criteria[] = [
                'id' => $old['id'],
                'name' => $old['name'],
                'before' => $old['score'],
                'after' => $new['score'],
                'change' => $new['score'] - $old['score'],
            ];
        }

        $notFoundAgain = $previous->points
            ->reject(fn (Point $old) => $current->points->contains(fn (Point $new) => self::samePlace($old, $new)))
            ->values();

        return new self($previous, $before, $after, $criteria, $notFoundAgain,
            $previous->points->count() - $notFoundAgain->count());
    }

    public static function samePlace(Point $a, Point $b): bool
    {
        if ($a->category !== $b->category) {
            return false;
        }
        if ($a->hasCoordinates() && $b->hasCoordinates()
            && self::meters($a->latitude, $a->longitude, $b->latitude, $b->longitude) <= self::MATCH_METERS) {
            return true;
        }
        $ref = self::normalize($a->reference);

        return $ref !== '' && $ref === self::normalize($b->reference);
    }

    /** Distance between two coordinates in meters (haversine). */
    public static function meters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
    }

    private static function normalize(?string $text): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $text)));
    }
}
