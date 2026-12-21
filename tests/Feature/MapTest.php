<?php

namespace Tests\Feature;

use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_has_a_map_of_the_gps_points_only(): void
    {
        [$audit, $key] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'latitude' => -22.9068, 'longitude' => -43.1729]);
        $audit->addPoint(['category' => 'help', 'severity' => 1, 'reference' => 'sem comércio']);
        $audit->finish();

        $html = $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.report', $audit))->assertOk()
            ->assertSee('vendor/leaflet/leaflet.js')
            ->assertSee('Mapa com 1 de 2 marcações, as que têm GPS', false)
            ->getContent();

        preg_match("/data-points='([^']*)'/", $html, $m);
        $points = json_decode(html_entity_decode($m[1]), true);
        $this->assertSame([['number' => 1, 'lat' => -22.9068, 'lon' => -43.1729, 'severity' => 3, 'label' => 'Iluminação e visibilidade']], $points);
    }

    public function test_visitors_see_points_rounded_to_about_100_meters(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'latitude' => -22.9068, 'longitude' => -43.1729, 'reference' => 'nº 10']);
        $audit->finish();

        $html = $this->get(route('audits.report', $audit))->assertOk()
            ->assertDontSee('-22.9068')->assertDontSee('-22.90680')
            ->assertSee('coordenadas aproximadas -22.907, -43.173')
            ->getContent();
        preg_match("/data-points='([^']*)'/", $html, $m);
        $this->assertSame(-22.907, json_decode(html_entity_decode($m[1]), true)[0]['lat']);
    }

    public function test_no_map_without_gps_points(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'help', 'severity' => 1, 'reference' => 'sem comércio']);
        $audit->finish();

        $this->get(route('audits.report', $audit))->assertOk()
            ->assertDontSee('id="map"', false)
            ->assertDontSee('leaflet.js');
    }
}
