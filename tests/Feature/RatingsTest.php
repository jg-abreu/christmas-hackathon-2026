<?php

namespace Tests\Feature;

use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, int> the same answer for every checklist item */
    public static function all(int $value): array
    {
        return array_fill_keys(array_keys(config('checklist.categories')), $value);
    }

    /** @return array{0: Audit, 1: string} */
    private function audit(): array
    {
        return Audit::start(AuditModelTest::attributes());
    }

    public function test_every_category_has_a_question_and_three_answers(): void
    {
        foreach (config('checklist.categories') as $id => $category) {
            $this->assertNotEmpty($category['rating']['question'] ?? null, $id);
            $this->assertSame([1, 2, 3], array_keys($category['rating']['answers']), $id);
        }
    }

    public function test_the_finish_page_asks_about_every_item(): void
    {
        [$audit, $key] = $this->audit();

        $page = $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.finish.confirm', $audit))->assertOk();
        foreach (config('checklist.categories') as $id => $category) {
            $page->assertSee('name="ratings['.$id.']"', false)->assertSee($category['rating']['question']);
        }
    }

    public function test_the_finish_page_skips_items_already_marked(): void
    {
        [$audit, $key] = $this->audit();
        $audit->addPoint(['category' => 'lighting', 'severity' => 2, 'reference' => 'nº 1']);

        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.finish.confirm', $audit))->assertOk()
            ->assertDontSee('name="ratings[lighting]"', false)
            ->assertSee('name="ratings[people]"', false)
            ->assertSee('Os itens que você marcou já estão avaliados.');

        $answers = self::all(1);
        unset($answers['lighting']);
        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.finish', $audit), ['ratings' => $answers + ['lighting' => 3]])
            ->assertRedirect(route('audits.report', $audit));

        $audit->refresh();
        $this->assertTrue($audit->isFinished());
        // An answer sent for a marked item is ignored: the marks already say how it was.
        $this->assertNull($audit->rating('lighting'));
        $this->assertSame(1, $audit->rating('people'));
    }

    public function test_with_every_item_marked_there_is_nothing_to_ask(): void
    {
        [$audit, $key] = $this->audit();
        foreach (array_keys(config('checklist.categories')) as $i => $id) {
            $audit->addPoint(['category' => $id, 'severity' => 1, 'reference' => "nº $i"]);
        }

        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.finish.confirm', $audit))->assertOk()
            ->assertDontSee('name="ratings[', false)
            ->assertSee('não há nada a perguntar');
        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.finish', $audit))
            ->assertRedirect(route('audits.report', $audit));
        $this->assertTrue($audit->fresh()->isFinished());
    }

    public function test_finishing_needs_an_answer_for_every_item(): void
    {
        [$audit, $key] = $this->audit();
        $answers = self::all(1);
        unset($answers['people']);

        $this->withCookie('edit_'.$audit->id, $key)
            ->from(route('audits.finish.confirm', $audit))
            ->post(route('audits.finish', $audit), ['ratings' => $answers])
            ->assertRedirect(route('audits.finish.confirm', $audit))
            ->assertSessionHasErrors(['ratings.people' => 'Responda: Tinha gente por perto?']);
        $this->assertFalse($audit->fresh()->isFinished());

        $answers['people'] = 4;
        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.finish', $audit), ['ratings' => $answers])
            ->assertSessionHasErrors('ratings.people');
        $this->assertFalse($audit->fresh()->isFinished());
    }

    public function test_answers_are_saved_and_shown_in_the_report(): void
    {
        [$audit, $key] = $this->audit();
        $answers = ['lighting' => 3] + self::all(1);

        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.finish', $audit), ['ratings' => $answers])
            ->assertRedirect(route('audits.report', $audit));

        $audit->refresh();
        $this->assertTrue($audit->isFinished());
        $this->assertSame(3, $audit->rating('lighting'));
        $this->assertSame(1, $audit->rating('people'));

        $this->get(route('audits.report', $audit))->assertOk()
            ->assertSeeInOrder(['Iluminação e visibilidade', 'O grupo achou:', 'Escuro'])
            ->assertSee('Movimentado')
            ->assertSee('Crítico');
    }

    public function test_dont_know_is_an_answer(): void
    {
        [$audit, $key] = $this->audit();

        $this->withCookie('edit_'.$audit->id, $key)->get(route('audits.finish.confirm', $audit))->assertSee('Não sei dizer');
        $this->withCookie('edit_'.$audit->id, $key)
            ->post(route('audits.finish', $audit), ['ratings' => ['lighting' => 0] + self::all(1)])
            ->assertRedirect(route('audits.report', $audit));
        $this->assertNull($audit->fresh()->rating('lighting'));
    }

    public function test_the_re_audit_compares_what_the_group_felt(): void
    {
        [$first] = $this->audit();
        $first->finish(['lighting' => 3] + self::all(2));
        [$second] = Audit::start(['previous_id' => $first->id] + AuditModelTest::attributes());
        $second->finish(['lighting' => 1] + self::all(2));

        $this->get(route('audits.report', $second))->assertOk()
            ->assertSee('O grupo achou')
            ->assertSee('Escuro → Bem iluminado');
    }

    public function test_audits_finished_before_the_question_still_have_a_report(): void
    {
        [$audit] = $this->audit();
        $audit->finish();

        $this->assertNull($audit->fresh()->rating('lighting'));
        $this->get(route('audits.report', $audit))->assertOk()->assertDontSee('O grupo achou');
    }
}
