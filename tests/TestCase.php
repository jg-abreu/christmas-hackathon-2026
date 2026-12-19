<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Walk dates are checked against today, and the fixtures use dates from
        // around the hackathon, so every test runs on the same day.
        $this->travelTo(now()->setDate(2026, 12, 19)->setTime(12, 0));
    }
}
