<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Reports\Panel;
use App\Support\Checklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    private function audit(array $points, array $attributes = [], bool $publish = true): Audit
    {
        [$audit] = Audit::start($attributes + AuditModelTest::attributes());
        foreach ($points as $p) {
            $audit->addPoint($p + ['severity' => 2]);
        }
        $audit->finish();
        if ($publish) {
            $audit->publish();
        }

        return $audit;
    }

    private function gps(string $category, float $lat, int $severity = 2): array
    {
        return ['category' => $category, 'latitude' => $lat, 'longitude' => -43.212345, 'severity' => $severity];
    }

    public function test_only_published_audits_show_up(): void
    {
        $this->audit([$this->gps('lighting', -22.9)], ['neighborhood' => 'Tijuca']);
        $this->audit([$this->gps('lighting', -22.9)], ['neighborhood' => 'Méier'], publish: false);

        $this->get('/painel')->assertOk()->assertSee('Tijuca')->assertDontSee('Méier');
        $this->get('/painel/meier')->assertNotFound();
    }

    public function test_a_reaudit_replaces_the_street_and_keeps_the_age_of_marks_still_there(): void
    {
        $first = $this->audit([$this->gps('lighting', -22.9), $this->gps('transport', -22.91)],
            ['neighborhood' => 'Tijuca', 'walked_at' => '2026-12-01 20:00']);
        $this->audit([$this->gps('lighting', -22.90010)],
            ['neighborhood' => 'Tijuca', 'walked_at' => '2026-12-15 20:00', 'previous_id' => $first->id]);

        $panel = Panel::build(app(Checklist::class), now());
        $this->assertCount(1, $panel->current);
        $row = $panel->neighborhoods()[0];
        $this->assertSame(['Tijuca', 'tijuca', 1, 1], [$row['name'], $row['key'], $row['streets'], $row['open']]);
        // The lamp was already out on 01/12; the test clock says 19/12.
        $this->assertSame(18, $row['oldest']);
    }

    public function test_the_neighborhood_page_rounds_places_and_hides_the_hour(): void
    {
        $audit = $this->audit([$this->gps('lighting', -22.912345, 3)],
            ['neighborhood' => 'Vila Isabel', 'walked_at' => '2026-12-10 21:15']);

        $this->get('/painel/vila-isabel')->assertOk()
            ->assertSee($audit->area_name)
            ->assertSee('-22.912')->assertDontSee('-22.91234')
            ->assertSee('10/12/2026')->assertDontSee('21:15')
            ->assertSee('aberta há 9 dias', false);
    }

    public function test_neighborhoods_with_older_open_marks_come_first(): void
    {
        $this->audit([$this->gps('lighting', -22.9)], ['neighborhood' => 'Tijuca', 'walked_at' => '2026-12-17 20:00']);
        $this->audit([$this->gps('lighting', -22.8)], ['neighborhood' => 'Grajaú', 'walked_at' => '2026-12-05 20:00']);
        $this->audit([], ['neighborhood' => 'Andaraí', 'walked_at' => '2026-12-18 20:00']);

        $names = array_column(Panel::build(app(Checklist::class), now())->neighborhoods(), 'name');
        $this->assertSame(['Grajaú', 'Tijuca', 'Andaraí'], $names);
    }

    public function test_empty_panel_says_so_and_header_links_to_it(): void
    {
        $this->get('/painel')->assertOk()->assertSee('Ainda não há auditorias publicadas');
        $this->get('/')->assertSee(route('panel.index'));
    }
}
