<?php

namespace App\Support;

use App\Models\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Finds published audits of the same street, so a new walk there can be compared
 * with the last one. Only published audits: those are public through Open311 already,
 * while the others stay reachable by their link alone.
 */
class EarlierAudits
{
    public const LIMIT = 3;

    /** @return Collection<int, Audit> newest walk first */
    public function forArea(string $area, ?string $neighborhood = null): Collection
    {
        $place = $neighborhood !== null && trim($neighborhood) !== '' ? Neighborhood::key($neighborhood) : null;
        $street = self::street($area);
        if (mb_strlen($street) < 3) {
            return collect();
        }

        return Audit::query()
            ->whereNotNull('published_at')
            ->where('is_demo', false)
            ->orderByDesc('walked_at')
            ->get(['id', 'area_name', 'neighborhood', 'walked_at'])
            // A street with the same name in another neighborhood is another street.
            ->filter(fn (Audit $audit) => $place === null || $audit->neighborhood === null || Neighborhood::key($audit->neighborhood) === $place)
            ->filter(fn (Audit $audit) => self::sameStreet(self::street($audit->area_name), $street))
            ->take(self::LIMIT)
            ->values();
    }

    /** Words people leave out or abbreviate ("Rua", "Av.", "das"), ignored when comparing. */
    private const OPTIONAL = ['r', 'rua', 'av', 'avenida', 'tv', 'travessa', 'estr', 'estrada',
        'pca', 'praca', 'lgo', 'largo', 'da', 'das', 'de', 'do', 'dos', 'e'];

    /** Common abbreviations in Rio street names, spelled out before comparing. */
    private const ABBREVIATIONS = ['prof' => 'professor', 'profa' => 'professora', 'dr' => 'doutor', 'dra' => 'doutora',
        'pres' => 'presidente', 'gen' => 'general', 'gal' => 'general', 'mal' => 'marechal', 'cel' => 'coronel',
        'cap' => 'capitao', 'alm' => 'almirante', 'eng' => 'engenheiro', 'pe' => 'padre', 'sta' => 'santa',
        'sto' => 'santo', 'n' => 'nossa', 'sra' => 'senhora'];

    /**
     * Same street, give or take the street type, articles and a typo or two:
     * "Rua das Laranjeiras" matches "R. Laranjeiras" and "rua das laranjeras".
     */
    public static function sameStreet(string $a, string $b): bool
    {
        $a = self::core($a);
        $b = self::core($b);
        if ($a === [] || $b === []) {
            return false;
        }
        // Look for the shorter name inside the longer one, word by word, so
        // "Henrique Costa" finds "Professor Henrique Costa" and "Rua Bela perto
        // da praça" (no comma) finds "Rua Bela". A one-word name only counts at
        // the start, or "Bela" would find every street with "Bela" in it.
        [$short, $long] = count($a) <= count($b) ? [$a, $b] : [$b, $a];
        $x = implode(' ', $short);
        $starts = count($short) > 1 ? count($long) - count($short) : 0;
        for ($i = 0; $i <= $starts; $i++) {
            $y = implode(' ', array_slice($long, $i, count($short)));
            $length = min(strlen($x), strlen($y));
            if ($x === $y || ($length >= 6 && levenshtein($x, $y) <= ($length >= 15 ? 2 : 1))) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private static function core(string $street): array
    {
        $words = preg_split('/[\s.()]+/', $street, -1, PREG_SPLIT_NO_EMPTY);

        $words = array_map(fn (string $word) => self::ABBREVIATIONS[$word] ?? $word, $words);

        return array_values(array_diff($words, self::OPTIONAL));
    }

    /**
     * The street part of an area name: what comes before the first comma or dash,
     * without accents, case or extra spaces. "Rua Bela, Centro" and
     * "rua bela - da estação até a escola" both give "rua bela".
     */
    public static function street(string $area): string
    {
        $first = preg_split('/\s*(?:,|\s-\s|–|—)\s*/u', trim($area))[0] ?? '';

        return preg_replace('/\s+/', ' ', Str::lower(Str::ascii($first)));
    }
}
