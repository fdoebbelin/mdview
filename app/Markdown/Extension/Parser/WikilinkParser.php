<?php

namespace App\Markdown\Extension\Parser;

use App\Markdown\Contracts\LinkResolver;
use App\Markdown\Extension\Node\MissingWikilink;
use App\Support\SafePath;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Normalizer\SlugNormalizer;
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;

/**
 * Parses Obsidian wikilinks and embeds.
 *
 *   [[Note]]  [[Folder/Note]]  [[Note|Alias]]  [[Note#Heading]]  [[#Heading]]
 *   ![[image.png]]  ![[image.png|300]]  ![[image.png|Alt text]]  ![[Note]]
 *
 * Inside tables Obsidian requires "\|" for the alias separator – handled too.
 */
final class WikilinkParser implements InlineParserInterface
{
    private readonly SlugNormalizer $slugger;

    public function __construct(private readonly LinkResolver $links)
    {
        $this->slugger = new SlugNormalizer;
    }

    public function getMatchDefinition(): InlineParserMatch
    {
        return InlineParserMatch::regex('!?\[\[([^\[\]\n]+?)\]\]');
    }

    public function parse(InlineParserContext $inlineContext): bool
    {
        $full = $inlineContext->getFullMatch();
        $inner = str_replace('\|', '|', $inlineContext->getSubMatches()[0]);
        $isEmbed = $full[0] === '!';

        [$targetPart, $alias] = array_pad(explode('|', $inner, 2), 2, null);
        [$target, $heading] = array_pad(explode('#', $targetPart, 2), 2, null);
        $target = trim($target);
        $alias = $alias !== null ? trim($alias) : null;
        $heading = $heading !== null ? trim(ltrim($heading, '^')) : null;

        $inlineContext->getCursor()->advanceBy($inlineContext->getFullMatchLength());
        $container = $inlineContext->getContainer();

        // [[#Heading]] – link inside the current document
        if ($target === '') {
            $fragment = $heading !== null && $heading !== '' ? $this->slugger->normalize($heading) : '';
            $container->appendChild($this->link('#'.$fragment, $alias ?: (string) $heading));

            return true;
        }

        $path = $this->links->find($target);
        $label = $alias ?: ($heading ? $target.' › '.$heading : $target);

        if ($path === null) {
            $container->appendChild(new MissingWikilink($label, $target));

            return true;
        }

        $type = $this->links->typeOf($path);

        if ($isEmbed && $type === LinkResolver::ASSET) {
            $isImage = in_array(SafePath::extension($path), ['png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg'], true);
            if ($isImage) {
                $width = $alias !== null && preg_match('/^(\d+)(?:x(\d+))?$/', $alias, $m) ? $m : null;
                $image = new Image($this->links->assetUrl($path), $width ? basename($path) : ($alias ?: basename($path)));
                if ($width) {
                    $image->data->set('attributes/width', $width[1]);
                    if (isset($width[2])) {
                        $image->data->set('attributes/height', $width[2]);
                    }
                }
                $container->appendChild($image);

                return true;
            }
        }

        $url = $type === LinkResolver::ASSET
            ? $this->links->assetUrl($path)
            : $this->links->documentUrl($path, $heading ? $this->slugger->normalize($heading) : null);

        $link = $this->link($url, $isEmbed ? basename($label) : $label);
        if ($isEmbed) {
            $link->data->append('attributes/class', 'wikilink-embed');
        }
        $container->appendChild($link);

        return true;
    }

    private function link(string $url, string $label): Link
    {
        $link = new Link($url, $label);
        $link->data->set('attributes/class', 'wikilink');
        $link->data->set('mdview/resolved', true); // LinkRewriter leaves it alone

        return $link;
    }
}
