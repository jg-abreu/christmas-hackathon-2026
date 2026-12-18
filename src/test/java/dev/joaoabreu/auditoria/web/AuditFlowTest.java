package dev.joaoabreu.auditoria.web;

import static org.assertj.core.api.Assertions.assertThat;
import static org.hamcrest.Matchers.containsString;
import static org.hamcrest.Matchers.not;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.get;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.post;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.content;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.model;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.status;

import java.time.LocalDateTime;
import java.util.UUID;

import jakarta.servlet.http.Cookie;

import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.autoconfigure.web.servlet.AutoConfigureMockMvc;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.test.web.servlet.MockMvc;
import org.springframework.test.web.servlet.MvcResult;

import dev.joaoabreu.auditoria.audit.AuditService;
import dev.joaoabreu.auditoria.audit.NewAuditForm;

/**
 * Runs against a real PostgreSQL (see DATABASE_URL in application.yml),
 * so the Flyway migrations are exercised too.
 */
@SpringBootTest
@AutoConfigureMockMvc
class AuditFlowTest {

    @Autowired
    MockMvc mvc;

    @Autowired
    AuditService audits;

    @Test
    void createAuditMarkPointsFinishAndPublish() throws Exception {
        MvcResult created = mvc.perform(post("/audits")
                        .param("areaName", "Rua de Teste (dados fictícios)")
                        .param("walkedAt", "2026-12-17T20:00")
                        .param("participants", "4"))
                .andExpect(status().is3xxRedirection())
                .andReturn();
        String location = created.getResponse().getRedirectedUrl();
        UUID id = UUID.fromString(location.substring("/audits/".length()));
        Cookie key = created.getResponse().getCookie("edit-" + id);
        assertThat(key).isNotNull();
        assertThat(key.isHttpOnly()).isTrue();
        assertThat(key.getPath()).isEqualTo("/audits/" + id);

        mvc.perform(post("/audits/{id}/points", id).cookie(key)
                        .param("category", "lighting")
                        .param("severity", "3")
                        .param("latitude", "-22.9035")
                        .param("longitude", "-43.2096"))
                .andExpect(status().is3xxRedirection());

        mvc.perform(post("/audits/{id}/points", id).cookie(key)
                        .param("category", "transport")
                        .param("severity", "2")
                        .param("reference", "Ponto em frente ao nº 300"))
                .andExpect(status().is3xxRedirection());

        mvc.perform(get("/audits/{id}", id).cookie(key))
                .andExpect(status().isOk())
                .andExpect(content().string(containsString("2 pontos marcados")))
                .andExpect(content().string(containsString("Link de edição")));

        mvc.perform(get("/audits/{id}/finish", id).cookie(key))
                .andExpect(status().isOk())
                .andExpect(content().string(containsString("2 pontos marcados")));
        assertThat(audits.get(id).isFinished()).isFalse();
        mvc.perform(post("/audits/{id}/finish", id).cookie(key)).andExpect(status().is3xxRedirection());
        mvc.perform(post("/audits/{id}/publish", id).cookie(key)).andExpect(status().is3xxRedirection());

        assertThat(audits.get(id).isFinished()).isTrue();
        assertThat(audits.get(id).isPublished()).isTrue();
        assertThat(audits.get(id).getPoints()).hasSize(2);
    }

    @Test
    void withoutTheEditKeyNothingChanges() throws Exception {
        AuditService.Created created = audits.create(form());
        UUID id = created.audit().getId();
        Cookie wrong = new Cookie("edit-" + id, "not-the-key");

        mvc.perform(post("/audits/{id}/points", id)
                        .param("category", "lighting").param("severity", "2").param("reference", "nº 120"))
                .andExpect(status().isForbidden());
        mvc.perform(post("/audits/{id}/points", id).cookie(wrong)
                        .param("category", "lighting").param("severity", "2").param("reference", "nº 120"))
                .andExpect(status().isForbidden());
        mvc.perform(get("/audits/{id}/finish", id)).andExpect(status().isForbidden());
        mvc.perform(post("/audits/{id}/finish", id)).andExpect(status().isForbidden());
        mvc.perform(post("/audits/{id}/publish", id)).andExpect(status().isForbidden());
        mvc.perform(get("/audits/{id}/edit/{key}", id, "not-the-key")).andExpect(status().isForbidden());

        assertThat(audits.get(id).getPoints()).isEmpty();
        assertThat(audits.get(id).isFinished()).isFalse();
    }

    @Test
    void editLinkGrantsAccessOnAnotherPhone() throws Exception {
        AuditService.Created created = audits.create(form());
        UUID id = created.audit().getId();

        Cookie key = mvc.perform(get("/audits/{id}/edit/{key}", id, created.editKey()))
                .andExpect(status().is3xxRedirection())
                .andReturn().getResponse().getCookie("edit-" + id);

        assertThat(key).isNotNull();
        mvc.perform(post("/audits/{id}/points", id).cookie(key)
                        .param("category", "lighting").param("severity", "2").param("reference", "nº 120"))
                .andExpect(status().is3xxRedirection());
        assertThat(audits.get(id).getPoints()).hasSize(1);
    }

