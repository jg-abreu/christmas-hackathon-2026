package dev.joaoabreu.auditoria.report;

import java.util.List;
import java.util.Map;
import java.util.stream.Collectors;

import dev.joaoabreu.auditoria.audit.Audit;
import dev.joaoabreu.auditoria.audit.Point;
import dev.joaoabreu.auditoria.checklist.Checklist;

/**
 * Score of an audit, from 0 (many serious problems) to 100 (nothing found).
 *
 * <p>Each criterion starts at 100 and loses points per problem marked in it:
 * 10 for severity 1, 20 for severity 2, 35 for severity 3, never going below 0.
 * The overall score is the average of all criteria in the checklist, so a
 * criterion with nothing marked counts as 100.
 */
public record Score(int overall, List<CriterionScore> criteria) {

    public record CriterionScore(Checklist.Category category, int problems, int score) {
    }

    static final int MAX = 100;

    public static int penalty(int severity) {
        return switch (severity) {
            case 1 -> 10;
            case 2 -> 20;
            case 3 -> 35;
            default -> throw new IllegalArgumentException("Severity must be between 1 and 3");
        };
    }

    public static Score of(Audit audit, Checklist checklist) {
        Map<String, List<Point>> byCategory = audit.getPoints().stream()
                .collect(Collectors.groupingBy(Point::getCategory));
        List<CriterionScore> criteria = checklist.categories().stream()
                .map(category -> {
                    List<Point> points = byCategory.getOrDefault(category.id(), List.of());
                    int lost = points.stream().mapToInt(p -> penalty(p.getSeverity())).sum();
                    return new CriterionScore(category, points.size(), Math.max(0, MAX - lost));
                })
                .toList();
        int overall = (int) Math.round(criteria.stream().mapToInt(CriterionScore::score).average().orElse(MAX));
        return new Score(overall, criteria);
    }
}
