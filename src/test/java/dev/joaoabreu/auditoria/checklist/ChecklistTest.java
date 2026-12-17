package dev.joaoabreu.auditoria.checklist;

import static org.assertj.core.api.Assertions.assertThatThrownBy;

import java.util.List;

import org.junit.jupiter.api.Test;

class ChecklistTest {

    @Test
    void categoryMustPointToKnownBody() {
        var bodies = List.of(new Checklist.Body("lighting", "Iluminação pública", "1746"));
        var categories = List.of(new Checklist.Category("visibility", "Visibilidade", "?", "parks", List.of()));

        assertThatThrownBy(() -> new Checklist(bodies, categories))
                .isInstanceOf(IllegalStateException.class)
                .hasMessageContaining("parks");
    }

    @Test
    void idsMustBeUnique() {
        var bodies = List.of(new Checklist.Body("lighting", "A", "1746"), new Checklist.Body("lighting", "B", "1746"));
        var categories = List.of(new Checklist.Category("lighting", "Iluminação", "?", "lighting", List.of()));

        assertThatThrownBy(() -> new Checklist(bodies, categories))
                .isInstanceOf(IllegalStateException.class)
                .hasMessageContaining("Duplicate");
    }
}
