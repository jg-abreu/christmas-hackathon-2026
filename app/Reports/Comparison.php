<?php

namespace App\Reports;

use App\Models\Audit;
use App\Models\Point;
use App\Support\Checklist;
use App\Support\Geo;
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
     * @param  list<array{id: string, name: string, before: float, after: float, change: float}>  $criteria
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

    public function overallChange(): float
    {
        return round($this->after->overall - $this->before->overall, 1);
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
                'change' => round($new['score'] - $old['score'], 1),
            ];
        }

        $notFoundAgain = $previous->points
            ->reject(fn (Point $old) => $current->points->contains(fn (Point $new) => self::samePlace($old, $new)))
            ->values();

        return new self($previous, $before, $after, $criteria, $notFoundAgain,
            $previous->points->count() - $notFoundAgain->count());
    }

    public static function samePlace(Point $a, Point $b, int $meters = self::MATCH_METERS): bool
    {
        if ($a->category !== $b->category) {
            return false;
        }
        if ($a->hasCoordinates() && $b->hasCoordinates()
            && Geo::meters($a->latitude, $a->longitude, $b->latitude, $b->longitude) <= $meters) {
            return true;
        }
        return self::sameReference($a->reference, $b->reference);
    }

    /**
     * Groups write the same place in different words ("Esquina do bar" and
     * "Esquina do bar, perto do ponto"). Two references match when one holds
     * the other, or when most words of the shorter one are in the longer one.
     */
    public static function sameReference(?string $a, ?string $b): bool
    {
        $x = self::words($a);
        $y = self::words($b);
        if ($x === [] || $y === []) {
            return false;
        }
        if (count($x) > count($y)) {
            [$x, $y] = [$y, $x];
        }
        $shared = count(array_intersect($x, $y));

        return $shared === count($x) || ($shared >= 2 && $shared / count($x) >= 0.6);
    }

    private const STOPWORDS = ['a', 'o', 'as', 'os', 'de', 'da', 'do', 'das', 'dos', 'e', 'em', 'na', 'no', 'nas', 'nos',
        'ao', 'à', 'perto', 'frente', 'um', 'uma', 'com', 'para', 'entre', 'n', 'nº'];

    /** @return list<string> the meaningful words, lowercase and without accents */
    private static function words(?string $text): array
    {
        $plain = \Illuminate\Support\Str::of((string) $text)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish()->toString();
        if ($plain === '') {
            return [];
        }
        $stop = array_map(fn ($w) => \Illuminate\Support\Str::ascii($w), self::STOPWORDS);

        return array_values(array_unique(array_diff(explode(' ', $plain), $stop)));
    }
}
