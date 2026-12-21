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

        // Lighting would be 5.5, but a place people avoid keeps it at 4.
        $this->assertSame([4.0, 8.0], array_column($score->criteria, 'score'));
        $this->assertSame([2, 1], array_column($score->criteria, 'problems'));
        $this->assertSame(6.0, $score->overall);
    }

    public function test_without_avoided_places_the_average_rounds_to_one_decimal(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 2, 'reference' => 'nº 1']);
        $audit->addPoint(['category' => 'lighting', 'severity' => 1, 'reference' => 'nº 2']);
        $audit->addPoint(['category' => 'maintenance', 'severity' => 1, 'reference' => 'nº 3']);

        $score = Score::of($audit->load('points'), $this->checklist);

        $this->assertSame([7.0, 9.0], array_column($score->criteria, 'score'));
        $this->assertSame(8.0, $score->overall);
    }

    public function test_the_groups_answer_limits_its_criterion(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->finish(['lighting' => 2, 'maintenance' => 1]);
        $score = Score::of($audit->load('points'), $this->checklist);
        $this->assertSame([7.0, 10.0], array_column($score->criteria, 'score'));
        $this->assertSame([true, false], array_column($score->criteria, 'limited'));
        $this->assertSame(8.5, $score->overall);
        $this->assertSame('lighting', $score->worst()['id']);

        [$dark] = Audit::start(AuditModelTest::attributes());
        $dark->finish(['lighting' => 3, 'maintenance' => 1]);
        $score = Score::of($dark->load('points'), $this->checklist);
        // 4 and 10 average to 7, but "Escuro" keeps the street at 6 at most.
        $this->assertSame([4.0, 10.0], array_column($score->criteria, 'score'));
        $this->assertSame(6.0, $score->overall);
        $this->assertNotSame('Nenhum problema no caminho.', $score->verdict());
    }

    public function test_dont_know_limits_nothing(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->finish(['lighting' => 0, 'maintenance' => 0]);
        $score = Score::of($audit->load('points'), $this->checklist);

        $this->assertNull($audit->rating('lighting'));
        $this->assertSame(10.0, $score->overall);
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

    public function test_verdict_never_calls_an_avoided_place_a_minor_problem(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'nº 1']);

        $score = Score::of($audit->load('points'), $this->checklist);

        // 4 and 10 average to 7; a place people avoid keeps the street at 6 at most.
        $this->assertSame(6.0, $score->overall);
        $this->assertSame('1 lugar marcado como "Evito passar". Comece os pedidos por ele.', $score->verdict());
        $this->assertSame('lighting', $score->worst()['id']);
    }

    public function test_verdict_without_problems_or_without_avoided_places(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $empty = Score::of($audit->load('points'), $this->checklist);
        $this->assertSame('Nenhum problema no caminho.', $empty->verdict());
        $this->assertNull($empty->worst());

        $audit->addPoint(['category' => 'maintenance', 'severity' => 1, 'reference' => 'nº 2']);
        $minor = Score::of($audit->load('points'), $this->checklist);
        $this->assertSame('Poucos problemas no caminho.', $minor->verdict());
    }

    public function test_scores_are_written_the_brazilian_way(): void
    {
        $this->assertSame('9,5', Score::format(9.5));
        $this->assertSame('10', Score::format(10.0));
        $this->assertSame('0', Score::format(0.0));
        $this->assertSame('-1,5', Score::format(-1.5));
    }
}
