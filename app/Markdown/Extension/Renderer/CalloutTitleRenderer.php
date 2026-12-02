<?php

namespace App\Markdown\Extension\Renderer;

use App\Markdown\Extension\Node\CalloutTitle;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;

/**
 * Fallback only – CalloutRenderer normally renders the title itself.
 */
final class CalloutTitleRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable
    {
        CalloutTitle::assertInstanceOf($node);

        return new HtmlElement('div', ['class' => 'callout-title'], $childRenderer->renderNodes($node->children()));
    }
}
