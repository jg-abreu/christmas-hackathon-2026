<?php

namespace App\Reports;

use App\Models\Audit;
use App\Models\Point;
use App\Support\Checklist;
use App\Support\Demo;
use App\Support\Neighborhood;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The public panel: what published audits say about each neighborhood.
 *
 * A street's current state is its latest published audit (an audit followed
 * by a published re-audit is history). A mark is "open" while the latest
 * audit of its street still has it; its age counts from the first audit in
 * the chain that had it, matched the same way the before-and-after does.
 * Demo audits count too while the demo is on, so the panel has something to
 * show; their names say they are fictitious.
 */
final class Panel
{
    /** @param  Collection<int, Audit>  $current  the latest published audit of each street */
    private function __construct(
        public readonly Collection $current,
        private readonly Checklist $checklist,
        private readonly CarbonInterface $today,
    ) {
    }

    /**
     * @param  CarbonInterface|null  $today  the day ages count to (now by default)
     * @param  CarbonInterface|null  $until  leave out audits published, or demo audits walked, after this moment
     */
    public static function build(Checklist $checklist, ?CarbonInterface $today = null, ?CarbonInterface $until = null): self
    {
        $shown = Audit::query()
            ->whereNotNull('neighborhood')->whereNotNull('finished_at')
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->whereNotNull('published_at')->when($until, fn ($q) => $q->where('published_at', '<=', $until)))
                ->when(Demo::enabled(), fn ($q) => $q->orWhere(fn ($q) => $q->where('is_demo', true)
                    ->when($until, fn ($q) => $q->where('walked_at', '<=', $until)))))
            ->with(['points', 'previous.points', 'previous.previous.points'])
            ->get();
        $replaced = $shown->pluck('previous_id')->filter()->flip();
        // A street counts once, by its latest audit, even when a group started a
        // new audit instead of "Refazer" (then nothing links the two).
        $current = $shown->reject(fn (Audit $a) => $replaced->has($a->id))
            ->groupBy(fn (Audit $a) => Neighborhood::key($a->neighborhood).'|'.self::streetKey($a->area_name))
            ->map(fn (Collection $same) => $same->sortByDesc(fn (Audit $a) => [$a->walked_at->getTimestamp(), $a->created_at?->getTimestamp()])->first())
            ->values();

        return new self($current, $checklist, $today ?? now());
    }

    /**
     * One row per neighborhood, the ones with the oldest open mark first.
     *
     * @return list<array{name: string, key: string, streets: int, critical: int, open: int, oldest: int|null}>
     */
    public function neighborhoods(): array
    {
        $rows = $this->current->groupBy(fn (Audit $a) => Neighborhood::key($a->neighborhood))
            ->map(function (Collection $audits, string $key) {
                $open = $this->openMarks($audits);

                return [
                    'name' => $audits->first()->neighborhood,
                    'key' => $key,
                    'streets' => $audits->count(),
                    'critical' => $audits->sum(fn (Audit $a) => Assessment::of($a, $this->checklist)->count(Assessment::CRITICAL)),
                    'open' => $open->count(),
                    'oldest' => $open->max('days'),
                ];
            })->values()->all();
        usort($rows, fn ($a, $b) => [$b['oldest'] ?? -1, $b['critical']] <=> [$a['oldest'] ?? -1, $a['critical']]);

        return $rows;
    }

    /** @return Collection<int, Audit> the current audits of one neighborhood, latest walk first */
    public function streets(string $key): Collection
    {
        return $this->current
            ->filter(fn (Audit $a) => Neighborhood::key($a->neighborhood) === $key)
            ->sortByDesc('walked_at')->values();
    }

    /**
     * The open marks of some audits, oldest first.
     *
     * @param  Collection<int, Audit>  $audits
     * @return Collection<int, array{point: Point, audit: Audit, since: CarbonInterface, days: int}>
     */
    public function openMarks(Collection $audits): Collection
    {
        return $audits->flatMap(fn (Audit $audit) => $audit->points->map(function (Point $point) use ($audit) {
            $since = self::firstSeen($point, $audit);

            return [
                'point' => $point,
                'audit' => $audit,
                'since' => $since,
                'days' => (int) $since->copy()->startOfDay()->diffInDays($this->today->copy()->startOfDay()),
            ];
        }))->sortByDesc('days')->values();
    }

    /** "Rua das Flores", "rua das  flores" and "Rua das Flôres" are the same street. */
    public static function streetKey(string $area): string
    {
        $plain = \Illuminate\Support\Str::ascii(mb_strtolower($area));
        // "Rua das Acácias, do nº 100 ao 300", "R. das Acacias 100 a 300": the same stretch.
        // Street-type words, connectors and the words around the numbers don't count.
        $skip = ['r', 'rua', 'av', 'avenida', 'tv', 'travessa', 'estr', 'estrada', 'pca', 'praca',
            'a', 'ao', 'ate', 'da', 'das', 'de', 'do', 'dos', 'e', 'n', 'no', 'num', 'numero', 'o'];
        $words = preg_split('/[^a-z0-9]+/', $plain, -1, PREG_SPLIT_NO_EMPTY);

        return implode(' ', array_values(array_filter($words, fn ($w) => ! in_array($w, $skip, true))));
    }

    /** "1 dia", "12 dias". */
    public static function age(int $days): string
    {
        return $days.' '.($days === 1 ? 'dia' : 'dias');
    }

    /** "aberta hoje", "aberta há 12 dias" */
    public static function openFor(int $days, string $word = 'aberta'): string
    {
        return $days === 0 ? $word.' hoje' : $word.' há '.self::age($days);
    }

    /** The walk of the earliest audit in the chain that already had this mark. */
    public static function firstSeen(Point $point, Audit $audit): CarbonInterface
    {
        $since = $audit->walked_at;
        $earlier = $audit->previous;
        // Re-audits of re-audits are rare; three levels are loaded, deeper ones are fetched as needed.
        while ($earlier !== null && $earlier->points->contains(fn (Point $old) => Comparison::samePlace($old, $point))) {
            $since = $earlier->walked_at;
            $earlier = $earlier->previous;
        }

        return $since;
    }
}
