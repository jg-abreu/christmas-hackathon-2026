<?php

namespace Tests\Unit;

use App\Support\PersonalData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PersonalDataTest extends TestCase
{
    public static function personalData(): array
    {
        return [
            ['CPF 123.456.789-09 da moradora'],
            ['12345678909'],
            ['liga pra (21) 99876-5432'],
            ['21 3456-7890'],
            ['carro placa ABC-1234 parado'],
            ['placa nova RIO2A18'],
            ['fala com fulana@exemplo.com'],
            ['o vigia Fulano Fictício da casa 92'],
            ['porteiro Zé do prédio azul'],
            ['a moça chamada Ana'],
        ];
    }

    public static function places(): array
    {
        return [
            ['Dois postes apagados em frente ao nº 120'],
            ['Esquina da Rua 7 com a Avenida 15, ponto 2304'],
            ['Trecho de 50 metros sem luz entre os números 1200 e 1350'],
            ['Ponto da linha 474 sem abrigo'],
            ['Sem guarda Municipal à noite'],
            ['Posto do Menino Jesus, calçada quebrada'],
            ['dono do bar fecha cedo'],
            [''],
        ];
    }

    #[DataProvider('personalData')]
    public function test_rejects_text_that_looks_like_personal_data(string $text): void
    {
        $this->assertNotNull(PersonalData::check($text));
    }

    #[DataProvider('places')]
    public function test_accepts_descriptions_of_places(string $text): void
    {
        $this->assertNull(PersonalData::check($text));
    }
}
