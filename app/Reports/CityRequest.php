<?php

namespace App\Reports;

use App\Models\Audit;
use App\Models\Point;
use App\Support\Checklist;
use Illuminate\Support\Collection;

/**
 * The formal request for one city body, listing the problems in the
 * categories it is responsible for: the points marked, and the items nobody
 * marked but the group found bad or so-so at the end of the walk (a street
 * that is dark all along has no single place to mark). The group copies it and sends it
 * through the body's own channel; the app never sends anything.
 */
final class CityRequest
{
    private const SEVERITY = [1 => 'incomoda', 2 => 'preocupa', 3 => 'evito passar'];

    /**
     * @param  Collection<int, Point>  $points
     * @param  list<string>  $rated  categories with no mark that the group answered 2 or 3
     */
    public function __construct(
        public readonly string $bodyId,
        public readonly array $body,
        public readonly Collection $points,
        public readonly string $text,
        public readonly array $rated = [],
    ) {
    }

    /** Where a category has no service page of its own. */
    public const HOME_1746 = 'https://www.1746.rio/';

    /**
     * The 1746 service pages for the categories in this request, without
     * repeats: [['name' => 'Reparo de luminária', 'url' => '...'], ...].
     * Categories with no page of their own share the 1746 home page.
     *
     * @return list<array{name: string|null, url: string}>
     */
    public function services(Checklist $checklist): array
    {
        $categories = $this->points->pluck('category')->merge($this->rated)->unique();
        $services = [];
        foreach ($categories as $id) {
            $service = $checklist->category($id)['service'] ?? ['name' => null, 'url' => self::HOME_1746];
            $services[$service['url']] = $service;
        }

        return array_values($services);
    }

    /** @return list<self> one per body that has problems, in checklist order */
    public static function of(Audit $audit, Checklist $checklist, bool $precise = true): array
    {
        $requests = [];
        foreach ($checklist->bodies() as $bodyId => $body) {
            $points = $audit->points
                ->filter(fn (Point $p) => $checklist->has($p->category) && $checklist->bodyIdOf($p->category) === $bodyId)
                ->values();
            $rated = [];
            foreach ($checklist->categories() as $id => $category) {
                if ($checklist->bodyIdOf($id) === $bodyId && in_array($audit->rating($id), [2, 3], true)
                    && ! $audit->points->contains('category', $id)) {
                    $rated[] = $id;
                }
            }
            if ($points->isNotEmpty() || $rated !== []) {
                $requests[] = new self($bodyId, $body, $points,
                    self::text($audit, $body, $points, $rated, $checklist, $precise), $rated);
            }
        }

        return $requests;
    }

    private static function text(Audit $audit, array $body, Collection $points, array $rated, Checklist $checklist, bool $precise): string
    {
        $count = $points->count() + count($rated);
        $out = "Para: {$body['name']}\n";
        $out .= "Assunto: Problemas de segurança no espaço público em {$audit->area_name}\n\n";
        $when = $audit->walked_at->format('d/m/Y').($audit->isRoute() || ! $precise ? '' : ' às '.$audit->walked_at->format('H\hi'));
        // Strangers don't learn that one person walks this way alone: only the owner sees it's a route walk.
        $solo = $audit->isRoute() && $precise;
        $out .= 'Em '.$when.', '.self::who($audit, $precise)
            .($solo ? ' registrou problemas de segurança noturna em ' : ' fez uma auditoria de segurança noturna em ')
            .$audit->area_name
            .', seguindo o método de auditoria de segurança das mulheres da ONU-Habitat e da ONU Mulheres. '
            .($count === 1 ? 'Encontramos 1 problema que depende deste órgão:' : "Encontramos $count problemas que dependem deste órgão:")
            ."\n\n";
        foreach ($points->values() as $i => $point) {
            $out .= ($i + 1).'. '.$checklist->category($point->category)['name']
                .' ('.self::SEVERITY[$point->severity].'): '
                .self::place($point, $precise).'.';
            if ($point->note !== null) {
                $note = trim($point->note);
                $out .= ' '.$note.(str_ends_with($note, '.') ? '' : '.');
            }
            $out .= "\n";
        }
        foreach ($rated as $i => $id) {
            $out .= ($points->count() + $i + 1).'. '.$checklist->category($id)['name'].', no trecho todo: à pergunta "'
                .$checklist->ratings()[$id]['question'].'", '.($solo ? 'respondi' : ($audit->isRoute() ? 'a resposta foi' : 'o grupo respondeu')).' "'
                .$checklist->ratingLabel($id, $audit->rating($id)).'".'."\n";
        }
        $out .= "\n".($count === 1 ? 'Pedimos que esse problema seja avaliado e resolvido.' : 'Pedimos que esses problemas sejam avaliados e resolvidos.')
            ." Depois vamos refazer a auditoria na mesma área para ver o que mudou.\n";

        return $out;
    }

    private static function who(Audit $audit, bool $precise): string
    {
        if ($audit->isRoute()) {
            return $precise ? 'uma pessoa que faz esse trajeto no dia a dia' : 'quem passa por ali';
        }

        return $audit->participants === 1 ? 'uma pessoa' : "um grupo de {$audit->participants} pessoas";
    }

    public static function place(Point $point, bool $precise = true): string
    {
        $parts = [];
        if ($point->reference !== null) {
            $parts[] = $point->reference;
        }
        if ($point->hasCoordinates()) {
            $parts[] = $precise
                ? sprintf('coordenadas %.5f, %.5f', $point->latitude, $point->longitude)
                : sprintf('coordenadas aproximadas %.3f, %.3f', $point->latitude, $point->longitude);
        }

        return implode(', ', $parts);
    }
}
