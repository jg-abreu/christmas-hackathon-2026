<?php

namespace App\Reports;

use App\Models\Audit;
use App\Models\Point;
use App\Support\Checklist;
use App\Support\Demo;
use App\Support\Neighborhood;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The consolidated report of one week (Monday to Sunday, Brasília time) that
 * the project sends to the city: what is still open in each neighborhood at
 * the end of the week, split by the city body that handles it, plus what the
 * week's audits added and what re-audits no longer found.
 *
 * It is built from the panel as it stood at the end of the week, so it only
 * holds published audits (and the fictitious demo while it is on). Places are
 * rounded to about 100 m and walks show only the day.
 */
final class WeeklyReport
{
    /**
     * @param  Collection<int, Audit>  $new  audits published during the week
     * @param  array<string, array{body: array, items: list<array>}>  $bodies  open problems per body, in checklist order
     * @param  list<array>  $neighborhoods  the panel rows at the end of the week
     * @param  list<array>  $cleared  marks a re-audit of the week no longer found
     */
    private function __construct(
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly Collection $new,
        public readonly array $bodies,
        public readonly array $neighborhoods,
        public readonly array $cleared,
    ) {
    }

    /** "2026-51" for the ISO week of a moment. */
    public static function keyOf(CarbonImmutable $moment): string
    {
        return sprintf('%d-%02d', $moment->isoWeekYear, $moment->isoWeek);
    }

    /** The last full week before now. */
    public static function lastKey(?CarbonImmutable $now = null): string
    {
        return self::keyOf(($now ?? CarbonImmutable::now())->subWeek());
    }

    /** When an audit sent now goes out: the Monday after this week, at 9h (on a Monday, the next one). */
    public static function nextSend(?CarbonImmutable $now = null): CarbonImmutable
    {
        return ($now ?? CarbonImmutable::now())->next(CarbonImmutable::MONDAY)->setTime(9, 0);
    }

