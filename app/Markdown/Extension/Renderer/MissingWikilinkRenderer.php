<?php

namespace App\Markdown\Extension\Renderer;

use App\Markdown\Extension\Node\MissingWikilink;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\Xml;

final class MissingWikilinkRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable
    {
        MissingWikilink::assertInstanceOf($node);

        return new HtmlElement('span', [
            'class' => 'wikilink wikilink-missing',
            'data-target' => $node->getTarget(),
        ], Xml::escape($node->getLabel()));
    }
}
