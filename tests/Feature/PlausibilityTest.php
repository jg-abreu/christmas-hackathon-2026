<?php

namespace Tests\Feature;

use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class PlausibilityTest extends TestCase
{
    use RefreshDatabase;

    private function open(): array
    {
        return Audit::start(AuditModelTest::attributes());
    }

    private function postPoint(Audit $audit, string $key, array $point)
    {
        return $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.points.store', $audit), $point + ['category' => 'lighting', 'severity' => 2]);
    }

    public function test_walk_date_must_be_within_the_last_30_days_or_the_next_two_weeks(): void
    {
        // Tests run on 2026-12-19 (see TestCase).
        $form = fn (string $when) => ['walked_at' => $when] + AuditModelTest::attributes();

        $this->post('/audits', $form('2026-11-18T20:00'))
            ->assertSessionHasErrors(['walked_at' => 'Registre caminhadas dos últimos 30 dias.']);
        $this->post('/audits', $form('2027-01-03T20:00'))
            ->assertSessionHasErrors(['walked_at' => 'Marque caminhadas para as próximas duas semanas, no máximo.']);
        $this->post('/audits', $form('2026-11-19T08:00'))->assertSessionHasNoErrors();
        $this->post('/audits', $form('2027-01-02T23:00'))->assertSessionHasNoErrors();
        $this->assertSame(2, Audit::count());
    }

    public function test_at_most_100_points_per_audit(): void
    {
        [$audit, $key] = $this->open();
        foreach (range(1, Audit::MAX_POINTS) as $i) {
            $audit->addPoint(['category' => 'lighting', 'severity' => 1, 'reference' => "nº $i"]);
        }

        $this->postPoint($audit, $key, ['reference' => 'mais um'])->assertSessionHasErrors('limit');
        $this->assertSame(Audit::MAX_POINTS, $audit->points()->count());
        $this->get(route('audits.show', $audit))->assertOk();

        $this->expectException(LogicException::class);
        $audit->addPoint(['category' => 'lighting', 'severity' => 1, 'reference' => 'direto no modelo']);
    }

    public function test_gps_points_stay_within_2_km_of_each_other(): void
    {
        [$audit, $key] = $this->open();
        $this->postPoint($audit, $key, ['latitude' => -22.9000, 'longitude' => -43.2000])->assertSessionHasNoErrors();
        // About 1.1 km away: fine.
        $this->postPoint($audit, $key, ['latitude' => -22.9100, 'longitude' => -43.2000])->assertSessionHasNoErrors();
        // About 2.2 km from the first: rejected.
        $this->postPoint($audit, $key, ['latitude' => -22.9200, 'longitude' => -43.2000])
            ->assertSessionHasErrors('latitude');
        // A typed reference has no position, so it's always accepted.
        $this->postPoint($audit, $key, ['reference' => 'outro trecho'])->assertSessionHasNoErrors();

        $this->assertSame(3, $audit->points()->count());
    }
}
