<?php

namespace Tests\Unit;

use App\Markdown\MarkdownRenderer;
use App\Markdown\RenderedDocument;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeLinkResolver;

class MarkdownRendererTest extends TestCase
{
    private const FILES = [
        'README.md',
        'Kurse/Linux/Podman Grundlagen.md',
        'Kurse/Linux/index.md',
        'bilder/logo.png',
        'docs/handbuch.pdf',
    ];

    private function render(string $markdown, string $currentDirectory = ''): RenderedDocument
    {
        return (new MarkdownRenderer)->render($markdown, new FakeLinkResolver(self::FILES, $currentDirectory));
    }

    public function test_wikilinks_resolve_by_name_with_alias_and_heading(): void
    {
        $html = $this->render('[[Podman Grundlagen]] [[Podman Grundlagen#Volumes und Mounts|Volumes]]')->html;

        $this->assertStringContainsString('<a class="wikilink" href="/r/test/Kurse/Linux/Podman%20Grundlagen.md">Podman Grundlagen</a>', $html);
        $this->assertStringContainsString('href="/r/test/Kurse/Linux/Podman%20Grundlagen.md#volumes-und-mounts">Volumes</a>', $html);
    }

    public function test_missing_wikilink_is_marked(): void
    {
        $html = $this->render('[[Gibt es nicht]]')->html;

        $this->assertStringContainsString('<span class="wikilink wikilink-missing" data-target="Gibt es nicht">Gibt es nicht</span>', $html);
    }

    public function test_same_page_heading_link(): void
    {
        $this->assertStringContainsString('<a class="wikilink" href="#zweiter-abschnitt">Zweiter Abschnitt</a>', $this->render('[[#Zweiter Abschnitt]]')->html);
    }

    public function test_embeds(): void
    {
        $html = $this->render('![[logo.png|200]] ![[handbuch.pdf]] ![[Podman Grundlagen]]')->html;

        $this->assertStringContainsString('<img width="200" src="/raw/test/bilder/logo.png" alt="logo.png" />', $html);
        $this->assertStringContainsString('class="wikilink wikilink-embed" href="/raw/test/docs/handbuch.pdf"', $html);
        $this->assertStringContainsString('class="wikilink wikilink-embed" href="/r/test/Kurse/Linux/Podman%20Grundlagen.md"', $html);
    }

    public function test_wikilink_alias_inside_table(): void
    {
        $html = $this->render("| A |\n|---|\n| [[Podman Grundlagen\\|Alias]] |")->html;

        $this->assertStringContainsString('<td><a class="wikilink" href="/r/test/Kurse/Linux/Podman%20Grundlagen.md">Alias</a></td>', $html);
    }

    public function test_no_wikilinks_in_code(): void
    {
        $html = $this->render("```\n[[Podman Grundlagen]]\n```\n\n`[[Podman Grundlagen]]`")->html;

        $this->assertStringNotContainsString('wikilink', $html);
    }

    public function test_relative_links_are_rewritten(): void
    {
        $html = $this->render(
            '[a](../../README.md) [b](index.md#Kurs%20Inhalt) [c](./) [d](../../bilder/logo.png) [e](fehlt.md) [f](https://example.org) ![g](../../bilder/logo.png)',
            'Kurse/Linux',
        )->html;

        $this->assertStringContainsString('<a href="/r/test/README.md">a</a>', $html);
        $this->assertStringContainsString('<a href="/r/test/Kurse/Linux/index.md#kurs-inhalt">b</a>', $html);
        $this->assertStringContainsString('<a href="/r/test/Kurse/Linux">c</a>', $html);
        $this->assertStringContainsString('<a href="/raw/test/bilder/logo.png">d</a>', $html);
        $this->assertStringContainsString('<a class="broken-link" href="/r/test/Kurse/Linux/fehlt.md">e</a>', $html);
        $this->assertStringContainsString('<a href="https://example.org">f</a>', $html);
        $this->assertStringContainsString('<img src="/raw/test/bilder/logo.png" alt="g" />', $html);
    }

    public function test_callouts(): void
    {
        $html = $this->render("> [!warning] Achtung *wichtig*\n> Text\n\n> [!tip]- Zu\n> Inhalt\n\n> [!note]\n> Ohne Titel\n\n> Zitat")->html;

        $this->assertStringContainsString('<div class="callout callout-warning" data-callout="warning">', $html);
        $this->assertStringContainsString('<div class="callout-title">Achtung <em>wichtig</em></div>', $html);
        $this->assertStringContainsString('<details class="callout callout-tip" data-callout="tip">', $html);
        $this->assertStringContainsString('<summary class="callout-title">Zu</summary>', $html);
        $this->assertStringContainsString('<div class="callout-title">Note</div>', $html);
        $this->assertStringContainsString("<blockquote>\n<p>Zitat</p>\n</blockquote>", $html);
    }

    public function test_raw_html_and_unsafe_links_are_neutralized(): void
    {
        $html = $this->render("<script>alert(1)</script>\n\n[x](javascript:alert(1))")->html;

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_headings_get_ids_and_toc(): void
    {
        $document = $this->render("# Titel\n\n## Größe & Maße\n\n## Größe & Maße\n");

        // same slug rules as GitHub: "&" is dropped, the dashes around it stay
        $this->assertStringContainsString('<h2 id="größe--maße">', $document->html);
        $this->assertStringContainsString('<h2 id="größe--maße-1">', $document->html);
        $this->assertSame(['level' => 1, 'text' => 'Titel', 'id' => 'titel'], $document->toc[0]);
        $this->assertCount(3, $document->toc);
    }

    public function test_outline_leaves_out_the_title_heading(): void
    {
        $titled = $this->render("# Titel\n\n## A\n\n### A.1\n\n## B\n");
        $this->assertSame(['a', 'a1', 'b'], array_column($titled->outline(), 'id'));
        $this->assertCount(4, $titled->toc);                 // raw TOC keeps the title

        // several level-1 headings are sections, not a title: keep them all
        $sections = $this->render("# Eins\n\n## A\n\n# Zwei\n");
        $this->assertSame(['eins', 'a', 'zwei'], array_column($sections->outline(), 'id'));

        // no leading level-1 heading: nothing to drop
        $untitled = $this->render("## A\n\n# Später\n");
        $this->assertSame(['a', 'später'], array_column($untitled->outline(), 'id'));
    }

    public function test_front_matter_title_gfm_and_mermaid(): void
    {
        $document = $this->render("---\ntitle: Eigenschaften\n---\n# H1\n\n- [x] erledigt\n\n==markiert==\n\n```mermaid\ngraph LR; A-->B\n```\n");

        $this->assertSame('Eigenschaften', $document->title);
        $this->assertSame(['title' => 'Eigenschaften'], $document->frontMatter);
        $this->assertStringContainsString('type="checkbox"', $document->html);
        $this->assertStringContainsString('<mark>markiert</mark>', $document->html);
        $this->assertStringContainsString('<pre class="mermaid">graph LR; A--&gt;B', $document->html);
        $this->assertTrue($document->usesMermaid);
    }

    public function test_rendered_document_survives_array_round_trip(): void
    {
        $document = $this->render("# A\n\n## B");

        $this->assertEquals($document, RenderedDocument::fromArray($document->toArray()));
    }
}
