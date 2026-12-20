<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Reports\Score;
use App\Support\Checklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScoreTest extends TestCase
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

    public function test_nothing_marked_scores_10(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());

        $score = Score::of($audit->load('points'), $this->checklist);

        $this->assertSame(10.0, $score->overall);
        $this->assertSame([10.0, 10.0], array_column($score->criteria, 'score'));
    }

    public function test_each_problem_costs_points_by_severity(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'nº 1']);
        $audit->addPoint(['category' => 'lighting', 'severity' => 1, 'reference' => 'nº 2']);
        $audit->addPoint(['category' => 'maintenance', 'severity' => 2, 'reference' => 'nº 3']);

        $score = Score::of($audit->load('points'), $this->checklist);

        $this->assertSame([5.5, 8.0], array_column($score->criteria, 'score'));
        $this->assertSame([2, 1], array_column($score->criteria, 'problems'));
        // 6.75, rounded to one decimal.
        $this->assertSame(6.8, $score->overall);
    }

    public function test_criterion_never_goes_below_zero(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        foreach (range(1, 4) as $i) {
            $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => "nº $i"]);
        }

        $score = Score::of($audit->load('points'), $this->checklist);

        $this->assertSame(0.0, $score->criteria[0]['score']);
        $this->assertSame(5.0, $score->overall);
    }

    public function test_scores_are_written_the_brazilian_way(): void
    {
        $this->assertSame('9,5', Score::format(9.5));
        $this->assertSame('10', Score::format(10.0));
        $this->assertSame('0', Score::format(0.0));
        $this->assertSame('-1,5', Score::format(-1.5));
    }
}
