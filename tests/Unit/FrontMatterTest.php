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
