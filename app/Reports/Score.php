<?php

namespace App\Reports;

use App\Models\Audit;
use App\Support\Checklist;
use InvalidArgumentException;

/**
 * Score of an audit, from 0 (many serious problems) to 10 (nothing found),
 * with one decimal place.
 *
 * Each criterion starts at 10 and loses points per problem marked in it:
 * 1 for severity 1, 2 for severity 2, 3.5 for severity 3, never going below 0.
 * The overall score is the average of all criteria in the checklist, so a
 * criterion with nothing marked counts as 10. The math runs in tenths so
 * there's no floating point drift.
 *
 * The group's answer at the end of the walk limits its criterion: "the middle
 * answer" (e.g. "Escuro em alguns trechos") keeps it at 7 at most, the worst
 * answer (e.g. "Escuro") at 4, and so does a place marked "Evito passar".
 * "Não sei dizer" limits nothing. When the walk has a place people avoid or a
 * worst answer, the overall score stays at 6 at most, because untouched
 * criteria count as 10 and would otherwise make a street people avoid read as
 * a good one.
 */
final class Score
{
    public const MAX = 10;

    /** Highest score, in tenths, a criterion can get for each answer of the group (1 = fine, no limit). */
    public const RATING_CAPS = [2 => 70, 3 => 40];

    /** Highest score, in tenths, of a criterion with a place marked "Evito passar". */
    public const AVOIDED_CAP = 40;

    /** Highest overall score, in tenths, when something in the walk was serious. */
    public const SERIOUS_CAP = 60;

    /**
     * @param  list<array{id: string, name: string, problems: int, score: float, rating: int|null, limited: bool}>  $criteria
     */
    public function __construct(
        public readonly float $overall,
        public readonly array $criteria,
        public readonly int $avoided = 0,
    ) {
    }

    /** Penalty in tenths of a point. */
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
        $serious = false;
        foreach ($checklist->categories() as $id => $category) {
            $points = $byCategory->get($id, collect());
            $lost = $points->sum(fn ($point) => self::penalty($point->severity));
            $fromPoints = max(0, self::MAX * 10 - $lost);
            $rating = $audit->rating($id);
            $cap = self::RATING_CAPS[$rating] ?? self::MAX * 10;
            if ($points->contains('severity', 3)) {
                $cap = min($cap, self::AVOIDED_CAP);
            }
            $serious = $serious || $rating === 3 || $points->contains('severity', 3);
            $criteria[] = [
                'id' => $id,
                'name' => $category['name'],
                'problems' => $points->count(),
                'rating' => $rating,
                'limited' => $cap < $fromPoints,
                'tenths' => min($fromPoints, $cap),
            ];
        }
        $tenths = collect($criteria)->avg('tenths') ?? self::MAX * 10;
        if ($serious) {
            $tenths = min($tenths, self::SERIOUS_CAP);
        }
        $overall = round($tenths / 10, 1);
        $criteria = array_map(function (array $c) {
            $c['score'] = $c['tenths'] / 10.0;
            unset($c['tenths']);

            return $c;
        }, $criteria);

        $avoided = $audit->points->where('severity', 3)->count();

        return new self($overall, $criteria, $avoided);
    }

    /** The lowest criterion that lost points, or null when nothing did. */
    public function worst(): ?array
    {
        $marked = array_filter($this->criteria, fn (array $c) => $c['score'] < self::MAX);
        if ($marked === []) {
            return null;
        }
        usort($marked, fn (array $a, array $b) => $a['score'] <=> $b['score']);

        return $marked[0];
    }

    /** One sentence under the overall score that never contradicts what was marked. */
    public function verdict(): string
    {
        if ($this->worst() === null) {
            return 'Nenhum problema no caminho.';
        }
        if ($this->avoided > 0) {
            return $this->avoided === 1
                ? '1 lugar marcado como "Evito passar". Comece os pedidos por ele.'
                : "{$this->avoided} lugares marcados como \"Evito passar\". Comece os pedidos por eles.";
        }

        return $this->overall >= 8
            ? 'Poucos problemas no caminho.'
            : ($this->overall >= 5 ? 'Problemas que pedem atenção da prefeitura.' : 'Muitos problemas sérios no caminho.');
    }

    /** "9,5" or "10", the way people write grades in Brazil. */
    public static function format(float $score): string
    {
        $text = number_format($score, 1, ',', '');

        return str_ends_with($text, ',0') ? substr($text, 0, -2) : $text;
    }
}
