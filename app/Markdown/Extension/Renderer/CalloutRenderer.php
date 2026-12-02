<?php

namespace App\Markdown\Extension\Renderer;

use App\Markdown\Extension\Node\Callout;
use App\Markdown\Extension\Node\CalloutTitle;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;

/**
 * <div class="callout callout-note"> or, when foldable, <details class="callout …">.
 */
final class CalloutRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable
    {
        Callout::assertInstanceOf($node);

        $titleHtml = '';
        $body = [];
        foreach ($node->children() as $child) {
            if ($child instanceof CalloutTitle && $titleHtml === '') {
                $titleHtml = $childRenderer->renderNodes($child->children());
            } else {
                $body[] = $child;
            }
        }

        $type = $node->getType();
        $attributes = $node->data->get('attributes', []);
        $attributes['class'] = trim(($attributes['class'] ?? '').' callout callout-'.$type);
        $attributes['data-callout'] = $type;

        $separator = $childRenderer->getBlockSeparator();
        $content = new HtmlElement('div', ['class' => 'callout-content'], $separator.$childRenderer->renderNodes($body).$separator);

        if ($node->getFold() === '') {
            $title = new HtmlElement('div', ['class' => 'callout-title'], $titleHtml);

            return new HtmlElement('div', $attributes, $separator.$title.$separator.$content.$separator);
        }

        if ($node->getFold() === '+') {
            $attributes['open'] = true;
        }
        $summary = new HtmlElement('summary', ['class' => 'callout-title'], $titleHtml);

        return new HtmlElement('details', $attributes, $separator.$summary.$separator.$content.$separator);
    }
}
