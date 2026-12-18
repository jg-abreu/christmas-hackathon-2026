package dev.joaoabreu.auditoria.report;

import static org.assertj.core.api.Assertions.assertThat;

import java.time.LocalDateTime;
import java.util.List;

import org.junit.jupiter.api.Test;

import dev.joaoabreu.auditoria.audit.Audit;
import dev.joaoabreu.auditoria.audit.WalkType;
import dev.joaoabreu.auditoria.checklist.Checklist;

class CityRequestTest {

    private final LocalDateTime when = LocalDateTime.of(2026, 12, 18, 20, 0);

    private final Checklist checklist = new Checklist(
            List.of(new Checklist.Body("lighting", "Iluminação pública", "1746"),
                    new Checklist.Body("parks", "Poda de árvores", "1746"),
                    new Checklist.Body("transport", "Transportes", "1746")),
            List.of(new Checklist.Category("lighting", "Iluminação", "?", "lighting", List.of()),
                    new Checklist.Category("visibility", "Visibilidade", "?", "parks", List.of()),
                    new Checklist.Category("transport", "Transporte", "?", "transport", List.of())));

    @Test
    void oneRequestPerBodyWithProblems() {
        Audit audit = new Audit("Rua Exemplo", when, 4, null, when);
        audit.addPoint("lighting", 3, -22.903512, -43.209634, "nº 120", "Dois postes apagados", when);
        audit.addPoint("visibility", 2, null, null, "Esquina com a Rua Flor", null, when);
        audit.addPoint("lighting", 1, null, null, "nº 200", null, when);

        List<CityRequest> requests = CityRequest.of(audit, checklist);

        assertThat(requests).extracting(r -> r.body().id()).containsExactly("lighting", "parks");
        String lighting = requests.get(0).text();
        assertThat(lighting)
                .contains("Para: Iluminação pública")
                .contains("Em 18/12/2026, um grupo de 4 pessoas")
                .contains("Encontramos 2 problemas")
                .contains("1. Iluminação (gravidade 3 de 3, evito passar): nº 120, coordenadas -22.90351, -43.20963. Dois postes apagados.")
                .contains("2. Iluminação (gravidade 1 de 3, incomoda): nº 200.")
                .doesNotContain("Esquina com a Rua Flor");
        assertThat(requests.get(1).text()).contains("Encontramos 1 problema que");
    }

    @Test
    void noProblemsMeansNoRequests() {
        assertThat(CityRequest.of(new Audit("Rua", when, 3, null, when), checklist)).isEmpty();
    }

    @Test
    void routeReportSaysItWasOnePersonsDailyRoute() {
        Audit audit = new Audit("Rua Exemplo", when, WalkType.ROUTE, 5, null, null, when);
        audit.addPoint("lighting", 2, null, null, "nº 120", null, when);

        assertThat(audit.getParticipants()).isEqualTo(1);
        assertThat(CityRequest.of(audit, checklist).get(0).text())
                .contains("uma pessoa que faz esse trajeto no dia a dia registrou problemas");
    }
}
