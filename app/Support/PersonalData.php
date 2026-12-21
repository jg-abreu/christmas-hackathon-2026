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
        // "o seu joaquim do bar", "a dona maria da banca": a title and a name in lowercase.
        '/\b(?i:o|a)\s+(?i:seu|dona|sr|sra)\.?\s+\p{L}+\s+(?i:d[oa]s?|que)\s/u' => 'parece ter o nome de uma pessoa',
        // Words that accuse or insult people instead of describing the place.
        '/\b(?i:vagabund[oa]s?|mendig[oa]s?|n[oó]ias?|maconheir[oa]s?|traficantes?|bandid[oa]s?|marginal|marginais|viciad[oa]s?|vende\s+drogas?|vendem\s+drogas?)\b/u' => 'acusa ou ofende pessoas',
        // "o vigia Fulano", "porteiro Zé", "a moça chamada Ana": a role word followed by a name.
        '/\b(?i:vigia|porteir[oa]|s[íi]ndic[oa]|morador[a]?|moradora|dono|moç[oa]|rapaz|flanelinha|motorista|gerente|caseir[oa]|zelador[a]?|chamad[oa]|apelidad[oa]|conhecid[oa]\s+como)\s+\p{Lu}\p{Ll}+/u' => 'parece ter o nome de uma pessoa',
    ];

    /**
     * "voltando da faculdade 22h40", "às 21:30": a time shows when someone passes by.
     * A shop's hours ("a padaria fecha às 20h") are about the place, so they pass.
     */
    private const TIME = '/\b(?!24\s?(?:h|horas))\d{1,2}\s?(?:h|hs|horas?)(?:\s?\d{2})?\b|\b\d{1,2}:\d{2}\b/iu';

    private const SHOP_HOURS = '/(?:fecha|fecham|abre|abrem|abert[oa]s?|fechad[oa]s?|funciona|funcionam)\s+(?:\S+\s+){0,2}$/iu';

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

    /**
     * Why the text was rejected (shown to the user, in Portuguese), or null.
     * Times are only refused where $times is on (the free description of a mark);
     * elsewhere they are left out before the other rules run, so "5h20" is never read as a car plate.
     */
    public static function check(?string $text, bool $times = false): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }
        if ($times) {
            preg_match_all(self::TIME, $text, $found, PREG_OFFSET_CAPTURE);
            foreach ($found[0] as [, $offset]) {
                if (preg_match(self::SHOP_HOURS, substr($text, 0, $offset)) !== 1) {
                    return 'tem um horário, e horários mostram a rotina de quem passa ali';
                }
            }
        }
        $text = preg_replace(self::TIME, ' ', $text);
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
