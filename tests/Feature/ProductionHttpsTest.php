<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionHttpsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The request below comes in over plain HTTP, like it does on HostGator.
        $this->app['env'] = 'production';
        (new AppServiceProvider($this->app))->boot();
    }

    public function test_links_use_https_in_production(): void
    {
        $this->get('http://localhost/audits/new')
            ->assertOk()
            ->assertSee('https://localhost/css/app.css', false)
            ->assertDontSee('http://localhost/', false);
    }

    public function test_edit_cookie_is_secure_in_production(): void
    {
        // CSRF is only skipped in the testing environment, and this test runs as production.
        $response = $this->withoutMiddleware(PreventRequestForgery::class)->post('http://localhost/audits', [
            'walk_type' => 'group',
            'area_name' => 'Rua de Teste (dados fictícios)', 'neighborhood' => 'Tijuca',
            'walked_at' => '2026-12-18T20:00',
            'participants' => 4,
        ]);

        $audit = Audit::sole();
        $this->assertTrue($response->getCookie('edit_'.$audit->id)->isSecure());
        $this->assertStringStartsWith('https://', $response->headers->get('Location'));
    }
}
