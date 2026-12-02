<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected string $snapshotRoot;

    protected function setUp(): void
    {
        parent::setUp();

        // Every test gets its own snapshot storage
        $this->snapshotRoot = sys_get_temp_dir().'/mdview-snapshots-'.Str::random(8);
        config(['mdview.storage_path' => $this->snapshotRoot]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->snapshotRoot);

        if (method_exists($this, 'tearDownGitRepository')) {
            $this->tearDownGitRepository();
        }

        parent::tearDown();
    }
}
