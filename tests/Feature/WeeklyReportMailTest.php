<?php

namespace Tests\Feature;

use App\Mail\WeeklyReportMail;
use App\Models\Audit;
use App\Models\SentWeeklyReport;
use App\Reports\WeeklyReport;
use App\Support\Checklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WeeklyReportMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['reports.weekly_to' => ['teste@example.com']]);
        [$audit] = Audit::start(['neighborhood' => 'Tijuca', 'walked_at' => '2026-12-15 20:00'] + AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'reference' => 'Poste do nº 10']);
        $audit->finish();
        $audit->publish();
    }

    public function test_sends_last_week_once_on_monday_from_9h(): void
    {
        Carbon::setTestNow('2026-12-21 08:15');
        $this->artisan('reports:weekly --send')->assertOk();
        Mail::assertNothingSent();

        Carbon::setTestNow('2026-12-21 09:15');
        $this->artisan('reports:weekly --send')->assertOk();
        Mail::assertSent(WeeklyReportMail::class, fn ($mail) => $mail->hasTo('teste@example.com') && $mail->report->key() === '2026-51');
        $this->assertSame(1, SentWeeklyReport::where('week', '2026-51')->value('recipients'));

        Carbon::setTestNow('2026-12-21 10:15');
        $this->artisan('reports:weekly --send')->assertOk();
        Mail::assertSentCount(1);
    }

    public function test_without_recipients_nothing_goes_out(): void
    {
        config(['reports.weekly_to' => []]);
        Carbon::setTestNow('2026-12-22 10:00');
        $this->artisan('reports:weekly --send')->assertFailed();
        Mail::assertNothingSent();
        $this->assertSame(0, SentWeeklyReport::count());
    }

    public function test_an_empty_week_sends_nothing_and_dry_run_never_sends(): void
    {
        Carbon::setTestNow('2026-12-29 10:00');
        $this->artisan('reports:weekly --send --week=2026-50')->assertOk();
        $this->artisan('reports:weekly --week=2026-51')->assertOk();
        Mail::assertNothingSent();
    }

    public function test_the_mail_has_the_problems_and_links(): void
    {
        Carbon::setTestNow('2026-12-21 10:00');
        $html = (new WeeklyReportMail(WeeklyReport::build('2026-51', app(Checklist::class))))->render();

        $this->assertStringContainsString('Rioluz', $html);
        $this->assertStringContainsString('Poste do nº 10', $html);
        $this->assertStringContainsString(route('weekly.show', '2026-51'), $html);
    }
}
