<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Reports\WeeklyReport;
use App\Support\Checklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WeeklyReportTest extends TestCase
{
    use RefreshDatabase;

    private function audit(array $points, array $attributes, ?string $publishedAt = '2026-12-16 10:00', array $ratings = []): Audit
    {
        [$audit] = Audit::start($attributes + AuditModelTest::attributes());
        foreach ($points as $p) {
            $audit->addPoint($p + ['severity' => 2, 'reference' => 'Esquina da praça']);
        }
        $audit->finish($ratings ?: null);
        if ($publishedAt !== null) {
            Carbon::setTestNow($publishedAt);
            $audit->publish();
            Carbon::setTestNow('2026-12-19 12:00');
        }

        return $audit;
    }

    private function report(string $week = '2026-51'): WeeklyReport
    {
        return WeeklyReport::build($week, app(Checklist::class));
    }

    public function test_week_keys_run_monday_to_sunday(): void
    {
        $this->assertSame('2026-12-14', WeeklyReport::startOf('2026-51')->toDateString());
        $this->assertSame('2026-51', WeeklyReport::lastKey(Carbon::parse('2026-12-21 09:00')->toImmutable()));
        $this->assertNull(WeeklyReport::startOf('2026-60'));
    }

    public function test_open_problems_go_to_their_body_by_neighborhood(): void
    {
        $this->audit([['category' => 'lighting', 'reference' => 'Poste do nº 10', 'severity' => 3], ['category' => 'transport']],
            ['neighborhood' => 'Tijuca', 'walked_at' => '2026-12-15 20:00']);
        $this->audit([['category' => 'lighting']], ['neighborhood' => 'Méier', 'walked_at' => '2026-12-15 20:00'], publishedAt: null);

        $report = $this->report();
        $this->assertSame(1, $report->new->count());
        $this->assertSame(['lighting', 'transport'], array_keys($report->bodies));
        $this->assertSame('Tijuca', $report->bodies['lighting']['items'][0]['neighborhood']);
        $text = $report->text();
        $this->assertStringContainsString('Poste do nº 10', $text);
        $this->assertStringNotContainsString('Méier', $text);
    }

    public function test_audits_published_after_the_week_stay_out(): void
    {
        $this->audit([['category' => 'lighting']], ['neighborhood' => 'Tijuca'], publishedAt: '2026-12-21 08:00');

        $this->assertTrue($this->report()->isEmpty());
    }

    public function test_a_reaudit_lists_marks_not_found_again_and_keeps_old_ones_open(): void
    {
        $first = $this->audit([['category' => 'lighting', 'reference' => 'Poste do nº 10'], ['category' => 'transport', 'reference' => 'Ponto do nº 30']],
            ['neighborhood' => 'Tijuca', 'walked_at' => '2026-12-01 20:00'], '2026-12-02 10:00');
        $this->audit([['category' => 'lighting', 'reference' => 'Poste do nº 10']],
            ['neighborhood' => 'Tijuca', 'walked_at' => '2026-12-15 20:00', 'previous_id' => $first->id]);

        $report = $this->report();
        $this->assertCount(1, $report->cleared);
        $this->assertSame('Transporte', $report->cleared[0]['category']);
        // The week is still open on the frozen "now" (19/12), so days count to today, like the panel.
        $this->assertSame(18, $report->bodies['lighting']['items'][0]['days']);
        $this->assertFalse($report->bodies['lighting']['items'][0]['new']);
    }

    public function test_whole_stretch_answers_count_as_open_problems(): void
    {
        $this->audit([], ['neighborhood' => 'Tijuca', 'walked_at' => '2026-12-15 20:00'], ratings: ['lighting' => 3]);

        $item = $this->report()->bodies['lighting']['items'][0];
        $this->assertSame('no trecho todo', $item['place']);
        $this->assertNotNull($item['whole']);
    }

    public function test_pages_and_command(): void
    {
        $this->audit([['category' => 'lighting', 'latitude' => -22.912345, 'longitude' => -43.212345]],
            ['neighborhood' => 'Tijuca', 'walked_at' => '2026-12-15 21:15']);
        // Monday after the week.
        Carbon::setTestNow('2026-12-21 10:00');

        $this->get('/relatorios')->assertOk()->assertSee('Semana de 14/12 a 20/12/2026');
        $this->get('/relatorios/2026-51')->assertOk()->assertSee('Tijuca')
            ->assertSee('-22.912')->assertDontSee('-22.91234')->assertDontSee('21:15');
        // The current week is a preview; a future one doesn't exist yet.
        $this->get('/relatorios/2026-52')->assertOk()->assertSee('Esta semana ainda não terminou');
        $this->get('/relatorios/2027-02')->assertNotFound();
        $this->artisan('reports:weekly', ['--week' => '2026-51', '--dry-run' => true])->assertOk();
        $this->artisan('reports:weekly', ['--week' => '2026-99'])->assertFailed();
    }

    public function test_a_week_with_no_new_audits_is_not_sent_and_says_when_the_next_goes_out(): void
    {
        $this->audit([['category' => 'lighting']], ['neighborhood' => 'Tijuca', 'walked_at' => '2026-12-01 20:00'], '2026-12-02 10:00');

        $this->assertFalse($this->report('2026-51')->isWorthSending());
        $this->assertTrue($this->report('2026-49')->isWorthSending());
        $this->assertSame('2026-12-28 09:00', WeeklyReport::nextSend(Carbon::parse('2026-12-21 01:00')->toImmutable())->format('Y-m-d H:i'));
    }
}
