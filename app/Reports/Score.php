<?php

namespace App\Reports;

use App\Models\Audit;
use App\Support\Checklist;
use InvalidArgumentException;

/**
 * Score of an audit, from 0 (many serious problems) to 100 (nothing found).
 *
 * Each criterion starts at 100 and loses points per problem marked in it:
 * 10 for severity 1, 20 for severity 2, 35 for severity 3, never going below 0.
 * The overall score is the average of all criteria in the checklist, so a
 * criterion with nothing marked counts as 100.
 */
final class Score
{
    public const MAX = 100;

    /**
     * @param  list<array{id: string, name: string, problems: int, score: int}>  $criteria
     */
    public function __construct(public readonly int $overall, public readonly array $criteria)
    {
    }

    public static function penalty(int $severity): int
    {
        return match ($severity) {
            1 => 10,
            2 => 20,
            3 => 35,
            default => throw new InvalidArgumentException('Severity must be between 1 and 3'),
        };
    }

    public static function of(Audit $audit, Checklist $checklist): self
    {
        $byCategory = $audit->points->groupBy('category');
        $criteria = [];
        foreach ($checklist->categories() as $id => $category) {
            $points = $byCategory->get($id, collect());
            $lost = $points->sum(fn ($point) => self::penalty($point->severity));
            $criteria[] = [
                'id' => $id,
                'name' => $category['name'],
                'problems' => $points->count(),
                'score' => max(0, self::MAX - $lost),
            ];
        }
        $overall = (int) round(collect($criteria)->avg('score') ?? self::MAX);

        return new self($overall, $criteria);
    }
}
