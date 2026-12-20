<?php

namespace Tests\Feature;

use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MergeVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_visibility_points_become_lighting(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 2, 'reference' => 'nº 1']);
        $point = $audit->addPoint(['category' => 'transport', 'severity' => 1, 'reference' => 'nº 2']);
        DB::table('points')->where('id', $point->id)->update(['category' => 'visibility']);

        $migration = require database_path('migrations/2026_12_20_000001_merge_visibility_into_lighting.php');
        $migration->up();

        $this->assertSame(['lighting', 'lighting'], DB::table('points')->orderBy('reference')->pluck('category')->all());
    }
}
