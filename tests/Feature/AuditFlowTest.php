<?php

namespace Tests\Feature;

use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_audit_mark_points_finish_and_publish(): void
    {
        $response = $this->post('/audits', [
            'walk_type' => 'group',
            'area_name' => 'Rua de Teste (dados fictícios)', 'neighborhood' => 'Tijuca',
            'walked_at' => '2026-12-18T20:00',
            'participants' => 4,
        ]);

        $audit = Audit::sole();
        $response->assertRedirect(route('audits.show', $audit));
        $cookie = $response->getCookie('edit_'.$audit->id);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('/audits/'.$audit->id, $cookie->getPath());
        $this->assertSame('lax', $cookie->getSameSite());
        $key = $cookie->getValue();
        $this->assertTrue($audit->acceptsKey($key));

        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.points.store', $audit), [
                'category' => 'lighting', 'severity' => 3, 'latitude' => -22.9035, 'longitude' => -43.2096,
            ])->assertRedirect();
        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.points.store', $audit), [
                'category' => 'transport', 'severity' => 2, 'reference' => 'Ponto em frente ao nº 300',
            ])->assertRedirect();

        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.show', $audit))
            ->assertOk()->assertSee('2 marcações')->assertSee('Link de edição');

        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.finish.confirm', $audit))
            ->assertOk()->assertSee('2 marcações');
        $this->assertFalse($audit->fresh()->isFinished());

        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.finish', $audit), ['ratings' => RatingsTest::all(2)])
            ->assertRedirect(route('audits.report', $audit));
        // Concluding already sends it to the weekly report.
        $this->assertTrue($audit->fresh()->isPublished());
        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.report', $audit))
            ->assertSee('Mandada para o relatório da semana');

        $audit->refresh();
        $this->assertTrue($audit->isFinished());
        $this->assertTrue($audit->isPublished());
        $this->assertCount(2, $audit->points);
    }

    public function test_without_the_edit_key_nothing_changes(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $point = ['category' => 'lighting', 'severity' => 2, 'reference' => 'nº 120'];

        $this->post(route('audits.points.store', $audit), $point)->assertForbidden();
        $this->withCookie('edit_'.$audit->id, 'not-the-key')
            ->post(route('audits.points.store', $audit), $point)->assertForbidden();
        $this->get(route('audits.finish.confirm', $audit))->assertForbidden();
        $this->post(route('audits.finish', $audit))->assertForbidden();
        $this->post(route('audits.publish', $audit))->assertForbidden();
        $this->get(route('audits.edit-link', [$audit, 'not-the-key']))->assertForbidden();

        $this->assertCount(0, $audit->points);
        $this->assertFalse($audit->fresh()->isFinished());
    }

    public function test_edit_link_grants_access_on_another_phone(): void
    {
        [$audit, $key] = Audit::start(AuditModelTest::attributes());

        $response = $this->get(route('audits.edit-link', [$audit, $key]))->assertRedirect(route('audits.show', $audit));
        $cookie = $response->getCookie('edit_'.$audit->id);

        $this->withCookie('edit_'.$audit->id, $cookie->getValue())
            ->post(route('audits.points.store', $audit), ['category' => 'lighting', 'severity' => 2, 'reference' => 'nº 120'])
            ->assertRedirect();
        $this->assertCount(1, $audit->points);
    }

    public function test_points_stay_hidden_from_viewers_until_the_audit_is_finished(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'Trecho escuro perto do nº 999']);

        $this->get(route('audits.show', $audit))->assertOk()
            ->assertSee('A caminhada ainda não terminou')->assertDontSee('nº 999');

        $audit->finish();

        $this->get(route('audits.show', $audit))
            ->assertSee('nº 999')->assertDontSee('Link de edição');
    }

    public function test_home_page_lists_no_audits(): void
    {
        Audit::start(AuditModelTest::attributes());

        $this->get('/')->assertOk()->assertDontSee('Rua de Teste');
    }

    public function test_rejects_personal_data_in_notes(): void
    {
        [$audit, $key] = Audit::start(AuditModelTest::attributes());

        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.points.store', $audit), [
                'category' => 'people', 'severity' => 2, 'reference' => 'nº 120',
                'note' => 'o carro ABC-1234 fica parado aqui',
            ])->assertSessionHasErrors('note');

        $this->assertCount(0, $audit->points);
    }

    public function test_point_needs_a_place(): void
    {
        [$audit, $key] = Audit::start(AuditModelTest::attributes());

        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.points.store', $audit), ['category' => 'lighting', 'severity' => 1])
            ->assertSessionHasErrors('reference');
    }

    public function test_unknown_category_is_rejected(): void
    {
        [$audit, $key] = Audit::start(AuditModelTest::attributes());

        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.points.store', $audit), ['category' => 'crime', 'severity' => 1, 'reference' => 'nº 1'])
            ->assertSessionHasErrors('category');
    }

    public function test_route_walk_counts_one_person_and_shows_the_warning(): void
    {
        $response = $this->post('/audits', [
            'walk_type' => 'route', 'area_name' => 'Volta da faculdade (dados fictícios)', 'neighborhood' => 'Tijuca',
            'walked_at' => '2026-12-18T22:00', 'participants' => 3,
        ]);
        $audit = Audit::sole();

        $this->assertTrue($audit->isRoute());
        $this->assertSame(1, $audit->participants);
        $this->withCookie('edit_'.$audit->id, $response->getCookie('edit_'.$audit->id)->getValue())
            ->get(route('audits.show', $audit))->assertSee('no meu trajeto')->assertDontSee('Não pare nem desvie');
    }

    public function test_report_shows_statuses_and_requests_only_once_finished(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'Em frente ao nº 120']);

        $this->get(route('audits.report', $audit))->assertRedirect(route('audits.show', $audit));

        $audit->finish();

        $this->get(route('audits.report', $audit))->assertOk()
            ->assertSee('Situação de cada item')->assertSee('item crítico')->assertSee('Rioluz (iluminação pública)')->assertSee('Em frente ao nº 120');
    }

    public function test_unknown_audit_is_404(): void
    {
        $this->get('/audits/'.\Illuminate\Support\Str::uuid())->assertNotFound();
    }

    public function test_new_audit_page_renders(): void
    {
        $this->get('/audits/new')->assertOk()->assertSee('Como vai ser a caminhada?');
    }

    public function test_reaudit_report_compares_with_the_first_audit(): void
    {
        [$first] = Audit::start(AuditModelTest::attributes());
        $first->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'poste em frente ao nº 10']);
        $first->finish();

        $this->get('/audits/new?previous='.$first->id)->assertOk()->assertSee('Refazer auditoria');
        $this->post('/audits', AuditModelTest::attributes() + ['previous_id' => $first->id, 'walked_at' => '2026-12-19T20:00'])
            ->assertRedirect();
        $second = Audit::where('previous_id', $first->id)->sole();
        $second->finish();

        $this->get(route('audits.report', $second))
            ->assertOk()
            ->assertSee('Antes e depois')
            ->assertSee('0 de 1 problema da auditoria anterior foi encontrado')
            ->assertSee('Não marcados desta vez')
            ->assertSee('poste em frente ao nº 10');
    }

    public function test_only_a_finished_audit_can_be_redone(): void
    {
        [$open] = Audit::start(AuditModelTest::attributes());
        $open->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'segredo']);

        $this->get('/audits/new?previous='.$open->id)->assertRedirect(route('audits.show', $open));
        $this->post('/audits', AuditModelTest::attributes() + ['previous_id' => $open->id])
            ->assertSessionHasErrors(['previous_id' => 'Só dá para refazer uma auditoria já concluída.']);
        $this->assertSame(1, Audit::count());
    }

    public function test_bad_previous_id_is_404(): void
    {
        $this->get('/audits/new?previous=nope')->assertNotFound();
        $this->get('/audits/new?previous[]=x')->assertNotFound();
    }

    public function test_form_errors_are_announced(): void
    {
        $this->from('/audits/new')->followingRedirects()->post('/audits', [])
            ->assertOk()
            ->assertSee('<p class="error" role="alert">', false)
            ->assertSee('Falta corrigir');
    }

    public function test_the_form_starts_with_the_current_date_and_time(): void
    {
        // TestCase freezes time at 2026-12-19 12:00 (America/Sao_Paulo).
        $this->get('/audits/new')->assertOk()->assertSee('value="2026-12-19T12:00"', false);
    }

    public function test_a_route_walk_needs_no_participant_count(): void
    {
        $this->post('/audits', [
            'walk_type' => 'route',
            'area_name' => 'Meu trajeto (dados fictícios)', 'neighborhood' => 'Tijuca',
            'walked_at' => '2026-12-18T20:00',
        ])->assertRedirect();

        $this->assertSame(1, Audit::sole()->participants);
    }

    public function test_a_group_walk_still_needs_the_participant_count(): void
    {
        $this->post('/audits', [
            'walk_type' => 'group',
            'area_name' => 'Rua de Teste (dados fictícios)', 'neighborhood' => 'Tijuca',
            'walked_at' => '2026-12-18T20:00',
        ])->assertSessionHasErrors(['participants' => 'Quantas pessoas vão caminhar?']);

        $this->assertSame(0, Audit::count());
    }

    public function test_walk_and_report_point_to_emergency_numbers_without_a_crime_category(): void
    {
        [$audit, $key] = Audit::start(AuditModelTest::attributes());

        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.show', $audit))
            ->assertSee('Presenciou ou sofreu um crime?')
            ->assertSee('href="tel:190"', false)
            ->assertSee('href="tel:180"', false)
            ->assertSee('href="tel:+552122531177"', false);

        $audit->finish();
        $this->get(route('audits.report', $audit))->assertSee('Presenciou ou sofreu um crime?');
    }
}
