package dev.joaoabreu.auditoria.audit;

import java.time.Clock;
import java.time.LocalDateTime;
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

    /** A new audit and the edit key, which is shown once and never stored in clear. */
    public record Created(Audit audit, String editKey) {
    }

    public Created create(NewAuditForm form) {
        Audit previous = form.getPreviousId() == null ? null : get(form.getPreviousId());
        String key = EditKey.generate();
        Audit audit = new Audit(form.getAreaName().strip(), form.getWalkedAt(), form.getWalkType(),
                form.getParticipants(), previous, EditKey.hash(key), now());
        return new Created(audits.save(audit), key);
    }

    @Transactional(readOnly = true)
    public Audit get(UUID id) {
        return audits.findById(id).orElseThrow(() -> new AuditNotFoundException(id));
    }

    public Point addPoint(UUID auditId, String key, PointForm form) {
        checklist.category(form.getCategory());
        Audit audit = editable(auditId, key);
        return audit.addPoint(form.getCategory(), form.getSeverity(), form.getLatitude(), form.getLongitude(),
                form.getReference(), form.getNote(), now());
    }

    public void removePoint(UUID auditId, String key, UUID pointId) {
        editable(auditId, key).removePoint(pointId);
    }

    public void finish(UUID auditId, String key) {
        editable(auditId, key).finish(now());
    }

    public void publish(UUID auditId, String key) {
        editable(auditId, key).publish(now());
    }

    private Audit editable(UUID auditId, String key) {
        Audit audit = get(auditId);
        if (!audit.acceptsKey(key)) {
            throw new EditKeyRequiredException();
        }
        return audit;
    }

    private LocalDateTime now() {
        return LocalDateTime.now(clock);
    }
}
