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
     * @param  list<array{id: string, name: string, before: string, after: string, change: int, problemsBefore: int, problemsAfter: int}>  $criteria
     * @param  Collection<int, Point>  $notFoundAgain
     */
    public function __construct(
        public readonly Audit $previous,
        public readonly Assessment $before,
        public readonly Assessment $after,
        public readonly array $criteria,
        public readonly Collection $notFoundAgain,
        public readonly int $seenAgain,
    ) {
    }

    /** Items that got better and items that got worse since the previous audit. */
    public function improved(): int
    {
        return count(array_filter($this->criteria, fn (array $c) => $c['change'] > 0));
    }

    public function worsened(): int
    {
        return count(array_filter($this->criteria, fn (array $c) => $c['change'] < 0));
    }

    public static function of(Audit $current, Audit $previous, Checklist $checklist): self
    {
        $before = Assessment::of($previous, $checklist);
        $after = Assessment::of($current, $checklist);

        $criteria = [];
        foreach ($before->criteria as $i => $old) {
            $new = $after->criteria[$i];
            $criteria[] = [
                'id' => $old['id'],
                'name' => $old['name'],
                'before' => $old['status'],
                'after' => $new['status'],
                // 1 when it got better, -1 when it got worse, 0 when it's the same or either side wasn't evaluated.
                'change' => isset(Assessment::RANK[$old['status']], Assessment::RANK[$new['status']])
                    ? Assessment::RANK[$old['status']] <=> Assessment::RANK[$new['status']]
                    : 0,
                'problemsBefore' => $old['problems'],
                'problemsAfter' => $new['problems'],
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
