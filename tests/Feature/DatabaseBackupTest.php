<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Support\DatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/auditoria-backup-test-'.uniqid();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_backup_restores_into_an_empty_database(): void
    {
        [$audit] = Audit::start(['area_name' => "Rua d'Ajuda (fictícia)"] + AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'latitude' => -22.9, 'longitude' => -43.2,
            'note' => "aspas ' e \"duplas\"\ne quebra de linha"]);
        $audit->finish();

        $path = (new DatabaseBackup(DB::connection(), $this->dir))->run();

        // Wipe the data, then load the dump over it (it drops and recreates each table).
        $audit->delete();
        $this->assertSame(0, DB::table('audits')->count());
        $restore = DB::connection();
        $restore->unprepared(gzdecode(file_get_contents($path)));

        $this->assertSame(1, $restore->table('audits')->count());
        $this->assertSame("Rua d'Ajuda (fictícia)", $restore->table('audits')->value('area_name'));
        $point = $restore->table('points')->first();
        $this->assertSame("aspas ' e \"duplas\"\ne quebra de linha", $point->note);
        $this->assertEquals(-22.9, $point->latitude);
        $this->assertNotNull($restore->table('audits')->value('finished_at'));
        $this->assertSame('600', substr(sprintf('%o', fileperms($path)), -3));

        // On MySQL the DROP/CREATE commits the test's transaction, so clean up by hand.
        DB::table('points')->delete();
        DB::table('audits')->delete();
    }

    public function test_keeps_only_the_last_seven(): void
    {
        $backup = new DatabaseBackup(DB::connection(), $this->dir);
        foreach (range(1, 9) as $i) {
            $this->travel(1)->days();
            $backup->run();
        }

        $files = File::glob($this->dir.'/backup-*.sql.gz');
        $this->assertCount(DatabaseBackup::KEEP, $files);
        $this->assertStringContainsString(now()->format('Y-m-d'), max($files));
    }

    public function test_command_runs(): void
    {
        $this->artisan('backup:database')->assertSuccessful();
        File::deleteDirectory(storage_path('app/backups'));
    }
}
