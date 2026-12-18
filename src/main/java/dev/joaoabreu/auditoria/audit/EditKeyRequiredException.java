package dev.joaoabreu.auditoria.audit;

import org.springframework.http.HttpStatus;
import org.springframework.web.bind.annotation.ResponseStatus;

@ResponseStatus(HttpStatus.FORBIDDEN)
public class EditKeyRequiredException extends RuntimeException {

    public EditKeyRequiredException() {
        super("This action needs the audit's edit link");
    }
}
