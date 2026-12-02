<?php

namespace App\Markdown\Extension;

use App\Markdown\Contracts\LinkResolver;
use App\Markdown\Extension\Node\Callout;
use App\Markdown\Extension\Node\CalloutTitle;
use App\Markdown\Extension\Node\MissingWikilink;
use App\Markdown\Extension\Parser\WikilinkParser;
use App\Markdown\Extension\Processor\CalloutProcessor;
use App\Markdown\Extension\Processor\HeadingAnchorProcessor;
use App\Markdown\Extension\Processor\LinkRewriter;
use App\Markdown\Extension\Renderer\CalloutRenderer;
use App\Markdown\Extension\Renderer\CalloutTitleRenderer;
use App\Markdown\Extension\Renderer\FencedCodeRenderer;
use App\Markdown\Extension\Renderer\MissingWikilinkRenderer;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\ExtensionInterface;

/**
 * Obsidian syntax and repository-aware links for league/commonmark:
 *
 *  - [[Note]], [[Note|Alias]], [[Note#Heading]], [[#Heading]]
 *  - ![[image.png]], ![[image.png|300]], ![[Note]] (as link)
 *  - > [!type] Title   callouts, foldable with [!type]- / [!type]+
 *  - relative Markdown links and images → viewer URLs
 *  - heading ids + table of contents
 *  - ```mermaid blocks → <pre class="mermaid">
 */
final class MdviewExtension implements ExtensionInterface
{
    public function __construct(
        private readonly LinkResolver $links,
        private readonly RenderState $state,
    ) {}

    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment
            // before the core bracket parsers (priority 20/30)
            ->addInlineParser(new WikilinkParser($this->links), 100)

            ->addEventListener(DocumentParsedEvent::class, [new CalloutProcessor, 'onDocumentParsed'], 20)
            ->addEventListener(DocumentParsedEvent::class, [new HeadingAnchorProcessor($this->state), 'onDocumentParsed'], 10)
            ->addEventListener(DocumentParsedEvent::class, [new LinkRewriter($this->links), 'onDocumentParsed'], 0)

            ->addRenderer(Callout::class, new CalloutRenderer)
            ->addRenderer(CalloutTitle::class, new CalloutTitleRenderer)
            ->addRenderer(MissingWikilink::class, new MissingWikilinkRenderer)
            ->addRenderer(FencedCode::class, new FencedCodeRenderer($this->state), 10);
    }
}
