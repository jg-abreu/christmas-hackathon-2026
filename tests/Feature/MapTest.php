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
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'latitude' => -22.9068, 'longitude' => -43.1729]);
        $audit->addPoint(['category' => 'help', 'severity' => 1, 'reference' => 'sem comércio']);
        $audit->finish();

        $html = $this->get(route('audits.report', $audit))->assertOk()
            ->assertSee('vendor/leaflet/leaflet.js')
            ->assertSee('Mapa com 1 ponto marcado por GPS', false)
            ->getContent();

        preg_match("/data-points='([^']*)'/", $html, $m);
        $points = json_decode(html_entity_decode($m[1]), true);
        $this->assertSame([['number' => 1, 'lat' => -22.9068, 'lon' => -43.1729, 'severity' => 3, 'label' => 'Iluminação e visibilidade']], $points);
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
