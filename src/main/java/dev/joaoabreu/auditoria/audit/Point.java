package dev.joaoabreu.auditoria.audit;

import java.time.LocalDateTime;
import java.util.UUID;

import jakarta.persistence.Entity;
import jakarta.persistence.FetchType;
import jakarta.persistence.Id;
import jakarta.persistence.JoinColumn;
import jakarta.persistence.ManyToOne;

/**
 * A problem the group marked during the walk: where, which checklist
 * category, how serious (1 to 3) and a short note.
 */
@Entity
public class Point {

    @Id
    private UUID id;

    @ManyToOne(fetch = FetchType.LAZY, optional = false)
    @JoinColumn(name = "audit_id")
    private Audit audit;

    private String category;

    private int severity;

    private Double latitude;

    private Double longitude;

    private String reference;

    private String note;

    private LocalDateTime createdAt;

    protected Point() {
    }

    Point(Audit audit, String category, int severity, Double latitude, Double longitude,
          String reference, String note, LocalDateTime now) {
        if (severity < 1 || severity > 3) {
            throw new IllegalArgumentException("Severity must be between 1 and 3");
        }
        boolean hasCoordinates = latitude != null && longitude != null;
        if (!hasCoordinates && (reference == null || reference.isBlank())) {
            throw new IllegalArgumentException("A point needs a location or a reference");
        }
        this.id = UUID.randomUUID();
        this.audit = audit;
        this.category = category;
        this.severity = severity;
        this.latitude = hasCoordinates ? latitude : null;
        this.longitude = hasCoordinates ? longitude : null;
        this.reference = blankToNull(reference);
        this.note = blankToNull(note);
        this.createdAt = now;
    }

    private static String blankToNull(String value) {
        return value == null || value.isBlank() ? null : value.strip();
    }

    public boolean hasCoordinates() {
        return latitude != null && longitude != null;
    }

    public UUID getId() {
        return id;
    }

    public Audit getAudit() {
        return audit;
    }

    public String getCategory() {
        return category;
    }

    public int getSeverity() {
        return severity;
    }

    public Double getLatitude() {
        return latitude;
    }

    public Double getLongitude() {
        return longitude;
    }

    public String getReference() {
        return reference;
    }

    public String getNote() {
        return note;
    }

    public LocalDateTime getCreatedAt() {
        return createdAt;
    }
}
