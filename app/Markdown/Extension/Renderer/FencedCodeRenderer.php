<?php

namespace App\Markdown\Extension\Renderer;

use App\Markdown\Extension\RenderState;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Renderer\Block\FencedCodeRenderer as CoreFencedCodeRenderer;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\Xml;

/**
 * ```mermaid blocks become <pre class="mermaid"> (rendered client side by
 * mermaid.js); everything else is handed to the core renderer.
 */
final class FencedCodeRenderer implements NodeRendererInterface
{
    private readonly CoreFencedCodeRenderer $core;

    public function __construct(private readonly RenderState $state)
    {
        $this->core = new CoreFencedCodeRenderer;
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable
    {
        FencedCode::assertInstanceOf($node);

        if (strtolower($node->getInfoWords()[0] ?? '') !== 'mermaid') {
            return $this->core->render($node, $childRenderer);
        }

        $this->state->usesMermaid = true;

        return new HtmlElement('pre', ['class' => 'mermaid'], Xml::escape($node->getLiteral()));
    }
}
