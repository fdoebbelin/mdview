<?php

namespace App\Markdown;

use App\Markdown\Contracts\LinkResolver;
use App\Markdown\Extension\MdviewExtension;
use App\Markdown\Extension\RenderState;
use App\Support\FrontMatter;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\Highlight\HighlightExtension;
use League\CommonMark\MarkdownConverter;

/**
 * Markdown → HTML with GitHub Flavored Markdown, footnotes, ==highlights==
 * and the Obsidian syntax handled by MdviewExtension.
 *
 * Pure: no Laravel, no database, no file system. Everything about the
 * surroundings comes in through the LinkResolver.
 */
final class MarkdownRenderer
{
    public function render(string $markdown, LinkResolver $links): RenderedDocument
    {
        [$frontMatter, $body, $rawFrontMatter] = FrontMatter::split($markdown);

        $state = new RenderState;

        $environment = new Environment([
            'html_input' => 'escape',          // raw HTML in documents is shown as text
            'allow_unsafe_links' => false,     // no javascript:, vbscript:, file:, data: (except images)
            'max_nesting_level' => 50,
            'slug_normalizer' => ['max_length' => 100],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $environment->addExtension(new FootnoteExtension);
        $environment->addExtension(new HighlightExtension);
        $environment->addExtension(new MdviewExtension($links, $state));

        $html = (new MarkdownConverter($environment))->convert($body)->getContent();

        return new RenderedDocument(
            html: $html,
            title: FrontMatter::title($frontMatter, $body) ?? ($state->toc[0]['text'] ?? null),
            toc: $state->toc,
            frontMatter: $frontMatter,
            rawFrontMatter: $rawFrontMatter,
            usesMermaid: $state->usesMermaid,
        );
    }
}
