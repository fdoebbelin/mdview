<?php

namespace App\Markdown\Extension\Processor;

use App\Markdown\Contracts\LinkResolver;
use App\Support\SafePath;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Normalizer\SlugNormalizer;

/**
 * Rewrites relative Markdown links and images to viewer URLs:
 *
 *   [x](other.md#Some Heading)  → /r/<repo>/folder/other.md#some-heading
 *   [x](sub/)                   → /r/<repo>/folder/sub
 *   ![x](img/a.png)             → /raw/<repo>/folder/img/a.png
 *
 * Absolute URLs, root-relative URLs, "#fragment" and "?query" stay untouched.
 */
final class LinkRewriter
{
    private readonly SlugNormalizer $slugger;

    public function __construct(private readonly LinkResolver $links)
    {
        $this->slugger = new SlugNormalizer;
    }

    public function onDocumentParsed(DocumentParsedEvent $event): void
    {
        foreach ($event->getDocument()->iterator() as $node) {
            if (! $node instanceof Link && ! $node instanceof Image) {
                continue;
            }
            if ($node->data->get('mdview/resolved', false)) {
                continue;
            }

            $url = $node->getUrl();
            if ($url === '' || preg_match('~^([a-z][a-z0-9+.-]*:|/|#|\?)~i', $url)) {
                continue;
            }

            [$pathPart, $fragment] = array_pad(explode('#', $url, 2), 2, null);
            $pathPart = rawurldecode(explode('?', $pathPart, 2)[0]);
            $target = SafePath::join($this->links->currentDirectory(), $pathPart);

            $type = $this->links->typeOf($target);
            if ($type === null && SafePath::extension($target) === '' && $this->links->typeOf($target.'.md') !== null) {
                $target .= '.md';                // Obsidian-style [x](Note) without extension
                $type = LinkResolver::DOCUMENT;
            }

            if ($node instanceof Image || $type === LinkResolver::ASSET) {
                $node->setUrl($this->links->assetUrl($target));
            } else {
                $slug = $fragment !== null && $fragment !== '' ? $this->slugger->normalize(rawurldecode($fragment)) : null;
                $node->setUrl($this->links->documentUrl($target, $slug));
            }

            if ($type === null) {
                $node->data->append('attributes/class', 'broken-link');
            }
        }
    }
}
