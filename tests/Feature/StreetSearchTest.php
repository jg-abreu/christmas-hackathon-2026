<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use App\Support\StreetSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StreetSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private static function street(string $name, ?string $district, string $city = 'Rio de Janeiro', string $key = 'highway'): array
    {
        return ['type' => 'Feature', 'properties' => array_filter([
            'name' => $name, 'district' => $district, 'city' => $city, 'state' => 'Rio de Janeiro',
            'country' => 'Brasil', 'osm_key' => $key, 'osm_value' => 'residential',
        ]), 'geometry' => ['type' => 'Point', 'coordinates' => [-43.18, -22.95]]];
    }

    private function fakePhoton(array $features): void
    {
        Http::fake(['photon.komoot.io/*' => Http::response(['type' => 'FeatureCollection', 'features' => $features])]);
    }

    public function test_it_suggests_streets_with_their_neighbourhood(): void
    {
        $this->fakePhoton([
            self::street('Rua Voluntários da Pátria', 'Botafogo'),
            self::street('Rua Voluntários da Pátria', 'Botafogo'), // the same street split in two OSM ways
            self::street('Rua Voluntários da Pátria', null),
        ]);

        $this->getJson('/streets?q=volunt')
            ->assertOk()
            ->assertExactJson(['streets' => [
                ['name' => 'Rua Voluntários da Pátria', 'district' => 'Botafogo', 'label' => 'Rua Voluntários da Pátria, Botafogo'],
                ['name' => 'Rua Voluntários da Pátria', 'district' => null, 'label' => 'Rua Voluntários da Pátria'],
            ]]);
    }

    public function test_the_search_is_limited_to_rio_streets(): void
    {
        $this->fakePhoton([
            self::street('Rua da Conceição', 'Centro', 'Niterói'),
            self::street('Estação Central', 'Centro', key: 'railway'),
            self::street('Rua da Conceição', 'Centro'),
        ]);

        $this->getJson('/streets?q=conceicao')->assertJsonPath('streets.*.label', ['Rua da Conceição, Centro']);

        Http::assertSent(fn (Request $request) => $request['bbox'] === config('services.photon.bbox')
            && $request['layer'] === 'street'
            && $request['q'] === 'conceicao');
    }

    public function test_short_queries_never_reach_photon(): void
    {
        Http::fake();

        $this->getJson('/streets?q=ru')->assertExactJson(['streets' => []]);
        $this->getJson('/streets')->assertExactJson(['streets' => []]);

        Http::assertNothingSent();
    }

    public function test_the_same_search_is_answered_from_the_cache(): void
    {
        $this->fakePhoton([self::street('Rua Bela', 'São Cristóvão')]);

        $this->getJson('/streets?q=Rua Bela')->assertJsonCount(1, 'streets');
        $this->getJson('/streets?q=rua   bela')->assertJsonCount(1, 'streets');

        Http::assertSentCount(1);
    }

    public function test_the_visitor_ip_is_not_passed_on(): void
    {
        $this->fakePhoton([]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->getJson('/streets?q=copacabana');

        Http::assertSent(fn (Request $request) => ! $request->hasHeader('X-Forwarded-For')
            && ! str_contains(json_encode($request->headers()), '203.0.113.7')
            && str_starts_with($request->header('User-Agent')[0], 'AuditoriaNoturna/'));
    }

    public function test_photon_failing_leaves_the_field_as_free_text(): void
    {
        Http::fake(['photon.komoot.io/*' => Http::sequence()
            ->push('oops', 503)
            ->push(['features' => [self::street('Rua Bela', 'São Cristóvão')]])]);

        $this->getJson('/streets?q=rua bela')->assertOk()->assertExactJson(['streets' => []]);
        // The empty answer isn't cached: after the pause, the same search works.
        $this->travel(StreetSearch::PAUSE_SECONDS + 1)->seconds();
        $this->getJson('/streets?q=rua bela')->assertJsonCount(1, 'streets');
    }

    public function test_a_timeout_also_returns_no_suggestions(): void
    {
        Http::fake(fn () => throw new ConnectionException('Could not resolve host: photon.komoot.io'));

        $this->getJson('/streets?q=rua bela')->assertOk()->assertExactJson(['streets' => []]);
    }

    public function test_after_a_failure_photon_is_left_alone_for_a_minute(): void
    {
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            throw new ConnectionException('Could not resolve host: photon.komoot.io');
        });

        $this->getJson('/streets?q=rua be');
        $this->getJson('/streets?q=rua bel');
        $this->getJson('/streets?q=rua bela')->assertExactJson(['streets' => []]);

        $this->assertSame(1, $calls);
    }

    public function test_dns_and_connection_have_a_short_timeout(): void
    {
        $options = null;
        Http::fake(function ($request, array $requestOptions) use (&$options) {
            $options = $requestOptions;

            return Http::response(['features' => []]);
        });

        $this->getJson('/streets?q=copacabana');

        $this->assertSame(2, $options['connect_timeout']);
        $this->assertSame(3, $options['timeout']);
    }

    public function test_searches_are_rate_limited_per_visitor(): void
    {
        config(['app.limits.street_searches_per_minute' => 2]);
        $this->fakePhoton([]);

        $this->getJson('/streets?q=rua um')->assertOk();
        $this->getJson('/streets?q=rua dois')->assertOk();
        $this->getJson('/streets?q=rua tres')->assertStatus(429)->assertExactJson(['streets' => []]);
    }

    public function test_the_area_field_still_works_as_plain_text(): void
    {
        $this->get('/audits/new')
            ->assertOk()
            ->assertSee('data-streets-url="'.route('streets.index').'"', false)
            ->assertSee('<input type="text" name="area_name"', false)
            ->assertSee('js/streets.js', false);
    }
}
