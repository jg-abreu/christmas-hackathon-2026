<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Tests\TestCase;

class AbuseTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TrustProxies::flushState();
        parent::tearDown();
    }

    private function newAudit(): array
    {
        return AuditModelTest::attributes() + ['walked_at' => '2026-12-19T20:00'];
    }

    public function test_bot_filling_the_hidden_field_creates_nothing(): void
    {
        $this->post('/audits', $this->newAudit() + ['website' => 'http://spam.example'])
            ->assertRedirect(route('home'));

        $this->assertSame(0, Audit::count());
    }

    public function test_bot_filling_the_hidden_field_adds_no_point(): void
    {
        [$audit, $key] = Audit::start(AuditModelTest::attributes());

        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.points.store', $audit), [
                'category' => 'lighting', 'severity' => 2, 'reference' => 'nº 1', 'website' => 'x',
            ])->assertRedirect(route('home'));

        $this->assertSame(0, $audit->points()->count());
    }

    public function test_forms_have_the_hidden_field(): void
    {
        $this->get('/audits/new')->assertOk()->assertSee('name="website"', false);
    }

    public function test_too_many_audits_from_one_visitor_get_a_friendly_429(): void
    {
        config(['app.limits.audits_per_hour' => 2]);

        $this->post('/audits', $this->newAudit())->assertRedirect();
        $this->post('/audits', $this->newAudit())->assertRedirect();
        $this->post('/audits', $this->newAudit())
            ->assertStatus(429)
            ->assertSee('Muitos envios seguidos');

        $this->assertSame(2, Audit::count());
        // Another connection still gets through.
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->post('/audits', $this->newAudit())->assertRedirect();
    }

    public function test_forwarded_ip_counts_only_from_a_trusted_proxy(): void
    {
        config(['app.limits.audits_per_hour' => 1, 'app.trusted_proxies' => ['203.0.113.1']]);
        (new AppServiceProvider($this->app))->boot();
        $via = fn (string $proxy, string $client) => $this
            ->withServerVariables(['REMOTE_ADDR' => $proxy])
            ->withHeader('X-Forwarded-For', $client);

        // Two visitors behind the trusted proxy are counted apart.
        $via('203.0.113.1', '198.51.100.1')->post('/audits', $this->newAudit())->assertRedirect();
        $via('203.0.113.1', '198.51.100.2')->post('/audits', $this->newAudit())->assertRedirect();
        $via('203.0.113.1', '198.51.100.2')->post('/audits', $this->newAudit())->assertStatus(429);

        // Anyone else can't dodge the limit by making up the header.
        $via('192.0.2.9', '198.51.100.3')->post('/audits', $this->newAudit())->assertRedirect();
        $via('192.0.2.9', '198.51.100.4')->post('/audits', $this->newAudit())->assertStatus(429);
    }

    public function test_audits_never_store_the_ip(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.99'])->post('/audits', $this->newAudit());

        $this->assertStringNotContainsString('198.51.100.99', json_encode(Audit::sole()->getAttributes()));
    }
}
