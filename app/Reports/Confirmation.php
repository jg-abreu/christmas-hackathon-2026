<?php

namespace App\Reports;

use App\Models\Audit;
use App\Models\Point;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A point is "confirmed" when another finished audit marked the same category
 * in the same place: within CONFIRM_METERS by GPS, or, for the re-audits of the
 * same area, with the same written reference.
 *
 * Only audits the viewer could already see count: the one this audit redoes,
 * the ones that redo it, and published audits. A private audit never confirms
 * someone else's point, so nobody learns that it exists.
 */
final class Confirmation
{
    public const CONFIRM_METERS = 50;

    /** About 50 m in degrees, to narrow the database search before the exact distance. */
    private const BOX_DEGREES = 0.0006;

    /** @param  array<string, true>  $confirmed  point ids */
    private function __construct(private readonly array $confirmed)
    {
    }

    public function isConfirmed(Point $point): bool
    {
        return isset($this->confirmed[$point->id]);
    }

    public function count(): int
    {
        return count($this->confirmed);
    }

    public static function of(Audit $audit): self
    {
        $related = Audit::query()->whereNotNull('finished_at')
            ->where(fn (Builder $q) => $q->where('previous_id', $audit->id)
                ->when($audit->previous_id, fn (Builder $q) => $q->orWhere('id', $audit->previous_id)))
            ->with('points')->get()->flatMap->points;

        $confirmed = [];
        foreach ($audit->points as $point) {
            $others = $related;
            if ($point->hasCoordinates()) {
                $others = $others->concat(self::publishedNear($point, $audit));
            }
            if ($others->contains(fn (Point $other) => Comparison::samePlace($point, $other, self::CONFIRM_METERS))) {
                $confirmed[$point->id] = true;
            }
        }

        return new self($confirmed);
    }

    /** @return Collection<int, Point> */
    private static function publishedNear(Point $point, Audit $audit): Collection
    {
        return Point::query()
            ->where('audit_id', '!=', $audit->id)
            ->where('category', $point->category)
            ->whereBetween('latitude', [$point->latitude - self::BOX_DEGREES, $point->latitude + self::BOX_DEGREES])
            ->whereBetween('longitude', [$point->longitude - self::BOX_DEGREES, $point->longitude + self::BOX_DEGREES])
            ->whereHas('audit', fn (Builder $a) => $a->whereNotNull('published_at'))
            ->get();
    }
}
