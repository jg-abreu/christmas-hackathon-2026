<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Reports\Panel;
use App\Reports\WeeklyReport;
use App\Support\Checklist;
use App\Support\PersonalData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Fixes from the test with 20 personas on 2026-12-21. */
class Round8Test extends TestCase
{
    use RefreshDatabase;

    public function test_times_are_refused_only_in_the_description_and_insults_everywhere(): void
    {
        foreach (['voltando da faculdade 22h40', 'fico esperando sozinho às 21:30', 'Espero o ônibus das 5h20.'] as $text) {
            $this->assertStringContainsString('horário', PersonalData::check($text, times: true), $text);
            $this->assertNull(PersonalData::check($text), $text);
        }
        foreach (['o seu joaquim do bar fica mexendo', 'mendigos e vagabundos na marquise', 'ali vendem droga'] as $text) {
            $this->assertNotNull(PersonalData::check($text), $text);
        }
        foreach (['a padaria fecha às 20h', 'farmácia 24 horas', 'Em frente ao nº 120', 'Rua Dona Mariana, 200'] as $text) {
            $this->assertNull(PersonalData::check($text, times: true), $text);
        }
    }

    public function test_a_mark_refuses_a_time_in_the_description_but_not_in_the_reference(): void
    {
        $response = $this->post('/audits', ['walk_type' => 'group', 'area_name' => 'Rua Bela (fictícia)', 'neighborhood' => 'Tijuca',
            'walked_at' => '2026-12-19T10:00', 'participants' => 3]);
        $audit = Audit::sole();
        $cookie = $response->getCookie('edit_'.$audit->id)->getValue();
        $point = ['category' => 'transport', 'severity' => 2, 'reference' => 'ponto do ônibus das 5h20'];

        $this->withCookie('edit_'.$audit->id, $cookie)->post(route('audits.points.store', $audit), $point + ['note' => 'fico sozinha ali às 22h'])
            ->assertSessionHasErrors('note');
        $this->withCookie('edit_'.$audit->id, $cookie)->post(route('audits.points.store', $audit), $point + ['note' => 'abrigo sem luz'])
            ->assertSessionHasNoErrors();
        $this->assertSame('ponto do ônibus das 5h20', $audit->points()->sole()->reference);
    }

    public function test_the_same_stretch_written_differently_is_one_street(): void
    {
        $this->assertSame(Panel::streetKey('Rua das Acácias (fictícia), do nº 100 ao 300'), Panel::streetKey('R. das Acacias (ficticia) 100 a 300'));
        $this->assertNotSame(Panel::streetKey('Rua das Acácias, 100 a 300'), Panel::streetKey('Rua das Acácias, 400 a 600'));
    }

    public function test_the_weekly_report_groups_a_neighborhood_spelled_with_and_without_accents(): void
    {
        foreach (['Vila Exemplo (fictício)', 'Vila Exemplo (ficticio)'] as $i => $neighborhood) {
            [$audit] = Audit::start(['area_name' => "Rua $i (fictícia)", 'neighborhood' => $neighborhood,
                'walked_at' => '2026-12-18 20:00', 'walk_type' => 'group', 'participants' => 3]);
            $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'nº 10']);
            $audit->finish();
            $audit->publish();
        }

        $report = WeeklyReport::build(WeeklyReport::keyOf(now()->toImmutable()), app(Checklist::class));
        $names = collect($report->bodies)->flatMap(fn ($entry) => array_column($entry['items'], 'neighborhood'))->unique();
        $this->assertCount(1, $names);
    }

    public function test_the_finish_and_sent_screens_say_the_report_goes_to_a_test_address(): void
    {
        $response = $this->post('/audits', ['walk_type' => 'group', 'area_name' => 'Rua Bela (fictícia)', 'neighborhood' => 'Tijuca',
            'walked_at' => '2026-12-19T10:00', 'participants' => 3]);
        $audit = Audit::sole();
        $cookie = $response->getCookie('edit_'.$audit->id)->getValue();

        $this->withCookie('edit_'.$audit->id, $cookie)->get(route('audits.finish.confirm', $audit))->assertSee('e-mail de teste');
        $audit->finish();
        $audit->publish();
        $this->withCookie('edit_'.$audit->id, $cookie)->get(route('audits.report', $audit))->assertSee('e-mail de teste');
    }
}
