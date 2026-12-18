package dev.joaoabreu.auditoria.web;

import java.util.UUID;

import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;

import dev.joaoabreu.auditoria.audit.Audit;
import dev.joaoabreu.auditoria.audit.AuditService;
import dev.joaoabreu.auditoria.checklist.Checklist;
import dev.joaoabreu.auditoria.report.CityRequest;
import dev.joaoabreu.auditoria.report.Score;

@Controller
class ReportController {

    private final AuditService audits;
    private final Checklist checklist;

    ReportController(AuditService audits, Checklist checklist) {
        this.audits = audits;
        this.checklist = checklist;
    }

    /** Only finished audits have a report: points are never shown while the walk is going on. */
    @GetMapping("/audits/{id}/report")
    String report(@PathVariable UUID id, Model model) {
        Audit audit = audits.get(id);
        if (!audit.isFinished()) {
            return "redirect:/audits/" + id;
        }
        model.addAttribute("audit", audit);
        model.addAttribute("score", Score.of(audit, checklist));
        model.addAttribute("requests", CityRequest.of(audit, checklist));
        model.addAttribute("checklist", checklist);
        return "audits/report";
    }
}
