<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Reports\Comparison;
use App\Support\Checklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComparisonTest extends TestCase
{
    use RefreshDatabase;

    private Checklist $checklist;

    protected function setUp(): void
    {
        parent::setUp();
        $this->checklist = new Checklist(
            ['lighting' => ['name' => 'Iluminação pública', 'channel' => '1746'],
                'works' => ['name' => 'Conservação', 'channel' => '1746']],
            ['lighting' => ['name' => 'Iluminação', 'question' => '?', 'body' => 'lighting'],
                'maintenance' => ['name' => 'Conservação', 'question' => '?', 'body' => 'works']],
        );
    }

    public function test_status_before_and_after_per_criterion(): void
    {
        [$before] = Audit::start(AuditModelTest::attributes());
        $before->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'poste nº 10']);
        $before->addPoint(['category' => 'maintenance', 'severity' => 2, 'reference' => 'calçada nº 20']);
        $before->finish();
        [$after] = Audit::start(AuditModelTest::attributes() + ['previous_id' => $before->id]);
        $after->addPoint(['category' => 'maintenance', 'severity' => 1, 'reference' => 'calçada nº 20']);

        $c = Comparison::of($after->load('points'), $before->load('points'), $this->checklist);

        $this->assertSame(['critical', 'attention'], array_column($c->criteria, 'before'));
        $this->assertSame(['good', 'attention'], array_column($c->criteria, 'after'));
        $this->assertSame([1, 0], array_column($c->criteria, 'change'));
        $this->assertSame([1, 1], array_column($c->criteria, 'problemsBefore'));
        $this->assertSame([0, 1], array_column($c->criteria, 'problemsAfter'));
        $this->assertSame(1, $c->improved());
        $this->assertSame(0, $c->worsened());
        $this->assertSame(1, $c->seenAgain);
        $this->assertSame(['poste nº 10'], $c->notFoundAgain->pluck('reference')->all());
    }

    public function test_point_nearby_in_the_same_category_counts_as_seen_again(): void
    {
        [$before] = Audit::start(AuditModelTest::attributes());
        $before->addPoint(['category' => 'lighting', 'severity' => 2, 'latitude' => -22.9000, 'longitude' => -43.2000]);
        $before->addPoint(['category' => 'lighting', 'severity' => 2, 'latitude' => -22.9100, 'longitude' => -43.2000]);
        $before->finish();
        [$after] = Audit::start(AuditModelTest::attributes());
        // About 20 m from the first point; the second one is more than a kilometer away.
        $after->addPoint(['category' => 'lighting', 'severity' => 2, 'latitude' => -22.90018, 'longitude' => -43.2000]);
        // Same place as the second, but another category.
        $after->addPoint(['category' => 'maintenance', 'severity' => 2, 'latitude' => -22.9100, 'longitude' => -43.2000]);

        $c = Comparison::of($after->load('points'), $before->load('points'), $this->checklist);

        $this->assertSame(1, $c->seenAgain);
        $this->assertEqualsWithDelta(-22.91, $c->notFoundAgain->first()->latitude, 0.0001);
    }

    public function test_reference_match_ignores_case_and_spacing(): void
    {
        [$before] = Audit::start(AuditModelTest::attributes());
        $before->addPoint(['category' => 'lighting', 'severity' => 1, 'reference' => 'Esquina com a  Rua B']);
        $before->finish();
        [$after] = Audit::start(AuditModelTest::attributes());
        $after->addPoint(['category' => 'lighting', 'severity' => 1, 'reference' => ' esquina com a rua b ']);

        $c = Comparison::of($after->load('points'), $before->load('points'), $this->checklist);

        $this->assertTrue($c->notFoundAgain->isEmpty());
    }

    public function test_meters(): void
    {
        $this->assertEqualsWithDelta(111195, \App\Support\Geo::meters(0, 0, 1, 0), 1);
    }
}
