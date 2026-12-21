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
        '/(?<![\w.])@[A-Za-z0-9_.]{3,}/' => 'parece ter um perfil de rede social',
        // "a Carla Mendes que mora no 45".
        '/\b\p{Lu}\p{Ll}+(?:\s+\p{Lu}\p{Ll}+)*\s+(?i:que\s+mora|mora\s+(?:no|na|em|ali|aqui))\b/u' => 'parece ter o nome de uma pessoa',
        // "o vigia Fulano", "porteiro Zé", "a moça chamada Ana": a role word followed by a name.
        '/\b(?i:vigia|porteir[oa]|s[íi]ndic[oa]|morador[a]?|moradora|dono|moç[oa]|rapaz|flanelinha|motorista|gerente|caseir[oa]|zelador[a]?|chamad[oa]|apelidad[oa]|conhecid[oa]\s+como)\s+\p{Lu}\p{Ll}+/u' => 'parece ter o nome de uma pessoa',
    ];

    /** "Dona Carla", "seu João", "Sra. Mendes": a title followed by a name. */
    private const TITLED_NAME = '/(?<before>[\p{L}.]+\s+)?\b(?i:dona|seu|sr|sra|srta|senhor|senhora|doutor|doutora|dr|dra|tia|tio|vizinh[oa]|d)\.?\s+\p{Lu}\p{Ll}+/u';

    /**
     * Words that make "Dona Mariana" a place, not a person: Rio is full of
     * "Rua Dona Mariana", "Rua Doutor Satamini", "Praça Seu Lunga".
     */
    private const PLACE_WORDS = ['rua', 'r.', 'avenida', 'av.', 'av', 'travessa', 'tv.', 'praça', 'pça.', 'largo', 'estrada',
        'alameda', 'rodovia', 'ladeira', 'beco', 'viela', 'vila', 'escola', 'colégio', 'clínica', 'hospital', 'posto',
        'igreja', 'capela', 'parque', 'jardim', 'conjunto', 'condomínio', 'edifício', 'túnel', 'viaduto', 'ponte',
        'estação', 'campo', 'morro', 'comunidade', 'creche', 'ciep', 'praia', 'mercado', 'shopping'];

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
        preg_match_all(self::TITLED_NAME, $text, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $before = mb_strtolower(trim($match['before'] ?? ''));
            if (! in_array($before, self::PLACE_WORDS, true)) {
                return 'parece ter o nome de uma pessoa';
            }
        }

        return null;
    }
}
