<?php

namespace Tests\Feature;

use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** João's polish list of 2026-12-21. */
class PolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_explains_the_weekly_report_and_has_one_call_to_action(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Toda segunda-feira, o projeto junta as auditorias da semana')
            ->assertSee('O relatório da semana')
            ->assertDontSee('Pedido pronto')
            ->assertDontSee('Ver o painel por bairro')
            ->assertSee('class="button pill ghost nav-button"', false);
    }

    public function test_the_new_audit_form_takes_the_numbers_in_the_address(): void
    {
        $this->get('/audits/new')->assertOk()
            ->assertSee('Endereço do trecho')
            ->assertDontSee('name="number_from"', false)
            ->assertDontSee('não pare nem desvie');

        // A street picked from the list leaves a trailing comma when no number follows.
        $this->post('/audits', ['walk_type' => 'group', 'area_name' => 'Rua Bela, ', 'neighborhood' => 'Tijuca',
            'walked_at' => '2026-12-19T20:00', 'participants' => 3])->assertRedirect();
        $this->assertSame('Rua Bela', Audit::sole()->area_name);
    }

    public function test_the_marking_options_read_as_problems_and_the_numbers_have_call_buttons(): void
    {
        $response = $this->post('/audits', ['walk_type' => 'group', 'area_name' => 'Rua Bela, 100 a 300', 'neighborhood' => 'Tijuca',
            'walked_at' => '2026-12-19T20:00', 'participants' => 3]);
        $audit = Audit::sole();

        $this->withCookie('edit_'.$audit->id, $response->getCookie('edit_'.$audit->id)->getValue())
            ->get(route('audits.show', $audit))->assertOk()
            ->assertSee('Pouca luz ou pouca visibilidade')
            ->assertSee('Pouco movimento de pessoas')
            ->assertSee('<a class="button pill call-button" href="tel:180">Ligar', false)
            ->assertDontSee('Passo 2 de 3');
    }

    public function test_the_finish_questions_move_on_by_themselves_and_the_report_comes_first(): void
    {
        $response = $this->post('/audits', ['walk_type' => 'group', 'area_name' => 'Rua Bela', 'neighborhood' => 'Tijuca',
            'walked_at' => '2026-12-19T20:00', 'participants' => 3]);
        $audit = Audit::sole();
        $cookie = $response->getCookie('edit_'.$audit->id)->getValue();

        $this->withCookie('edit_'.$audit->id, $cookie)->get(route('audits.finish.confirm', $audit))
            ->assertSee('data-auto-advance', false);

        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'nº 10']);
        $audit->finish();
        $audit->publish();

        $this->withCookie('edit_'.$audit->id, $cookie)->get(route('audits.report', $audit))->assertOk()
            ->assertSeeInOrder(['Resumo', 'Situação de cada item', 'Pedidos à prefeitura', 'A sua auditoria', 'Link para compartilhar', 'Quer abrir também no 1746?'])
            ->assertDontSee('Só leitura')
            ->assertDontSee('Crítico: uma marcação');
    }
}
