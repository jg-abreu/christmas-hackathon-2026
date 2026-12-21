<?php

namespace App\Reports;

use App\Models\Audit;
use App\Support\Checklist;

/**
 * What the walk found, item by item, without a single overall grade.
 *
 * An item with points marked gets its status from them: critical when one of
 * them is "Evito passar", attention otherwise. The group is asked about the
 * other items at the end of the walk, and the answer sets their status:
 * critical for the bad answer (e.g. "Escuro"), attention for the middle one
 * (e.g. "Escuro em alguns trechos"), good for the good one, and unknown for
 * "Não sei dizer". An item with no mark and no answer (audits finished before
 * the question existed) counts as good.
 *
 * A number from 0 to 10 used to sum all of this up. It mixed things that don't
 * offset each other (a dark street and a broken sidewalk) and looked more
 * precise than a few people's impressions on one night can be.
 */
final class Assessment
{
    public const GOOD = 'good';

    public const ATTENTION = 'attention';

    public const CRITICAL = 'critical';

    public const UNKNOWN = 'unknown';

    /** Worse statuses have higher ranks; unknown has none. */
    public const RANK = [self::GOOD => 1, self::ATTENTION => 2, self::CRITICAL => 3];

    public const LABELS = [
        self::GOOD => 'Bom',
        self::ATTENTION => 'Atenção',
        self::CRITICAL => 'Crítico',
        self::UNKNOWN => 'Não avaliado',
    ];

    /**
     * @param  list<array{id: string, name: string, problems: int, rating: int|null, status: string}>  $criteria
     */
    public function __construct(
        public readonly array $criteria,
        public readonly int $avoided = 0,
    ) {
    }

    public static function of(Audit $audit, Checklist $checklist): self
    {
        $byCategory = $audit->points->groupBy('category');
        $criteria = [];
        foreach ($checklist->categories() as $id => $category) {
            $points = $byCategory->get($id, collect());
            $rating = $audit->rating($id);
            $criteria[] = [
                'id' => $id,
                'name' => $category['name'],
                'problems' => $points->count(),
                'rating' => $rating,
                'status' => match (true) {
                    // A marked item gets its status from the marks alone.
                    $points->contains('severity', 3) => self::CRITICAL,
                    $points->isNotEmpty() => self::ATTENTION,
                    $rating === 3 => self::CRITICAL,
                    $rating === 2 => self::ATTENTION,
                    $audit->answeredDontKnow($id) => self::UNKNOWN,
                    default => self::GOOD,
                },
            ];
        }

        return new self($criteria, $audit->points->where('severity', 3)->count());
    }

    public static function label(string $status): string
    {
        return self::LABELS[$status];
    }

    /** "itens críticos", "item bom": the words after a count in the summary. */
    public static function countLabel(string $status, int $count): string
    {
        $one = $count === 1;

        return ($one ? 'item ' : 'itens ').match ($status) {
            self::GOOD => $one ? 'bom' : 'bons',
            self::ATTENTION => 'em atenção',
            self::CRITICAL => $one ? 'crítico' : 'críticos',
            self::UNKNOWN => $one ? 'não avaliado' : 'não avaliados',
        };
    }

    /** How many items have the status. */
    public function count(string $status): int
    {
        return count(array_filter($this->criteria, fn (array $c) => $c['status'] === $status));
    }

    /** One sentence under the summary that never contradicts what was marked. */
    public function verdict(): string
    {
        if ($this->avoided > 0) {
            return $this->avoided === 1
                ? '1 lugar marcado como "Evito passar". Ele já está nos pedidos à prefeitura.'
                : "{$this->avoided} lugares marcados como \"Evito passar\". Eles já estão nos pedidos à prefeitura.";
        }
        if (($critical = $this->count(self::CRITICAL)) > 0) {
            return $critical === 1
                ? '1 item crítico. Ele já está nos pedidos à prefeitura.'
                : "{$critical} itens críticos. Eles já estão nos pedidos à prefeitura.";
        }
        if ($this->count(self::ATTENTION) > 0) {
            return 'Há pontos de atenção, nada crítico.';
        }
        if ($this->count(self::GOOD) === 0) {
            return 'Nenhum item avaliado.';
        }

        return 'Nenhum problema no caminho.';
    }
}
