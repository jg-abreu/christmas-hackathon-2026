package dev.joaoabreu.auditoria.web;

import java.util.Map;
import java.util.UUID;
import java.util.function.Function;
import java.util.stream.Collectors;

import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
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
import org.springframework.web.servlet.support.ServletUriComponentsBuilder;

import dev.joaoabreu.auditoria.audit.Audit;
import dev.joaoabreu.auditoria.audit.AuditService;
import dev.joaoabreu.auditoria.audit.EditKeyRequiredException;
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

    // Audits are private: the home page lists none of them, so it can't
    // become a map of dark, empty streets.
    @GetMapping("/")
    String home() {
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
    String create(@Valid @ModelAttribute("form") NewAuditForm form, BindingResult errors, Model model,
                  HttpServletRequest request, HttpServletResponse response, RedirectAttributes redirect) {
        if (errors.hasErrors()) {
            if (form.getPreviousId() != null) {
                model.addAttribute("previous", audits.get(form.getPreviousId()));
            }
            return "audits/new";
        }
        AuditService.Created created = audits.create(form);
        UUID id = created.audit().getId();
        EditKeyCookie.write(request, response, id, created.editKey());
        redirect.addFlashAttribute("editLink", editLink(id, created.editKey()));
        return "redirect:/audits/" + id;
    }

    /** The link the group shares among themselves: opening it on a phone grants edit access there. */
    @GetMapping("/audits/{id}/edit/{key}")
    String openEditLink(@PathVariable UUID id, @PathVariable String key,
                        HttpServletRequest request, HttpServletResponse response) {
        if (!audits.get(id).acceptsKey(key)) {
            throw new EditKeyRequiredException();
        }
        EditKeyCookie.write(request, response, id, key);
        return "redirect:/audits/" + id;
    }

    @GetMapping("/audits/{id}")
    String show(@PathVariable UUID id, Model model, HttpServletRequest request) {
        Audit audit = audits.get(id);
        boolean canEdit = audit.acceptsKey(EditKeyCookie.read(request, id));
        model.addAttribute("audit", audit);
        model.addAttribute("canEdit", canEdit);
        if (canEdit && !model.containsAttribute("editLink")) {
            model.addAttribute("editLink", editLink(id, EditKeyCookie.read(request, id)));
        }
        if (!model.containsAttribute("point")) {
            model.addAttribute("point", new PointForm());
        }
        return "audits/show";
    }

    @PostMapping("/audits/{id}/points")
    String addPoint(@PathVariable UUID id, @Valid @ModelAttribute("point") PointForm form, BindingResult errors,
                    Model model, HttpServletRequest request, RedirectAttributes redirect) {
        String key = EditKeyCookie.read(request, id);
        Audit audit = audits.get(id);
        if (!audit.acceptsKey(key)) {
            throw new EditKeyRequiredException();
        }
        if (form.getCategory() != null && checklist.findCategory(form.getCategory()).isEmpty()) {
            errors.rejectValue("category", "unknown", "Categoria desconhecida");
        }
        if (!form.hasPlace()) {
            errors.rejectValue("reference", "missing",
                    "Use a localização do celular ou escreva uma referência (ex.: em frente ao nº 120)");
        }
        if (errors.hasErrors()) {
            model.addAttribute("audit", audit);
            model.addAttribute("canEdit", true);
            model.addAttribute("editLink", editLink(id, key));
            return "audits/show";
        }
        audits.addPoint(id, key, form);
        redirect.addFlashAttribute("saved", true);
        return "redirect:/audits/" + id + "#points";
    }

    @PostMapping("/audits/{id}/points/{pointId}/delete")
    String removePoint(@PathVariable UUID id, @PathVariable UUID pointId, HttpServletRequest request) {
        audits.removePoint(id, EditKeyCookie.read(request, id), pointId);
        return "redirect:/audits/" + id + "#points";
    }

    /** Finishing locks the audit, so it goes through a confirmation page (works without JS). */
    @GetMapping("/audits/{id}/finish")
    String confirmFinish(@PathVariable UUID id, Model model, HttpServletRequest request) {
        Audit audit = audits.get(id);
        if (!audit.acceptsKey(EditKeyCookie.read(request, id))) {
            throw new EditKeyRequiredException();
        }
        if (audit.isFinished()) {
            return "redirect:/audits/" + id;
        }
        model.addAttribute("audit", audit);
        return "audits/finish";
    }

    @PostMapping("/audits/{id}/finish")
    String finish(@PathVariable UUID id, HttpServletRequest request) {
        audits.finish(id, EditKeyCookie.read(request, id));
        return "redirect:/audits/" + id;
    }

    @PostMapping("/audits/{id}/publish")
    String publish(@PathVariable UUID id, HttpServletRequest request) {
        audits.publish(id, EditKeyCookie.read(request, id));
        return "redirect:/audits/" + id;
    }

    private static String editLink(UUID id, String key) {
        return ServletUriComponentsBuilder.fromCurrentContextPath()
                .path("/audits/{id}/edit/{key}")
                .buildAndExpand(id, key)
                .toUriString();
    }
}
