<?php

namespace Tests\Feature;

use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Open311Test extends TestCase
{
    use RefreshDatabase;

    /** Field names from https://wiki.open311.org/GeoReport_v2/ */
    private const REQUEST_FIELDS = ['service_request_id', 'status', 'status_notes', 'service_name', 'service_code',
        'description', 'agency_responsible', 'service_notice', 'requested_datetime', 'updated_datetime',
        'expected_datetime', 'address', 'address_id', 'zipcode', 'lat', 'long', 'media_url'];

    private const SERVICE_FIELDS = ['service_code', 'service_name', 'description', 'metadata', 'type', 'keywords', 'group'];

    private function audit(bool $published): Audit
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'latitude' => -22.906847, 'longitude' => -43.172897,
            'reference' => 'em frente ao nº 123', 'note' => 'observação que não deve sair']);
        $audit->addPoint(['category' => 'maintenance', 'severity' => 1, 'reference' => 'calçada do nº 50']);
        $audit->finish();
        if ($published) {
            $audit->publish();
        }

        return $audit;
    }

    public function test_services_come_from_the_checklist(): void
    {
        $services = $this->getJson('/open311/v2/services.json')->assertOk()->json();

        $this->assertCount(count(config('checklist.categories')), $services);
        foreach ($services as $service) {
            $this->assertSame(self::SERVICE_FIELDS, array_keys($service));
            $this->assertFalse($service['metadata']);
        }
        $this->assertContains('lighting', array_column($services, 'service_code'));
    }

    public function test_requests_list_only_published_audits(): void
    {
        $this->audit(published: false);
        $published = $this->audit(published: true);

        $requests = $this->getJson('/open311/v2/requests.json')->assertOk()->json();

        $this->assertCount(2, $requests);
        $this->assertEqualsCanonicalizing($published->points->pluck('id')->all(), array_column($requests, 'service_request_id'));
        foreach ($requests as $r) {
            $this->assertSame(self::REQUEST_FIELDS, array_keys($r));
            $this->assertSame('open', $r['status']);
            // A group walk shows only the day too: the hour tells when people walk there.
            $this->assertStringContainsString('T00:00:00', $r['requested_datetime']);
            $this->assertStringContainsString('T00:00:00', $r['updated_datetime']);
        }
    }

    public function test_coordinates_are_rounded_notes_left_out_and_the_reference_is_the_address(): void
    {
        $this->audit(published: true);

        $response = $this->get('/open311/v2/requests.json?service_code=lighting')->assertOk();
        $r = $response->json()[0];

        $this->assertSame(-22.907, $r['lat']);
        $this->assertSame(-43.173, $r['long']);
        $response->assertDontSee('observação que não deve sair');
        $this->assertStringStartsWith('em frente ao nº 123, ', $r['address']);
        $this->assertStringContainsString('evito passar', $r['description']);
        $this->assertStringContainsString('/report', $r['description']);
        $this->assertSame('Rioluz (iluminação pública)', $r['agency_responsible']);
    }

    public function test_requests_come_newest_first_in_pages(): void
    {
        $this->audit(published: true);
        $all = $this->getJson('/open311/v2/requests.json')->json();
        $first = $this->getJson('/open311/v2/requests.json?page_size=1')->json();
        $second = $this->getJson('/open311/v2/requests.json?page_size=1&page=2')->json();

        $this->assertCount(1, $first);
        $this->assertSame($all[0]['service_request_id'], $first[0]['service_request_id']);
        $this->assertSame($all[1]['service_request_id'], $second[0]['service_request_id']);
    }

    public function test_point_without_gps_has_no_coordinates(): void
    {
        $this->audit(published: true);

        $r = $this->getJson('/open311/v2/requests.json?service_code=maintenance')->json()[0];

        $this->assertNull($r['lat']);
        $this->assertNull($r['long']);
    }

    public function test_single_request_and_404_for_unpublished(): void
    {
        $hidden = $this->audit(published: false)->points->first();
        $shown = $this->audit(published: true)->points->first();

        $this->getJson("/open311/v2/requests/{$shown->id}.json")->assertOk()
            ->assertJsonPath('0.service_request_id', $shown->id);
        $this->getJson("/open311/v2/requests/{$hidden->id}.json")->assertNotFound()
            ->assertJsonPath('0.code', 404);
    }

    public function test_filters_by_status_and_date(): void
    {
        $this->audit(published: true);

        $this->assertCount(0, $this->getJson('/open311/v2/requests.json?status=closed')->json());
        $this->assertCount(2, $this->getJson('/open311/v2/requests.json?status=open')->json());
        $this->assertCount(2, $this->getJson('/open311/v2/requests.json?start_date=2026-12-18T00:00:00-03:00')->json());
        $this->assertCount(0, $this->getJson('/open311/v2/requests.json?start_date=2026-12-19T00:00:00-03:00')->json());
        $this->getJson('/open311/v2/requests.json?end_date=nope')->assertStatus(400)->assertJsonPath('0.code', 400);
    }
}
