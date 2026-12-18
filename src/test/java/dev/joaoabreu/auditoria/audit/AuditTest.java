package dev.joaoabreu.auditoria.audit;

import static org.assertj.core.api.Assertions.assertThat;
import static org.assertj.core.api.Assertions.assertThatThrownBy;

import java.time.LocalDateTime;

import org.junit.jupiter.api.Test;

class AuditTest {

    private final LocalDateTime now = LocalDateTime.of(2026, 12, 17, 21, 0);

    @Test
    void pointNeedsCoordinatesOrReference() {
        Audit audit = new Audit("Rua Bela", now, 4, null, now);

        assertThatThrownBy(() -> audit.addPoint("lighting", 2, null, null, " ", null, now))
                .isInstanceOf(IllegalArgumentException.class);

        Point byGps = audit.addPoint("lighting", 2, -22.9, -43.2, null, null, now);
        Point byReference = audit.addPoint("lighting", 2, -22.9, null, "nº 120", null, now);

        assertThat(byGps.hasCoordinates()).isTrue();
        assertThat(byReference.hasCoordinates()).isFalse();
        assertThat(byReference.getLatitude()).isNull();
    }

    @Test
    void severityMustBeOneToThree() {
        Audit audit = new Audit("Rua Bela", now, 4, null, now);

        assertThatThrownBy(() -> audit.addPoint("lighting", 4, null, null, "nº 120", null, now))
                .isInstanceOf(IllegalArgumentException.class);
    }

    @Test
    void finishedAuditIsClosedForChanges() {
        Audit audit = new Audit("Rua Bela", now, 4, null, now);
        Point point = audit.addPoint("lighting", 3, null, null, "nº 120", null, now);
        audit.finish(now.plusHours(1));

        assertThat(audit.isFinished()).isTrue();
        assertThatThrownBy(() -> audit.addPoint("lighting", 1, null, null, "nº 10", null, now))
                .isInstanceOf(IllegalStateException.class);
        assertThatThrownBy(() -> audit.removePoint(point.getId()))
                .isInstanceOf(IllegalStateException.class);
    }

    @Test
    void onlyFinishedAuditsCanBePublished() {
        Audit audit = new Audit("Rua Bela", now, 4, null, now);

        assertThatThrownBy(() -> audit.publish(now)).isInstanceOf(IllegalStateException.class);
        audit.finish(now);
        audit.publish(now);
        assertThat(audit.isPublished()).isTrue();
    }
}
