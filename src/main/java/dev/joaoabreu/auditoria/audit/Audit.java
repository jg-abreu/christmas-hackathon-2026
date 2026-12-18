package dev.joaoabreu.auditoria.audit;

import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.List;
import java.util.UUID;

import jakarta.persistence.CascadeType;
import jakarta.persistence.Entity;
import jakarta.persistence.EnumType;
import jakarta.persistence.Enumerated;
import jakarta.persistence.FetchType;
import jakarta.persistence.Id;
import jakarta.persistence.JoinColumn;
import jakarta.persistence.ManyToOne;
import jakarta.persistence.OneToMany;
import jakarta.persistence.OrderBy;

/**
 * One walk of a group through an area at night. It holds no personal data:
 * only the area, when it was walked and how many people took part.
 */
@Entity
public class Audit {

    @Id
    private UUID id;

    private String areaName;

    private LocalDateTime walkedAt;

    private int participants;

    @Enumerated(EnumType.STRING)
    private WalkType walkType = WalkType.GROUP;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "previous_id")
    private Audit previous;

    private LocalDateTime createdAt;

    private LocalDateTime finishedAt;

    private String editKeyHash;

    private LocalDateTime publishedAt;

    @OneToMany(mappedBy = "audit", cascade = CascadeType.ALL, orphanRemoval = true)
    @OrderBy("createdAt")
    private List<Point> points = new ArrayList<>();

    protected Audit() {
    }

    public Audit(String areaName, LocalDateTime walkedAt, int participants, Audit previous, LocalDateTime now) {
        this(areaName, walkedAt, participants, previous, null, now);
    }

    public Audit(String areaName, LocalDateTime walkedAt, int participants, Audit previous, String editKeyHash,
                 LocalDateTime now) {
        this(areaName, walkedAt, WalkType.GROUP, participants, previous, editKeyHash, now);
    }

    public Audit(String areaName, LocalDateTime walkedAt, WalkType walkType, int participants, Audit previous,
                 String editKeyHash, LocalDateTime now) {
        this.id = UUID.randomUUID();
        this.walkType = walkType;
        this.editKeyHash = editKeyHash;
        this.areaName = areaName;
        this.walkedAt = walkedAt;
        this.participants = walkType == WalkType.ROUTE ? 1 : participants;
        this.previous = previous;
        this.createdAt = now;
    }

    public Point addPoint(String category, int severity, Double latitude, Double longitude,
                          String reference, String note, LocalDateTime now) {
        if (isFinished()) {
            throw new IllegalStateException("Audit is finished; no more points can be added");
        }
        Point point = new Point(this, category, severity, latitude, longitude, reference, note, now);
        points.add(point);
        return point;
    }

    public void removePoint(UUID pointId) {
        if (isFinished()) {
            throw new IllegalStateException("Audit is finished; points can no longer be removed");
        }
        points.removeIf(p -> p.getId().equals(pointId));
    }

    public void finish(LocalDateTime now) {
        if (!isFinished()) {
            finishedAt = now;
        }
    }

    /** Only a finished audit can be published; points are never shown while the walk is going on. */
    public void publish(LocalDateTime now) {
        if (!isFinished()) {
            throw new IllegalStateException("Only a finished audit can be published");
        }
        if (publishedAt == null) {
            publishedAt = now;
        }
    }

    public boolean acceptsKey(String key) {
        return EditKey.matches(key, editKeyHash);
    }

    public boolean isPublished() {
        return publishedAt != null;
    }

    public LocalDateTime getPublishedAt() {
        return publishedAt;
    }

    public boolean isFinished() {
        return finishedAt != null;
    }

    public UUID getId() {
        return id;
    }

    public String getAreaName() {
        return areaName;
    }

    public LocalDateTime getWalkedAt() {
        return walkedAt;
    }

    public WalkType getWalkType() {
        return walkType;
    }

    public boolean isRoute() {
        return walkType == WalkType.ROUTE;
    }

    public int getParticipants() {
        return participants;
    }

    public Audit getPrevious() {
        return previous;
    }

    public LocalDateTime getCreatedAt() {
        return createdAt;
    }

    public LocalDateTime getFinishedAt() {
        return finishedAt;
    }

    public List<Point> getPoints() {
        return List.copyOf(points);
    }
}
