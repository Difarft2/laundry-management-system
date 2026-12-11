<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        $this->assertSame(
            'mysql',
            $connection,
            'Pengujian hanya boleh memakai koneksi MySQL terisolasi.'
        );

        $this->assertSame(
            'laundry_phase1_test',
            $database,
            'Pengujian menolak database selain laundry_phase1_test.'
        );
    }
}
