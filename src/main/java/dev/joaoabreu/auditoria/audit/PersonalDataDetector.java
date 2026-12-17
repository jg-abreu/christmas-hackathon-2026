package dev.joaoabreu.auditoria.audit;

import java.util.List;
import java.util.Optional;
import java.util.regex.Pattern;

/**
 * Finds text that looks like personal data, so it never gets stored.
 * The patterns are deliberately broad: a false alarm costs the group a
 * rewrite, a miss would put someone's data on a public request.
 */
public final class PersonalDataDetector {

    private record Rule(Pattern pattern, String message) {
    }

    private static final List<Rule> RULES = List.of(
            new Rule(Pattern.compile("\\b\\d{3}\\.?\\d{3}\\.?\\d{3}[-.\\s]?\\d{2}\\b"),
                    "parece ter um CPF"),
            new Rule(Pattern.compile("[\\w.+-]+@[\\w-]+\\.[\\w.]+"),
                    "parece ter um e-mail"),
            new Rule(Pattern.compile("(?:\\(?\\d{2}\\)?[\\s-]?)?9?\\d{4}[\\s-]?\\d{4}\\b"),
                    "parece ter um telefone"),
            new Rule(Pattern.compile("\\b[A-Za-z]{3}[-\\s]?\\d[A-Za-z0-9]\\d{2}\\b"),
                    "parece ter uma placa de carro"));

    private PersonalDataDetector() {
    }

    /** Returns why the text was rejected (shown to the user, in Portuguese), or empty. */
    public static Optional<String> check(String text) {
        if (text == null || text.isBlank()) {
            return Optional.empty();
        }
        return RULES.stream()
                .filter(rule -> rule.pattern().matcher(text).find())
                .map(Rule::message)
                .findFirst();
    }
}
