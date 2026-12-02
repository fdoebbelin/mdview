<?php

namespace Tests\Unit;

use App\Support\FrontMatter;
use PHPUnit\Framework\TestCase;

class FrontMatterTest extends TestCase
{
    public function test_splits_yaml_front_matter(): void
    {
        [$data, $body, $raw] = FrontMatter::split("---\ntitle: Hallo\ntags: [a, b]\n---\n# Überschrift\n");

        $this->assertSame(['title' => 'Hallo', 'tags' => ['a', 'b']], $data);
        $this->assertSame("# Überschrift\n", $body);
        $this->assertSame("title: Hallo\ntags: [a, b]", $raw);
    }

    public function test_dates_become_strings_so_the_data_survives_the_cache(): void
    {
        [$data] = FrontMatter::split("---\ndate: 2026-11-30\nupdated: 2026-12-01 14:30:00\nlog:\n  - when: 2026-01-02\n---\nText");

        $this->assertSame([
            'date' => '2026-11-30',
            'updated' => '2026-12-01 14:30',
            'log' => [['when' => '2026-01-02']],
        ], $data);
        $this->assertEquals($data, unserialize(serialize($data), ['allowed_classes' => false]));
    }

    public function test_without_front_matter(): void
    {
        [$data, $body, $raw] = FrontMatter::split("# Nur Text\n---\nkein: yaml\n");

        $this->assertSame([], $data);
        $this->assertSame("# Nur Text\n---\nkein: yaml\n", $body);
        $this->assertNull($raw);
    }

    public function test_invalid_yaml_keeps_raw_text(): void
    {
        [$data, $body, $raw] = FrontMatter::split("---\ntitle: [kaputt\n---\nText");

        $this->assertSame([], $data);
        $this->assertSame('Text', $body);
        $this->assertSame('title: [kaputt', $raw);
    }

    public function test_title_from_property_or_first_heading(): void
    {
        $this->assertSame('Prop', FrontMatter::title(['title' => 'Prop'], "# Heading\n"));
        $this->assertSame('Heading', FrontMatter::title([], "Intro\n# Heading #\n"));
        $this->assertNull(FrontMatter::title([], "## Only level two\n"));
    }
}
