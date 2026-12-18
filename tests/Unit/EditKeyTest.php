<?php

namespace Tests\Unit;

use App\Support\EditKey;
use PHPUnit\Framework\TestCase;

class EditKeyTest extends TestCase
{
    public function test_keys_are_long_random_and_url_safe(): void
    {
        $a = EditKey::generate();

        $this->assertNotSame($a, EditKey::generate());
        $this->assertSame(43, strlen($a));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]+$/', $a);
    }

    public function test_only_the_right_key_matches_the_stored_hash(): void
    {
        $key = EditKey::generate();
        $hash = EditKey::hash($key);

        $this->assertSame(64, strlen($hash));
        $this->assertTrue(EditKey::matches($key, $hash));
        $this->assertFalse(EditKey::matches(EditKey::generate(), $hash));
        $this->assertFalse(EditKey::matches(null, $hash));
        $this->assertFalse(EditKey::matches($key, null));
    }
}
