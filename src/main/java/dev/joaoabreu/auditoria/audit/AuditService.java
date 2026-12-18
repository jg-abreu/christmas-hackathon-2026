package dev.joaoabreu.auditoria.audit;

import java.time.Clock;
import java.time.LocalDateTime;
import java.util.List;
import java.util.UUID;

import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import dev.joaoabreu.auditoria.checklist.Checklist;

@Service
@Transactional
public class AuditService {

    private final AuditRepository audits;
    private final Checklist checklist;
    private final Clock clock;

    public AuditService(AuditRepository audits, Checklist checklist, Clock clock) {
        this.audits = audits;
        this.checklist = checklist;
        this.clock = clock;
    }

    public Audit create(NewAuditForm form) {
        Audit previous = form.getPreviousId() == null ? null : get(form.getPreviousId());
        Audit audit = new Audit(form.getAreaName().strip(), form.getWalkedAt(), form.getParticipants(),
                previous, now());
        return audits.save(audit);
    }

    @Transactional(readOnly = true)
    public Audit get(UUID id) {
        return audits.findById(id).orElseThrow(() -> new AuditNotFoundException(id));
    }

    @Transactional(readOnly = true)
    public List<Audit> recent() {
        return audits.findTop20ByOrderByCreatedAtDesc();
    }

    public Point addPoint(UUID auditId, PointForm form) {
        checklist.category(form.getCategory());
        Audit audit = get(auditId);
        return audit.addPoint(form.getCategory(), form.getSeverity(), form.getLatitude(), form.getLongitude(),
                form.getReference(), form.getNote(), now());
    }

    public void removePoint(UUID auditId, UUID pointId) {
        get(auditId).removePoint(pointId);
    }

    public void finish(UUID auditId) {
        get(auditId).finish(now());
    }

    private LocalDateTime now() {
        return LocalDateTime.now(clock);
    }
}
