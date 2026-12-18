package dev.joaoabreu.auditoria.audit;

import static org.assertj.core.api.Assertions.assertThat;

import org.junit.jupiter.params.ParameterizedTest;
import org.junit.jupiter.params.provider.ValueSource;

class PersonalDataDetectorTest {

    @ParameterizedTest
    @ValueSource(strings = {
            "CPF 123.456.789-09 da moradora",
            "12345678909",
            "liga pra (21) 99876-5432",
            "21 3456-7890",
            "carro placa ABC-1234 parado",
            "placa nova RIO2A18",
            "fala com fulana@exemplo.com"
    })
    void rejectsTextThatLooksLikePersonalData(String text) {
        assertThat(PersonalDataDetector.check(text)).isPresent();
    }

    @ParameterizedTest
    @ValueSource(strings = {
            "Dois postes apagados em frente ao nº 120",
            "Esquina da Rua 7 com a Avenida 15, ponto 2304",
            "Trecho de 50 metros sem luz entre os números 1200 e 1350",
            "Ponto da linha 474 sem abrigo",
            ""
    })
    void acceptsDescriptionsOfPlaces(String text) {
        assertThat(PersonalDataDetector.check(text)).isEmpty();
    }
}
