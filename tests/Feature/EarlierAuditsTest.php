<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Support\EarlierAudits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EarlierAuditsTest extends TestCase
{
    use RefreshDatabase;

    private function audit(string $area, string $walkedAt, bool $published = true, bool $demo = false): Audit
    {
        [$audit] = Audit::start(['area_name' => $area] + ['walked_at' => $walkedAt] + AuditModelTest::attributes());
        $audit->finish();
        if ($published) {
            $audit->publish();
        }
        if ($demo) {
            $audit->forceFill(['is_demo' => true])->save();
        }

        return $audit;
    }

    public function test_street_part_ignores_accents_case_and_the_stretch(): void
    {
        $this->assertSame('rua voluntarios da patria', EarlierAudits::street('Rua Voluntários da Pátria, Botafogo'));
        $this->assertSame('rua voluntarios da patria', EarlierAudits::street('  rua  VOLUNTARIOS da patria - da estação ao metrô'));
        $this->assertSame('rua bela', EarlierAudits::street('Rua Bela'));
    }

    public function test_same_street_tolerates_street_type_articles_and_typos(): void
    {
        $this->assertTrue(EarlierAudits::sameStreet('rua das laranjeiras', 'r. laranjeiras'));
        $this->assertTrue(EarlierAudits::sameStreet('rua das laranjeiras', 'rua das laranjeras'));
        $this->assertTrue(EarlierAudits::sameStreet('avenida presidente vargas', 'av presidente varga'));
        $this->assertTrue(EarlierAudits::sameStreet('henrique costa', 'rua professor henrique costa'));
        $this->assertTrue(EarlierAudits::sameStreet('rua prof. henrique costa', 'rua professor henrique costa'));
        $this->assertFalse(EarlierAudits::sameStreet('rua das laranjeiras', 'rua laranjal paulista'));
        $this->assertFalse(EarlierAudits::sameStreet('costa', 'rua professor henrique costa'));
        $this->assertFalse(EarlierAudits::sameStreet('rua bela', 'rua bola'));
        $this->assertFalse(EarlierAudits::sameStreet('rua', 'rua'));
    }

    public function test_finds_a_published_audit_written_a_little_differently(): void
    {
        $audit = $this->audit('Rua das Laranjeiras (fictícia), Laranjeiras', '2026-11-10 20:00');

        $this->getJson('/audits/earlier?area='.urlencode('R. Laranjeras (ficticia) perto da praça'))
            ->assertOk()->assertJsonPath('audits.0.compare_url', route('audits.create', ['previous' => $audit->id]));
    }

    public function test_finds_only_published_real_audits_of_the_same_street_newest_first(): void
    {
        $old = $this->audit('Rua Bela (fictícia), Centro', '2026-11-10 20:00');
        $new = $this->audit('rua bela (ficticia) - da estação até a escola', '2026-12-10 20:00');
        $this->audit('Rua Bela (fictícia), Centro', '2026-12-12 20:00', published: false);
        $this->audit('Rua Bela (fictícia), Centro', '2026-12-13 20:00', demo: true);
        $this->audit('Rua Feia (fictícia), Centro', '2026-12-14 20:00');

        $response = $this->getJson('/audits/earlier?area='.urlencode('Rua Bela (fictícia), Centro, perto da praça'))
            ->assertOk();

        $this->assertSame([
            ['area' => $new->area_name, 'neighborhood' => $new->neighborhood, 'date' => '10/12/2026',
                'compare_url' => route('audits.create', ['previous' => $new->id]),
                'report_url' => route('audits.report', $new)],
            ['area' => $old->area_name, 'neighborhood' => $old->neighborhood, 'date' => '10/11/2026',
                'compare_url' => route('audits.create', ['previous' => $old->id]),
                'report_url' => route('audits.report', $old)],
        ], $response->json('audits'));
    }

    public function test_short_or_odd_queries_return_nothing(): void
    {
        $this->audit('Rua Bela (fictícia)', '2026-12-10 20:00');

        $this->getJson('/audits/earlier?area=Ru')->assertOk()->assertExactJson(['audits' => []]);
        $this->getJson('/audits/earlier?area[]=x')->assertOk()->assertExactJson(['audits' => []]);
        $this->getJson('/audits/earlier')->assertOk()->assertExactJson(['audits' => []]);
    }

    public function test_form_shows_the_hint_box_only_for_a_new_audit(): void
    {
        $this->get('/audits/new')->assertOk()->assertSee('data-earlier-url', false);

        $previous = $this->audit('Rua Bela (fictícia)', '2026-12-10 20:00');
        $this->get('/audits/new?previous='.$previous->id)->assertOk()->assertDontSee('data-earlier-url', false);
    }

    public function test_the_lookup_is_rate_limited(): void
    {
        config(['app.limits.street_searches_per_minute' => 2]);

        $this->getJson('/audits/earlier?area=Rua+Bela')->assertOk();
        $this->getJson('/audits/earlier?area=Rua+Bela')->assertOk();
        $this->getJson('/audits/earlier?area=Rua+Bela')->assertStatus(429);
    }
}
