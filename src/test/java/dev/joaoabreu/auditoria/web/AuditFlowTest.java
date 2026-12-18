package dev.joaoabreu.auditoria.web;

import static org.assertj.core.api.Assertions.assertThat;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.get;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.post;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.content;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.model;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.status;

import java.util.UUID;

import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.autoconfigure.web.servlet.AutoConfigureMockMvc;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.test.web.servlet.MockMvc;

import dev.joaoabreu.auditoria.audit.AuditService;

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
    void createAuditMarkPointsAndFinish() throws Exception {
        String location = mvc.perform(post("/audits")
                        .param("areaName", "Rua de Teste (dados fictícios)")
                        .param("walkedAt", "2026-12-17T20:00")
                        .param("participants", "4"))
                .andExpect(status().is3xxRedirection())
                .andReturn().getResponse().getRedirectedUrl();
        UUID id = UUID.fromString(location.substring("/audits/".length()));

        mvc.perform(post("/audits/{id}/points", id)
                        .param("category", "lighting")
                        .param("severity", "3")
                        .param("latitude", "-22.9035")
                        .param("longitude", "-43.2096"))
                .andExpect(status().is3xxRedirection());

        mvc.perform(post("/audits/{id}/points", id)
                        .param("category", "transport")
                        .param("severity", "2")
                        .param("reference", "Ponto em frente ao nº 300"))
                .andExpect(status().is3xxRedirection());

        mvc.perform(get("/audits/{id}", id))
                .andExpect(status().isOk())
                .andExpect(content().string(org.hamcrest.Matchers.containsString("2 pontos marcados")));

        mvc.perform(post("/audits/{id}/finish", id)).andExpect(status().is3xxRedirection());

        assertThat(audits.get(id).isFinished()).isTrue();
        assertThat(audits.get(id).getPoints()).hasSize(2);
    }

    @Test
    void rejectsPersonalDataInNotes() throws Exception {
        UUID id = audits.create(form()).getId();

        mvc.perform(post("/audits/{id}/points", id)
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
        UUID id = audits.create(form()).getId();

        mvc.perform(post("/audits/{id}/points", id)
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
    void homeAndNewAuditPagesRender() throws Exception {
        mvc.perform(get("/")).andExpect(status().isOk());
        mvc.perform(get("/audits/new")).andExpect(status().isOk());
    }

    private static dev.joaoabreu.auditoria.audit.NewAuditForm form() {
        var form = new dev.joaoabreu.auditoria.audit.NewAuditForm();
        form.setAreaName("Rua de Teste (dados fictícios)");
        form.setWalkedAt(java.time.LocalDateTime.of(2026, 12, 17, 20, 0));
        form.setParticipants(3);
        return form;
    }
}
