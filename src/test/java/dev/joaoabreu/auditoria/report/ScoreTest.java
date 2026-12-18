package dev.joaoabreu.auditoria.report;

import static org.assertj.core.api.Assertions.assertThat;

import java.time.LocalDateTime;
import java.util.List;

import org.junit.jupiter.api.Test;

import dev.joaoabreu.auditoria.audit.Audit;
import dev.joaoabreu.auditoria.checklist.Checklist;

class ScoreTest {

    private final LocalDateTime now = LocalDateTime.of(2026, 12, 18, 20, 0);

    private final Checklist checklist = new Checklist(
            List.of(new Checklist.Body("lighting", "Iluminação pública", "1746"),
                    new Checklist.Body("works", "Conservação", "1746")),
            List.of(new Checklist.Category("lighting", "Iluminação", "?", "lighting", List.of()),
                    new Checklist.Category("maintenance", "Conservação", "?", "works", List.of())));

    @Test
    void nothingMarkedScores100() {
        Score score = Score.of(new Audit("Rua", now, 3, null, now), checklist);

        assertThat(score.overall()).isEqualTo(100);
        assertThat(score.criteria()).allSatisfy(c -> assertThat(c.score()).isEqualTo(100));
    }

    @Test
    void eachProblemCostsPointsBySeverity() {
        Audit audit = new Audit("Rua", now, 3, null, now);
        audit.addPoint("lighting", 3, null, null, "nº 1", null, now);
        audit.addPoint("lighting", 1, null, null, "nº 2", null, now);
        audit.addPoint("maintenance", 2, null, null, "nº 3", null, now);

        Score score = Score.of(audit, checklist);

        assertThat(score.criteria().get(0).score()).isEqualTo(55);
        assertThat(score.criteria().get(0).problems()).isEqualTo(2);
        assertThat(score.criteria().get(1).score()).isEqualTo(80);
        assertThat(score.overall()).isEqualTo(68);
    }

    @Test
    void criterionNeverGoesBelowZero() {
        Audit audit = new Audit("Rua", now, 3, null, now);
        for (int i = 0; i < 4; i++) {
            audit.addPoint("lighting", 3, null, null, "nº " + i, null, now);
        }

        Score score = Score.of(audit, checklist);

        assertThat(score.criteria().get(0).score()).isZero();
        assertThat(score.overall()).isEqualTo(50);
    }
}
