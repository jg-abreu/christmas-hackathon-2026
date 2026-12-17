package dev.joaoabreu.auditoria.web;

import java.util.Map;
import java.util.UUID;
import java.util.function.Function;
import java.util.stream.Collectors;

import jakarta.validation.Valid;

import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.validation.BindingResult;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.ModelAttribute;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

import dev.joaoabreu.auditoria.audit.Audit;
import dev.joaoabreu.auditoria.audit.AuditService;
import dev.joaoabreu.auditoria.audit.NewAuditForm;
import dev.joaoabreu.auditoria.audit.PointForm;
import dev.joaoabreu.auditoria.checklist.Checklist;

@Controller
class AuditController {

    private final AuditService audits;
    private final Checklist checklist;

    AuditController(AuditService audits, Checklist checklist) {
        this.audits = audits;
        this.checklist = checklist;
    }

    @ModelAttribute("checklist")
    Checklist checklist() {
        return checklist;
    }

    @ModelAttribute("categories")
    Map<String, Checklist.Category> categories() {
        return checklist.categories().stream()
                .collect(Collectors.toMap(Checklist.Category::id, Function.identity()));
    }

    @GetMapping("/")
    String home(Model model) {
        model.addAttribute("audits", audits.recent());
        return "index";
    }

    @GetMapping("/audits/new")
    String newAudit(@RequestParam(required = false) UUID previous, Model model) {
        NewAuditForm form = new NewAuditForm();
        if (previous != null) {
            Audit before = audits.get(previous);
            form.setPreviousId(before.getId());
            form.setAreaName(before.getAreaName());
            model.addAttribute("previous", before);
        }
        model.addAttribute("form", form);
        return "audits/new";
    }

    @PostMapping("/audits")
    String create(@Valid @ModelAttribute("form") NewAuditForm form, BindingResult errors, Model model) {
        if (errors.hasErrors()) {
            if (form.getPreviousId() != null) {
                model.addAttribute("previous", audits.get(form.getPreviousId()));
            }
            return "audits/new";
        }
        Audit audit = audits.create(form);
        return "redirect:/audits/" + audit.getId();
    }

    @GetMapping("/audits/{id}")
    String show(@PathVariable UUID id, Model model) {
        model.addAttribute("audit", audits.get(id));
        if (!model.containsAttribute("point")) {
            model.addAttribute("point", new PointForm());
        }
        return "audits/show";
    }

    @PostMapping("/audits/{id}/points")
    String addPoint(@PathVariable UUID id, @Valid @ModelAttribute("point") PointForm form, BindingResult errors,
                    Model model, RedirectAttributes redirect) {
        if (form.getCategory() != null && checklist.findCategory(form.getCategory()).isEmpty()) {
            errors.rejectValue("category", "unknown", "Categoria desconhecida");
        }
        if (!form.hasPlace()) {
            errors.rejectValue("reference", "missing",
                    "Use a localização do celular ou escreva uma referência (ex.: em frente ao nº 120)");
        }
        if (errors.hasErrors()) {
            model.addAttribute("audit", audits.get(id));
            return "audits/show";
        }
        audits.addPoint(id, form);
        redirect.addFlashAttribute("saved", true);
        return "redirect:/audits/" + id + "#points";
    }

    @PostMapping("/audits/{id}/points/{pointId}/delete")
    String removePoint(@PathVariable UUID id, @PathVariable UUID pointId) {
        audits.removePoint(id, pointId);
        return "redirect:/audits/" + id + "#points";
    }

    @PostMapping("/audits/{id}/finish")
    String finish(@PathVariable UUID id) {
        audits.finish(id);
        return "redirect:/audits/" + id;
    }
}
