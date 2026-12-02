<?php

namespace App\Markdown\Extension\Processor;

use App\Markdown\Extension\Node\Callout;
use App\Markdown\Extension\Node\CalloutTitle;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;

/**
 * Turns block quotes that start with "[!type]" into Callout nodes.
 *
 *   > [!warning]- Optional title
 *   > Body …
 */
final class CalloutProcessor
{
    private const MARKER = '/^\[!([A-Za-z][\w-]*)\]([+-]?)[ \t]*/';

    public function onDocumentParsed(DocumentParsedEvent $event): void
    {
        $quotes = [];
        foreach ($event->getDocument()->iterator() as $node) {
            if ($node instanceof BlockQuote) {
                $quotes[] = $node;
            }
        }

        foreach ($quotes as $quote) {
            $this->convert($quote);
        }
    }

    private function convert(BlockQuote $quote): void
    {
        $paragraph = $quote->firstChild();
        if (! $paragraph instanceof Paragraph || ! $paragraph->firstChild() instanceof Text) {
            return;
        }

        // The marker may be split over several Text nodes ("[", "!note", "]")
        $buffer = '';
        $textRun = [];
        for ($node = $paragraph->firstChild(); $node instanceof Text; $node = $node->next()) {
            $buffer .= $node->getLiteral();
            $textRun[] = $node;
        }

        if (! preg_match(self::MARKER, $buffer, $m)) {
            return;
        }

        foreach ($textRun as $node) {
            $node->detach();
        }
        $rest = substr($buffer, strlen($m[0]));
        if ($rest !== '') {
            $paragraph->prependChild(new Text($rest));
        }

        // Everything up to the first line break is the title
        $title = new CalloutTitle;
        while (($node = $paragraph->firstChild()) !== null && ! $node instanceof Newline) {
            $title->appendChild($node);
        }
        $paragraph->firstChild()?->detach(); // the line break
        if (! $paragraph->hasChildren()) {
            $paragraph->detach();
        }
        if (! $title->hasChildren()) {
            $title->appendChild(new Text(ucfirst(strtolower($m[1]))));
        }

        $callout = new Callout(strtolower($m[1]), $m[2]);
        $callout->appendChild($title);
        foreach ($quote->children() as $child) {
            $callout->appendChild($child);
        }

        $quote->replaceWith($callout);
    }
}
