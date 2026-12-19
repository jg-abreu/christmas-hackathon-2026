<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Support\Demo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_is_off_by_default(): void
    {
        $this->artisan('demo:load')->assertSuccessful();

        $this->assertSame(0, Audit::count());
        $this->get('/demo')->assertNotFound();
        $this->get('/')->assertDontSee('Ver um exemplo');
    }

    public function test_loads_an_audit_and_a_reaudit_and_links_from_home(): void
    {
        config(['app.demo' => true]);

        $this->artisan('demo:load')->assertSuccessful();

        $this->assertSame(2, Audit::where('is_demo', true)->count());
        $entry = Demo::entry();
        $this->assertTrue($entry->isFinished());
        $this->assertTrue($entry->previous->isFinished());
        $this->assertTrue($entry->points->every(fn ($p) => ! $p->hasCoordinates()));

        $this->get('/')->assertSee('Ver um exemplo (dados fictícios)');
        $this->get('/demo')->assertRedirect(route('audits.report', $entry));
        $this->get(route('audits.report', $entry))
            ->assertOk()
            ->assertSee('Exemplo com dados fictícios')
            ->assertSee('Antes e depois');
        $this->get(route('audits.show', $entry->previous))
            ->assertOk()
            ->assertSee('Exemplo com dados fictícios')
            ->assertDontSee('Refazer esta auditoria');
    }

    public function test_loading_again_replaces_the_old_demo_and_keeps_real_audits(): void
    {
        config(['app.demo' => true]);
        [$real] = Audit::start(AuditModelTest::attributes());
        Demo::load();
        $old = Demo::entry();

        Demo::load();

        $this->assertSame(2, Audit::where('is_demo', true)->count());
        $this->assertNull(Audit::find($old->id));
        $this->assertNotNull(Audit::find($real->id));
    }

    public function test_demo_cannot_be_redone(): void
    {
        config(['app.demo' => true]);
        $entry = Demo::load();

        $this->get('/audits/new?previous='.$entry->id)->assertRedirect(route('audits.show', $entry));
        $this->post('/audits', AuditModelTest::attributes() + ['previous_id' => $entry->id])
            ->assertSessionHasErrors('previous_id');
    }

    public function test_real_audits_show_no_demo_banner(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());

        $this->get(route('audits.show', $audit))->assertOk()->assertDontSee('Exemplo com dados fictícios');
    }
}
