<?php

namespace App\Support;

/**
 * Finds text that looks like personal data, so it never gets stored.
 * The patterns are deliberately broad: a false alarm costs the group a
 * rewrite, a miss would put someone's data on a public request.
 */
final class PersonalData
{
    private const RULES = [
        '/\b\d{3}\.?\d{3}\.?\d{3}[-.\s]?\d{2}\b/' => 'parece ter um CPF',
        '/[\w.+-]+@[\w-]+\.[\w.]+/' => 'parece ter um e-mail',
        '/(?:\(?\d{2}\)?[\s-]?)?9?\d{4}[\s-]?\d{4}\b/' => 'parece ter um telefone',
        '/\b[A-Za-z]{3}[-\s]?\d[A-Za-z0-9]\d{2}\b/' => 'parece ter uma placa de carro',
    ];

    /** Why the text was rejected (shown to the user, in Portuguese), or null. */
    public static function check(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }
        foreach (self::RULES as $pattern => $reason) {
            if (preg_match($pattern, $text) === 1) {
                return $reason;
            }
        }

        return null;
    }
}
