<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Reports\Confirmation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private function audit(array $points, array $attributes = [], bool $finish = true, bool $publish = false): Audit
    {
        [$audit] = Audit::start($attributes + AuditModelTest::attributes());
        foreach ($points as $p) {
            $audit->addPoint($p + ['severity' => 2]);
        }
        if ($finish) {
            $audit->finish();
        }
        if ($publish) {
            $audit->publish();
        }

        return $audit->load('points');
    }

    private function gps(string $category, float $lat, float $lon = -43.2): array
    {
        return ['category' => $category, 'latitude' => $lat, 'longitude' => $lon];
    }

    public function test_reaudit_confirms_the_same_problem_in_both_directions(): void
    {
        $first = $this->audit([$this->gps('lighting', -22.9), ['category' => 'maintenance', 'reference' => 'Calçada do nº 50']]);
        $second = $this->audit([$this->gps('lighting', -22.90030), ['category' => 'maintenance', 'reference' => 'calçada do nº 50']],
            ['previous_id' => $first->id]);

        // About 33 m apart, same category: confirmed. Same reference: confirmed.
        $this->assertSame(2, Confirmation::of($second)->count());
        $this->assertSame(2, Confirmation::of($first)->count());
    }

    public function test_farther_than_50_m_or_another_category_is_not_confirmed(): void
    {
        $first = $this->audit([$this->gps('lighting', -22.9)]);
        $far = $this->audit([$this->gps('lighting', -22.9006)], ['previous_id' => $first->id]);
        $other = $this->audit([$this->gps('visibility', -22.9)], ['previous_id' => $first->id]);

        $this->assertSame(0, Confirmation::of($far)->count());
        $this->assertSame(0, Confirmation::of($other)->count());
    }

    public function test_published_audit_nearby_confirms_but_a_private_one_does_not(): void
    {
        $audit = $this->audit([$this->gps('lighting', -22.9)]);
        $this->audit([$this->gps('lighting', -22.90020)]);

        $this->assertSame(0, Confirmation::of($audit)->count());

        $this->audit([$this->gps('lighting', -22.90020)], publish: true);
        $this->assertSame(1, Confirmation::of($audit)->count());
    }

    public function test_unfinished_audit_never_confirms(): void
    {
        $first = $this->audit([$this->gps('lighting', -22.9)]);
        $this->audit([$this->gps('lighting', -22.9)], ['previous_id' => $first->id], finish: false);

        $this->assertSame(0, Confirmation::of($first)->count());
    }

    public function test_report_shows_the_tags(): void
    {
        $first = $this->audit([$this->gps('lighting', -22.9), $this->gps('visibility', -22.9)]);
        $second = $this->audit([$this->gps('lighting', -22.9)], ['previous_id' => $first->id]);

        $this->get(route('audits.report', $first))->assertOk()
            ->assertSee('1 de 2 marcações confirmada por outra auditoria.')
            ->assertSee('class="tag confirmed"', false)->assertDontSee('não confirmada');
    }
}
