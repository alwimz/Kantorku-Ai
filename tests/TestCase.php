<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    private string $testingWorkspacesBase = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->testingWorkspacesBase = storage_path('framework/testing/workspaces');
        File::ensureDirectoryExists($this->testingWorkspacesBase);
        config()->set('kantor.workspaces_base', $this->testingWorkspacesBase);
    }

    protected function tearDown(): void
    {
        if ($this->testingWorkspacesBase !== '' && File::isDirectory($this->testingWorkspacesBase)) {
            File::deleteDirectory($this->testingWorkspacesBase);
        }

        parent::tearDown();
    }
}
