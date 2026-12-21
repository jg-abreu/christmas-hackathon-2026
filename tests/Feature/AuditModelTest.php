<?php

namespace Tests\Feature;

use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_point_needs_coordinates_or_reference(): void
    {
        [$audit] = Audit::start(self::attributes());

        $byGps = $audit->addPoint(['category' => 'lighting', 'severity' => 2, 'latitude' => -22.9, 'longitude' => -43.2]);
        $byReference = $audit->addPoint(['category' => 'lighting', 'severity' => 2, 'latitude' => -22.9, 'reference' => 'nº 120']);

        $this->assertTrue($byGps->hasCoordinates());
        $this->assertFalse($byReference->hasCoordinates());
        $this->assertNull($byReference->latitude);

        $this->expectException(LogicException::class);
        $audit->addPoint(['category' => 'lighting', 'severity' => 2, 'reference' => ' ']);
    }

    public function test_severity_must_be_one_to_three(): void
    {
        [$audit] = Audit::start(self::attributes());

        $this->expectException(LogicException::class);
        $audit->addPoint(['category' => 'lighting', 'severity' => 4, 'reference' => 'nº 120']);
    }

    public function test_finished_audit_is_closed_for_changes(): void
    {
        [$audit] = Audit::start(self::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'nº 120']);
        $audit->finish();

        $this->expectException(LogicException::class);
        $audit->addPoint(['category' => 'lighting', 'severity' => 1, 'reference' => 'nº 10']);
    }

    public function test_only_finished_audits_can_be_published(): void
    {
        [$audit] = Audit::start(self::attributes());

        try {
            $audit->publish();
            $this->fail('Published an open audit');
        } catch (LogicException) {
        }
        $audit->finish();
        $audit->publish();

        $this->assertTrue($audit->fresh()->isPublished());
    }

    public function test_route_walk_counts_one_person(): void
    {
        [$audit] = Audit::start(['walk_type' => Audit::ROUTE, 'participants' => 5] + self::attributes());

        $this->assertSame(1, $audit->fresh()->participants);
    }

    public static function attributes(): array
    {
        return ['area_name' => 'Rua de Teste (fictícia)', 'neighborhood' => 'Bairro de Teste (fictício)', 'walked_at' => '2026-12-18 20:00',
            'walk_type' => Audit::GROUP, 'participants' => 3];
    }
}