    /** Monday 00:00 of a week key, or null if the key is not a real week. */
    public static function startOf(string $key): ?CarbonImmutable
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $key, $m)) {
            return null;
        }
        $start = CarbonImmutable::now()->setISODate((int) $m[1], (int) $m[2])->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();

        return self::keyOf($start) === $key ? $start : null;
    }

    public static function build(string $key, Checklist $checklist): self
    {
        $start = self::startOf($key) ?? throw new \InvalidArgumentException("Not a week: $key");
        $end = $start->endOfWeek(CarbonImmutable::SUNDAY)->endOfDay();
        // An open week counts days up to now, like the panel, not up to Sunday.
        $until = $end->isFuture() ? CarbonImmutable::now() : $end;
        $panel = Panel::build($checklist, $until, $end);

        $new = $panel->current->merge($panel->current->pluck('previous')->filter())
            ->filter(fn (Audit $a) => self::shownAt($a)?->between($start, $end) ?? false)
            ->unique('id')->sortBy('walked_at')->values();

        // One spelling per neighborhood, the panel's: "(ficticio)" and "(fictício)" are one place.
        $names = [];
        foreach ($panel->neighborhoods() as $row) {
            $names[$row['key']] = $row['name'];
        }
        $place = fn (Audit $a) => $names[Neighborhood::key((string) $a->neighborhood)] ?? $a->neighborhood;

        $bodies = [];
        foreach ($checklist->bodies() as $bodyId => $body) {
            $bodies[$bodyId] = ['body' => $body, 'items' => []];
        }
        $confirmations = [];
        foreach ($panel->openMarks($panel->current) as $mark) {
            $point = $mark['point'];
            $confirmation = $confirmations[$mark['audit']->id] ??= Confirmation::of($mark['audit']);
            if (! $checklist->has($point->category)) {
                continue;
            }
            $bodies[$checklist->bodyIdOf($point->category)]['items'][] = [
                'neighborhood' => $place($mark['audit']),
                'audit' => $mark['audit'],
                'category' => $checklist->category($point->category)['name'],
                'severity' => $point->severity,
                'place' => CityRequest::place($point, false),
                'note' => $point->note,
                'since' => $mark['since'],
                'days' => $mark['days'],
                'whole' => null,
                'confirmed' => $confirmation->isConfirmed($point),
                // New = first seen in an audit that reaches the report this week.
                'new' => (self::shownAt($mark['audit'])?->between($start, $end) ?? false)
                    && $mark['since']->equalTo($mark['audit']->walked_at),
            ];
        }
        foreach ($panel->current as $audit) {
            foreach (CityRequest::of($audit, $checklist, false) as $request) {
                foreach ($request->rated as $id) {
                    $bodies[$request->bodyId]['items'][] = [
                        'neighborhood' => $place($audit),
                        'audit' => $audit,
                        'category' => $checklist->category($id)['name'],
                        'severity' => $audit->rating($id) === 3 ? 3 : 2,
                        'place' => 'no trecho todo',
                        'note' => null,
                        'since' => $audit->walked_at,
                        'days' => (int) $audit->walked_at->copy()->startOfDay()->diffInDays($until->startOfDay()),
                        'whole' => $checklist->ratingLabel($id, $audit->rating($id)),
                        'confirmed' => false,
                        'new' => self::shownAt($audit)?->between($start, $end) ?? false,
                    ];
                }
            }
        }
        foreach ($bodies as $bodyId => $entry) {
            // Marked places first, then the group's answers for the whole stretch; oldest first within each.
            usort($entry['items'], fn ($a, $b) => [$a['neighborhood'], $a['whole'] !== null, -$a['days'], -$a['severity']]
                <=> [$b['neighborhood'], $b['whole'] !== null, -$b['days'], -$b['severity']]);
            $bodies[$bodyId]['items'] = $entry['items'];
        }
        $bodies = array_filter($bodies, fn ($entry) => $entry['items'] !== []);

        $cleared = [];
        foreach ($new as $audit) {
            $previous = $audit->previous;
            if ($previous === null || ! $panel->current->contains('id', $audit->id)) {
                continue;
            }
            foreach ($previous->points as $old) {
                if (! $audit->points->contains(fn (Point $p) => Comparison::samePlace($old, $p)) && $checklist->has($old->category)) {
                    $cleared[] = [
                        'neighborhood' => $place($audit),
                        'audit' => $audit,
                        'category' => $checklist->category($old->category)['name'],
                        'place' => CityRequest::place($old, false),
                    ];
                }
            }
        }

        return new self($start, $end, $new, $bodies, $panel->neighborhoods(), $cleared);
    }

    /** When an audit became public: its publishing, or its walk for the demo. */
    private static function shownAt(Audit $audit): ?CarbonImmutable
    {
        $at = $audit->published_at ?? ($audit->is_demo && Demo::enabled() ? $audit->walked_at : null);

        return $at === null ? null : CarbonImmutable::instance($at);
    }

    public function key(): string
    {
        return self::keyOf($this->start);
    }

    /** "15/12 a 21/12/2026" */
    public function period(): string
    {
        return $this->start->format('d/m').' a '.$this->end->format('d/m/Y');
    }

    public function openCount(): int
    {
        return array_sum(array_map(fn ($entry) => count($entry['items']), $this->bodies));
    }

    /** Nothing new and nothing open: no report page. */
    public function isEmpty(): bool
    {
        return $this->new->isEmpty() && $this->bodies === [] && $this->cleared === [];
    }

    /** Only weeks with new audits go out by e-mail, so the city doesn't get the same list every Monday. */
    public function isWorthSending(): bool
    {
        return $this->new->isNotEmpty();
    }

    /** The week is still going on: the page is a preview of next Monday's report. */
    public function isOpen(): bool
    {
        return $this->end->isFuture();
    }

    /** Plain text, for the e-mail and the command line. */
    public function text(): string
    {
        $severity = [1 => 'incomoda', 2 => 'preocupa', 3 => 'evito passar'];
        $out = 'Relatório semanal da Auditoria Noturna, semana de '.$this->period()."\n\n";
        $out .= 'Auditorias de segurança noturna feitas a pé por moradores, pelo método da ONU-Habitat e da ONU Mulheres. '
            .'Só entram auditorias publicadas. Os locais estão arredondados (uns 100 metros).'."\n\n";
        $out .= 'Nesta semana: '.$this->new->count().' '.($this->new->count() === 1 ? 'auditoria nova' : 'auditorias novas')
            .'. Problemas em aberto: '.$this->openCount().'.'."\n";
        foreach ($this->bodies as $entry) {
            $out .= "\n== ".$entry['body']['name']." ==\n";
            $neighborhood = null;
            foreach ($entry['items'] as $item) {
                if ($item['neighborhood'] !== $neighborhood) {
                    $neighborhood = $item['neighborhood'];
                    $out .= "\n".$neighborhood."\n";
                }
                $out .= '- '.($item['new'] ? '[NOVO] ' : '').$item['category'].' ('.($item['whole'] !== null ? 'percepção do grupo: "'.$item['whole'].'"' : $severity[$item['severity']]).($item['confirmed'] ? ', confirmado por outra auditoria' : '').'): '
                    .$item['audit']->area_name.($item['place'] !== '' ? ', '.$item['place'] : '').'.'
                    .($item['note'] ? ' '.rtrim(trim($item['note']), '.').'.' : '')
                    .' Desde '.$item['since']->format('d/m/Y').($item['days'] > 0 ? ', '.Panel::openFor($item['days'], 'aberto') : '').'.'."\n";
            }
        }
        if ($this->cleared !== []) {
            $out .= "\n== Não marcados de novo na nova auditoria ==\n";
            foreach ($this->cleared as $item) {
                $out .= '- '.$item['neighborhood'].', '.$item['audit']->area_name.': '.$item['category']
                    .($item['place'] !== '' ? ', '.$item['place'] : '').".\n";
            }
        }
        $out .= "\nRelatório completo: ".route('weekly.show', $this->key())."\n";
        $out .= 'Painel por bairro: '.route('panel.index')."\n";
        $out .= "\nEnviado automaticamente toda segunda-feira pelo projeto Auditoria Noturna. Para deixar de receber, responda a este e-mail.\n";

        return $out;
    }
}
