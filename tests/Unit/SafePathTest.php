<?php

namespace Tests\Unit;

use App\Support\SafePath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SafePathTest extends TestCase
{
    public static function normalizeCases(): array
    {
        return [
            'empty' => ['', ''],
            'simple' => ['a/b.md', 'a/b.md'],
            'slashes' => ['/a//b/', 'a/b'],
            'dot' => ['./a/./b', 'a/b'],
            'parent' => ['a/b/../c', 'a/c'],
            'cannot escape root' => ['../../etc/passwd', 'etc/passwd'],
            'backslashes' => ['a\\..\\..\\b', 'b'],
            'null byte' => ["a\0b", 'ab'],
        ];
    }

    #[DataProvider('normalizeCases')]
    public function test_normalize(string $input, string $expected): void
    {
        $this->assertSame($expected, SafePath::normalize($input));
    }

    public function test_hidden_segments_are_detected(): void
    {
        $this->assertTrue(SafePath::isHidden('.git/config'));
        $this->assertTrue(SafePath::isHidden('notes/.obsidian/app.json'));
        $this->assertFalse(SafePath::isHidden('notes/file.md'));
    }

    public function test_resolve_stays_inside_root_and_ignores_symlinks_pointing_outside(): void
    {
        $root = sys_get_temp_dir().'/safepath-'.bin2hex(random_bytes(4));
        mkdir($root.'/sub', 0777, true);
        file_put_contents($root.'/sub/a.md', '# A');
        file_put_contents($root.'/.secret', 'x');
        symlink('/etc', $root.'/escape');

        try {
            $this->assertSame(realpath($root.'/sub/a.md'), SafePath::resolve($root, 'sub/a.md'));
            $this->assertSame(realpath($root), SafePath::resolve($root, ''));
            $this->assertNull(SafePath::resolve($root, '../../etc/passwd'));
            $this->assertNull(SafePath::resolve($root, 'escape/passwd'));
            $this->assertNull(SafePath::resolve($root, '.secret'));
            $this->assertNull(SafePath::resolve($root, 'missing.md'));
        } finally {
            unlink($root.'/escape');
            unlink($root.'/.secret');
            unlink($root.'/sub/a.md');
            rmdir($root.'/sub');
            rmdir($root);
        }
    }
}
