<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Creates real Git repositories in a temp folder:
 *   <base>/remote.git   bare repository (what mdview syncs from)
 *   <base>/work         working copy that pushes into it
 */
trait BuildsGitRepositories
{
    protected ?string $gitBase = null;

    protected function setUpGitRepository(string $fixture = 'notes'): string
    {
        if (Process::run(['git', '--version'])->failed()) {
            $this->markTestSkipped('git binary not available');
        }

        $this->gitBase = sys_get_temp_dir().'/mdview-git-'.Str::random(8);
        File::ensureDirectoryExists($this->gitBase);

        $this->git(['init', '--quiet', '--bare', '--initial-branch=main', 'remote.git'], $this->gitBase);
        $this->git(['init', '--quiet', '--initial-branch=main', 'work'], $this->gitBase);
        File::copyDirectory(base_path('tests/Fixtures/'.$fixture), $this->workDir());
        $this->commitAndPush('initial');

        return $this->gitBase.'/remote.git';
    }

    protected function workDir(): string
    {
        return $this->gitBase.'/work';
    }

    protected function commitAndPush(string $message): void
    {
        $this->git(['add', '--all'], $this->workDir());
        $this->git(['-c', 'user.name=Test', '-c', 'user.email=test@example.org', 'commit', '--quiet', '-m', $message], $this->workDir());
        $this->git(['push', '--quiet', '../remote.git', 'main'], $this->workDir());
    }

    protected function tearDownGitRepository(): void
    {
        if ($this->gitBase !== null) {
            File::deleteDirectory($this->gitBase);
            $this->gitBase = null;
        }
    }

    private function git(array $arguments, string $cwd): void
    {
        Process::path($cwd)->run(['git', ...$arguments])->throw();
    }
}
