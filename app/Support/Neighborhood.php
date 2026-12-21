<?php

namespace App\Support;

/**
 * Neighborhood names as people type them ("  tijuca", "VILA DA PENHA") turned
 * into one spelling, so the panel doesn't split a neighborhood in two.
 */
final class Neighborhood
{
    /** Small words that stay lowercase in the middle of a name. */
    private const LOWER = ['de', 'da', 'do', 'das', 'dos', 'e'];

    public static function normalize(?string $name): ?string
    {
        $name = trim(preg_replace('/\s+/u', ' ', (string) $name));
        if ($name === '') {
            return null;
        }
        $words = explode(' ', mb_strtolower($name));
        foreach ($words as $i => $word) {
            // Small words, and notes in parentheses like "(fictícia)", stay as typed in lowercase.
            if ($i > 0 && (in_array($word, self::LOWER, true) || str_starts_with($word, '('))) {
                continue;
            }
            // Hyphenated names capitalize each part.
            $words[$i] = implode('-', array_map(
                fn (string $part) => preg_replace_callback('/^(\(?)(\p{Ll})/u', fn ($m) => $m[1].mb_strtoupper($m[2]), $part),
                explode('-', $word),
            ));
        }

        return implode(' ', $words);
    }

    /** The key two spellings share, for grouping: no accents, no case. */
    public static function key(string $name): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', mb_strtolower($name)) ?: mb_strtolower($name);

        return trim(preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');
    }
}