    @Test
    void pointsStayHiddenFromViewersUntilTheAuditIsFinished() throws Exception {
        AuditService.Created created = audits.create(form());
        UUID id = created.audit().getId();
        var point = new dev.joaoabreu.auditoria.audit.PointForm();
        point.setCategory("lighting");
        point.setSeverity(3);
        point.setReference("Trecho escuro perto do nº 999");
        audits.addPoint(id, created.editKey(), point);

        mvc.perform(get("/audits/{id}", id))
                .andExpect(status().isOk())
                .andExpect(content().string(containsString("em andamento")))
                .andExpect(content().string(not(containsString("nº 999"))));

        audits.finish(id, created.editKey());

        mvc.perform(get("/audits/{id}", id))
                .andExpect(content().string(containsString("nº 999")))
                .andExpect(content().string(not(containsString("Link de edição"))));
    }

    @Test
    void homePageListsNoAudits() throws Exception {
        audits.create(form());
        mvc.perform(get("/"))
                .andExpect(status().isOk())
                .andExpect(content().string(not(containsString("Rua de Teste"))));
    }

    @Test
    void rejectsPersonalDataInNotes() throws Exception {
        AuditService.Created created = audits.create(form());
        UUID id = created.audit().getId();

        mvc.perform(post("/audits/{id}/points", id).cookie(new Cookie("edit-" + id, created.editKey()))
                        .param("category", "people")
                        .param("severity", "2")
                        .param("reference", "nº 120")
                        .param("note", "o carro ABC-1234 fica parado aqui"))
                .andExpect(status().isOk())
                .andExpect(model().attributeHasFieldErrors("point", "note"));

        assertThat(audits.get(id).getPoints()).isEmpty();
    }

    @Test
    void pointNeedsAPlace() throws Exception {
        AuditService.Created created = audits.create(form());
        UUID id = created.audit().getId();

        mvc.perform(post("/audits/{id}/points", id).cookie(new Cookie("edit-" + id, created.editKey()))
                        .param("category", "lighting")
                        .param("severity", "1"))
                .andExpect(status().isOk())
                .andExpect(model().attributeHasFieldErrors("point", "reference"));
    }

    @Test
    void unknownAuditIs404() throws Exception {
        mvc.perform(get("/audits/{id}", UUID.randomUUID())).andExpect(status().isNotFound());
    }

    @Test
    void newAuditPageRenders() throws Exception {
        mvc.perform(get("/audits/new")).andExpect(status().isOk());
    }

    @Test
    void reportShowsScoresAndRequestsOnlyOnceFinished() throws Exception {
        AuditService.Created created = audits.create(form());
        UUID id = created.audit().getId();
        var point = new dev.joaoabreu.auditoria.audit.PointForm();
        point.setCategory("lighting");
        point.setSeverity(3);
        point.setReference("Em frente ao nº 120");
        audits.addPoint(id, created.editKey(), point);

        mvc.perform(get("/audits/{id}/report", id)).andExpect(status().is3xxRedirection());

        audits.finish(id, created.editKey());

        mvc.perform(get("/audits/{id}/report", id))
                .andExpect(status().isOk())
                .andExpect(content().string(containsString("Nota por critério")))
                .andExpect(content().string(containsString("Iluminação pública")))
                .andExpect(content().string(containsString("Em frente ao nº 120")));
    }

    @Test
    void routeWalkCountsOnePersonAndShowsTheWarning() throws Exception {
        MvcResult created = mvc.perform(post("/audits")
                        .param("areaName", "Volta da faculdade (dados fictícios)")
                        .param("walkedAt", "2026-12-18T22:00")
                        .param("walkType", "ROUTE")
                        .param("participants", "3"))
                .andExpect(status().is3xxRedirection())
                .andReturn();
        UUID id = UUID.fromString(created.getResponse().getRedirectedUrl().substring("/audits/".length()));

        assertThat(audits.get(id).isRoute()).isTrue();
        assertThat(audits.get(id).getParticipants()).isEqualTo(1);
        mvc.perform(get("/audits/{id}", id).cookie(created.getResponse().getCookie("edit-" + id)))
                .andExpect(content().string(containsString("Não pare nem desvie")));
    }

    private static NewAuditForm form() {
        var form = new NewAuditForm();
        form.setAreaName("Rua de Teste (dados fictícios)");
        form.setWalkedAt(LocalDateTime.of(2026, 12, 17, 20, 0));
        form.setParticipants(3);
        return form;
    }
}
