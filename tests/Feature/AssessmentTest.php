<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Reports\Assessment;
use App\Support\Checklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentTest extends TestCase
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

    private function statuses(Audit $audit): array
    {
        return array_column(Assessment::of($audit->load('points'), $this->checklist)->criteria, 'status');
    }

    public function test_nothing_marked_is_good(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());

        $this->assertSame([Assessment::GOOD, Assessment::GOOD], $this->statuses($audit));
        $this->assertSame('Nenhum problema no caminho.', Assessment::of($audit, $this->checklist)->verdict());
    }

    public function test_any_mark_needs_attention_and_an_avoided_place_is_critical(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'nº 1']);
        $audit->addPoint(['category' => 'lighting', 'severity' => 1, 'reference' => 'nº 2']);
        $audit->addPoint(['category' => 'maintenance', 'severity' => 1, 'reference' => 'nº 3']);

        $assessment = Assessment::of($audit->load('points'), $this->checklist);

        $this->assertSame([Assessment::CRITICAL, Assessment::ATTENTION], array_column($assessment->criteria, 'status'));
        $this->assertSame([2, 1], array_column($assessment->criteria, 'problems'));
        $this->assertSame('1 lugar marcado como "Evito passar". Ele já está nos pedidos à prefeitura.', $assessment->verdict());
    }

    public function test_the_groups_answer_sets_the_status_even_without_marks(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->finish(['lighting' => 3, 'maintenance' => 2]);
        $assessment = Assessment::of($audit->load('points'), $this->checklist);

        $this->assertSame([Assessment::CRITICAL, Assessment::ATTENTION], array_column($assessment->criteria, 'status'));
        $this->assertSame('1 item crítico. Ele já está nos pedidos à prefeitura.', $assessment->verdict());
    }

    public function test_marks_set_the_status_of_a_marked_item_whatever_the_answer(): void
    {
        // Older audits asked about every item, so a marked one can carry an answer too.
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 1, 'reference' => 'nº 1']);
        $audit->finish(['lighting' => 3, 'maintenance' => 1]);

        $this->assertSame([Assessment::ATTENTION, Assessment::GOOD], $this->statuses($audit));
    }

    public function test_a_good_answer_does_not_hide_a_mark(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'maintenance', 'severity' => 2, 'reference' => 'nº 1']);
        $audit->finish(['lighting' => 1, 'maintenance' => 1]);
        $assessment = Assessment::of($audit->load('points'), $this->checklist);

        $this->assertSame([Assessment::GOOD, Assessment::ATTENTION], array_column($assessment->criteria, 'status'));
        $this->assertSame('Há pontos de atenção, nada crítico.', $assessment->verdict());
    }

    public function test_dont_know_without_marks_is_not_evaluated(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'maintenance', 'severity' => 1, 'reference' => 'nº 1']);
        $audit->finish(['lighting' => 0, 'maintenance' => 0]);
        $assessment = Assessment::of($audit->load('points'), $this->checklist);

        $this->assertSame([Assessment::UNKNOWN, Assessment::ATTENTION], array_column($assessment->criteria, 'status'));
        $this->assertSame(1, $assessment->count(Assessment::UNKNOWN));
    }

    public function test_nothing_evaluated_says_so(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->finish(['lighting' => 0, 'maintenance' => 0]);

        $this->assertSame('Nenhum item avaliado.', Assessment::of($audit->load('points'), $this->checklist)->verdict());
    }

    public function test_counts_are_worded_in_portuguese(): void
    {
        $this->assertSame('itens críticos', Assessment::countLabel(Assessment::CRITICAL, 2));
        $this->assertSame('item bom', Assessment::countLabel(Assessment::GOOD, 1));
        $this->assertSame('itens em atenção', Assessment::countLabel(Assessment::ATTENTION, 0));
    }
}
