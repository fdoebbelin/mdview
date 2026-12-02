<?php

namespace App\Markdown\Extension\Processor;

use App\Markdown\Extension\RenderState;
use League\CommonMark\Environment\EnvironmentAwareInterface;
use League\CommonMark\Environment\EnvironmentInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Node\RawMarkupContainerInterface;
use League\CommonMark\Node\StringContainerHelper;
use League\CommonMark\Normalizer\TextNormalizerInterface;
use League\CommonMark\Normalizer\UniqueSlugNormalizerInterface;

/**
 * Gives every heading an id (same slug rules as wikilink fragments) and
 * collects the table of contents.
 */
final class HeadingAnchorProcessor implements EnvironmentAwareInterface
{
    private TextNormalizerInterface $slugger;

    public function __construct(private readonly RenderState $state) {}

    public function setEnvironment(EnvironmentInterface $environment): void
    {
        $this->slugger = $environment->getSlugNormalizer();
    }

    public function onDocumentParsed(DocumentParsedEvent $event): void
    {
        if ($this->slugger instanceof UniqueSlugNormalizerInterface) {
            $this->slugger->clearHistory();
        }

        foreach ($event->getDocument()->iterator() as $node) {
            if (! $node instanceof Heading) {
                continue;
            }

            $text = trim(StringContainerHelper::getChildText($node, [RawMarkupContainerInterface::class]));
            $id = $this->slugger->normalize($text, ['node' => $node]);

            $node->data->set('attributes/id', $id);
            $this->state->toc[] = ['level' => $node->getLevel(), 'text' => $text, 'id' => $id];
        }
    }
}
