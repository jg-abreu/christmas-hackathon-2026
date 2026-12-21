<?php

namespace Tests\Unit;

use App\Support\Checklist;
use LogicException;
use PHPUnit\Framework\TestCase;

class ChecklistTest extends TestCase
{
    public function test_category_must_point_to_a_known_body(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('parks');

        new Checklist(
            ['lighting' => ['name' => 'Iluminação pública', 'channel' => '1746']],
            ['visibility' => ['name' => 'Visibilidade', 'question' => '?', 'body' => 'parks']],
        );
    }

    public function test_bundled_checklist_is_valid(): void
    {
        $checklist = Checklist::fromConfig(require __DIR__.'/../../config/checklist.php');

        $this->assertCount(8, $checklist->categories());
        $this->assertSame('lighting', $checklist->bodyIdOf('lighting'));
    }
}
