<?php

namespace Tests\Feature;

use Tests\TestCase;

class EnvironmentProbeTest extends TestCase
{
    public function test_phpunit_overrides_runtime_environment_for_isolated_tests(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }
}
