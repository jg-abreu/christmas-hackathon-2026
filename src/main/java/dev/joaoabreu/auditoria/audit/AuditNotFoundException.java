package dev.joaoabreu.auditoria.audit;

import java.util.UUID;

import org.springframework.http.HttpStatus;
import org.springframework.web.bind.annotation.ResponseStatus;

@ResponseStatus(HttpStatus.NOT_FOUND)
public class AuditNotFoundException extends RuntimeException {

    public AuditNotFoundException(UUID id) {
        super("Audit not found: " + id);
    }
}
