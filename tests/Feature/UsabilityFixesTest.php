<?php

namespace Tests\Feature;

use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Problems found when people of different ages tried the whole flow. */
class UsabilityFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_form_error_goes_back_to_the_form_even_after_the_street_lookup(): void
    {
        $this->get('/audits/new')->assertOk();
        // The form asks this while the street is typed; it used to become the "previous URL".
        $this->getJson('/audits/earlier?area=Rua%20Fict%C3%ADcia')->assertOk();

        $this->post('/audits', [
            'walk_type' => 'group', 'area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-18T20:00', 'participants' => 0,
        ])->assertRedirect(route('audits.create'))->assertSessionHasErrors('participants');
    }

    public function test_a_form_error_on_a_re_audit_keeps_the_comparison(): void
    {
        [$first] = Audit::start(['area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-10 20:00', 'walk_type' => 'group', 'participants' => 3]);
        $first->finish();

        $this->post('/audits', [
            'walk_type' => 'group', 'area_name' => '', 'walked_at' => '2026-12-18T20:00', 'participants' => 3,
            'previous_id' => $first->id,
        ])->assertRedirect(route('audits.create', ['previous' => $first->id]));
    }

    public function test_the_same_point_sent_twice_in_a_row_is_saved_once(): void
    {
        [$audit, $key] = Audit::start(['area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-18 20:00', 'walk_type' => 'route']);
        $point = ['category' => 'lighting', 'severity' => 2, 'reference' => 'Em frente ao nº 10', 'note' => 'Poste apagado'];

        $this->withCookie('edit_'.$audit->id, $key)->post(route('audits.points.store', $audit), $point)->assertRedirect();
        $this->withCookie('edit_'.$audit->id, $key)->post(route('audits.points.store', $audit), $point)->assertRedirect();
        $this->assertCount(1, $audit->fresh()->points);

        // A minute later the same answers are a new point (two dark posts in a row).
        $this->travel(2)->minutes();
        $this->withCookie('edit_'.$audit->id, $key)->post(route('audits.points.store', $audit), $point)->assertRedirect();
        $this->assertCount(2, $audit->fresh()->points);
    }

    public function test_marking_after_the_audit_is_finished_explains_instead_of_failing(): void
    {
        [$audit, $key] = Audit::start(['area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-18 20:00', 'walk_type' => 'route']);
        $point = $audit->addPoint(['category' => 'lighting', 'severity' => 2, 'reference' => 'nº 10']);
        $audit->finish();

        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.points.store', $audit), ['category' => 'lighting', 'severity' => 2, 'reference' => 'nº 12'])
            ->assertRedirect(route('audits.show', $audit))->assertSessionHas('closed');
        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.points.destroy', [$audit, $point->id]))
            ->assertRedirect(route('audits.show', $audit));
        $this->assertCount(1, $audit->fresh()->points);
        $this->withCookie('edit_'.$audit->id, $key)->followingRedirects()
            ->post(route('audits.points.store', $audit), ['category' => 'lighting', 'severity' => 2, 'reference' => 'nº 12'])
            ->assertSee('já foi concluída');
    }

    public function test_points_show_the_severity_in_words(): void
    {
        [$audit, $key] = Audit::start(['area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-18 20:00', 'walk_type' => 'route']);
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'latitude' => -22.9, 'longitude' => -43.2]);

        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.show', $audit))
            ->assertSee('Evito passar')->assertDontSee('gravidade 3')
            ->assertSee('localização do celular')->assertDontSee('-22.90000');
    }

    public function test_pages_have_a_preview_for_messaging_apps(): void
    {
        $this->get('/')->assertSee('property="og:title"', false)->assertSee('icon-512.png', false);
    }

    public function test_publishing_shows_a_read_only_link_and_can_be_undone(): void
    {
        [$audit, $key] = Audit::start(['area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-18 20:00', 'walk_type' => 'route']);
        $audit->finish();

        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.show', $audit))
            ->assertSee('Link para compartilhar')->assertSee(route('audits.report', $audit))
            ->assertSee('Mandar para o relatório da semana')->assertSee('Dá para desfazer');
        $this->withCookie('edit_'.$audit->id, $key)->post(route('audits.publish', $audit))->assertSessionHasErrors('neighborhood');
        $this->withCookie('edit_'.$audit->id, $key)->followingRedirects()->post(route('audits.publish', $audit), ['neighborhood' => 'vila exemplo (fictícia)'])
            ->assertSee('foi mandada para o relatório da semana');
        $this->assertTrue($audit->fresh()->isPublished());
        $this->assertSame('Vila Exemplo (fictícia)', $audit->fresh()->neighborhood);

        $this->defaultCookies = [];
        $this->post(route('audits.unpublish', $audit))->assertForbidden();
        $this->withCookie('edit_'.$audit->id, $key)->post(route('audits.unpublish', $audit))->assertRedirect();
        $this->assertFalse($audit->fresh()->isPublished());
    }

    public function test_a_walk_dated_ahead_takes_the_finishing_time(): void
    {
        [$audit] = Audit::start(['area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-20 20:00', 'walk_type' => 'route']);
        $audit->finish();

        $this->assertTrue($audit->fresh()->walked_at->equalTo(now()));
    }

    public function test_names_and_handles_count_as_personal_data(): void
    {
        foreach (['casa da Dona Carla Mendes', 'a Carla Mendes que mora no 45', 'perfil @carlinha_rj'] as $text) {
            $this->assertNotNull(\App\Support\PersonalData::check($text), $text);
        }
        foreach (['Em frente ao nº 120, esquina com a Rua Flor', 'Rua Professor Henrique Costa', 'dona da padaria fecha às 20h',
            'Rua Dona Mariana, Botafogo', 'Rua Doutor Satamini', 'Praça Seu Lunga', 'Av. Dom Hélder Câmara'] as $text) {
            $this->assertNull(\App\Support\PersonalData::check($text), $text);
        }
    }

    public function test_dont_know_is_said_in_the_report_and_the_group_gets_a_link_to_share(): void
    {
        [$audit, $key] = Audit::start(['area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-18 20:00', 'walk_type' => 'group', 'participants' => 3]);
        $audit->finish(['signs' => 0] + RatingsTest::all(1));

        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.report', $audit))
            ->assertSee('O grupo não soube dizer')
            ->assertSee('Link para compartilhar');
        $this->defaultCookies = [];
        $this->get(route('audits.report', $audit))->assertDontSee('Link para compartilhar');
    }

    public function test_a_re_audit_starts_with_the_same_kind_of_walk(): void
    {
        [$first] = Audit::start(['area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-10 20:00', 'walk_type' => 'group', 'participants' => 7]);
        $first->finish();

        $this->get(route('audits.create', ['previous' => $first->id]))
            ->assertSee('name="participants" min="1" max="50" value="7"', false);
    }

    public function test_strangers_dont_see_the_hour_of_a_route_walk(): void
    {
        [$audit, $key] = Audit::start(['area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-18 22:39', 'walk_type' => 'route']);
        $audit->finish();

        $this->get(route('audits.report', $audit))->assertSee('18/12/2026')->assertDontSee('22:39');
        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.report', $audit))->assertSee('18/12/2026 22:39');
    }

    public function test_taking_an_audit_off_the_panel_closes_its_read_only_link(): void
    {
        [$audit, $key] = Audit::start(AuditModelTest::attributes());
        $audit->finish();
        $audit->publish();
        $this->get(route('audits.report', $audit))->assertOk();

        $audit->unpublish();
        $this->get(route('audits.report', $audit))->assertStatus(410);
        $this->get(route('audits.show', $audit))->assertStatus(410);
        $audit->publish();
        $this->get(route('audits.report', $audit))->assertOk();
        $audit->unpublish();
        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.report', $audit))->assertOk();
    }

    public function test_a_new_audit_of_a_street_on_the_panel_continues_it(): void
    {
        [$first] = Audit::start(AuditModelTest::attributes());
        $first->finish();
        $first->publish();

        $this->post('/audits', ['area_name' => 'rua de teste (fictícia)', 'neighborhood' => 'Bairro de Teste (fictício)',
            'walked_at' => '2026-12-19T20:00', 'walk_type' => 'group', 'participants' => 3])->assertRedirect();

        $this->assertSame($first->id, Audit::latest('created_at')->where('id', '!=', $first->id)->first()->previous_id);
    }

    public function test_a_stranger_redoing_a_route_walk_doesnt_get_its_type(): void
    {
        [$audit] = Audit::start(['walk_type' => 'route'] + AuditModelTest::attributes());
        $audit->finish();
        $audit->publish();

        $this->get(route('audits.show', $audit))->assertDontSee('Refazer esta auditoria');
        $this->get(route('audits.create', ['previous' => $audit->id]))
            ->assertSee('name="walk_type" value="group" checked', false);
    }

    public function test_strangers_dont_learn_that_one_person_walks_there(): void
    {
        [$audit, $key] = Audit::start(['area_name' => 'Rua Fictícia', 'walked_at' => '2026-12-18 22:39', 'walk_type' => 'route']);
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'Poste do nº 40']);
        $audit->finish();

        foreach ([route('audits.report', $audit), route('audits.show', $audit)] as $url) {
            $this->get($url)->assertOk()->assertDontSee('trajeto')->assertDontSee('Achei');
        }
        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.report', $audit))->assertSee('relato de trajeto');
    }

    public function test_a_re_audit_recognizes_the_same_place_written_differently(): void
    {
        $same = \App\Reports\Comparison::class;
        $this->assertTrue($same::sameReference('Esquina do bar, perto do ponto de ônibus', 'Esquina do bar'));
        $this->assertTrue($same::sameReference('Em frente ao nº 120', 'em frente ao 120'));
        $this->assertTrue($same::sameReference('Poste apagado na esquina com a Rua Flor', 'esquina da rua Flor, poste'));
        $this->assertFalse($same::sameReference('Em frente ao nº 120', 'Em frente ao nº 300'));
        $this->assertFalse($same::sameReference('Esquina do bar', 'Ponto de ônibus da escola'));
    }

    public function test_a_mark_sent_after_someone_finished_is_shown_back(): void
    {
        [$audit, $key] = \App\Models\Audit::start(AuditModelTest::attributes());
        $audit->finish();

        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.points.store', $audit), ['category' => 'lighting', 'severity' => 3, 'reference' => 'Poste do nº 40'])
            ->assertRedirect(route('audits.show', $audit));
        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.show', $audit))
            ->assertSee('concluída por outra pessoa do grupo')
            ->assertSee('A sua marcação não foi salva')
            ->assertSee('Poste do nº 40');
        $this->assertSame(0, $audit->points()->count());
    }

    public function test_the_marking_page_says_what_to_do_now(): void
    {
        [$audit, $key] = \App\Models\Audit::start(AuditModelTest::attributes());

        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.show', $audit))
            ->assertSee('O que fazer agora')
            ->assertSee('Só uma pessoa do grupo conclui')
            ->assertSee('Convidar o grupo para marcar junto')
            ->assertSee('data-finish', false);
    }

    public function test_the_street_numbers_go_into_the_area_name(): void
    {
        $base = ['walk_type' => 'group', 'area_name' => 'Rua Bela', 'neighborhood' => 'Tijuca', 'walked_at' => '2026-12-19T20:00', 'participants' => 3];

        $this->post('/audits', $base + ['number_from' => 100, 'number_to' => 300])->assertRedirect();
        $this->post('/audits', ['area_name' => 'Rua Flor'] + $base + ['number_from' => 50])->assertRedirect();
        $this->post('/audits', ['area_name' => 'Rua Sol'] + $base)->assertRedirect();

        $this->assertEqualsCanonicalizing(['Rua Bela, do nº 100 ao 300', 'Rua Flor, a partir do nº 50', 'Rua Sol'],
            \App\Models\Audit::pluck('area_name')->all());
    }

    public function test_a_single_house_number_is_not_a_stretch(): void
    {
        $base = ['walk_type' => 'group', 'area_name' => 'Rua Bela', 'neighborhood' => 'Tijuca', 'walked_at' => '2026-12-19T20:00', 'participants' => 3];

        $this->post('/audits', $base + ['number_from' => 120, 'number_to' => 120])
            ->assertSessionHasErrors(['number_to' => 'O número final precisa ser maior que o inicial.']);
        $this->post('/audits', ['area_name' => str_repeat('a', 110)] + $base + ['number_from' => 1, 'number_to' => 9])
            ->assertSessionHasErrors('area_name');
        $this->assertSame(0, \App\Models\Audit::count());
    }

    public function test_the_neighborhood_is_required_and_written_one_way(): void
    {
        $base = ['walk_type' => 'group', 'area_name' => 'Rua Bela', 'walked_at' => '2026-12-19T20:00', 'participants' => 3];

        $this->post('/audits', $base)->assertSessionHasErrors(['neighborhood' => 'Em que bairro fica? Por exemplo "Tijuca".']);
        $this->post('/audits', $base + ['neighborhood' => '  VILA   DA penha '])->assertRedirect();

        $this->assertSame('Vila da Penha', \App\Models\Audit::sole()->neighborhood);
        $this->assertSame(\App\Support\Neighborhood::key('Vila da Penha'), \App\Support\Neighborhood::key('vila da penha'));
        $this->assertSame('jardim-botanico', \App\Support\Neighborhood::key('Jardim Botânico'));
    }

    public function test_a_reaudit_starts_with_the_same_neighborhood(): void
    {
        [$first] = \App\Models\Audit::start(AuditModelTest::attributes() + ['neighborhood' => 'Tijuca']);
        $first->finish();

        $this->get('/audits/new?previous='.$first->id)->assertOk()->assertSee('value="Bairro de Teste (fictício)"', false);
    }
}
