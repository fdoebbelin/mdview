<?php

namespace App\Markdown;

/**
 * Result of rendering one Markdown document.
 *
 * Cached as array (toArray/fromArray) because Laravel's cache does not
 * unserialize objects by default (config cache.serializable_classes).
 */
final readonly class RenderedDocument
{
    /**
     * @param  list<array{level: int, text: string, id: string}>  $toc
     * @param  array<string, mixed>  $frontMatter
     */
    public function __construct(
        public string $html,
        public ?string $title,
        public array $toc,
        public array $frontMatter,
        public ?string $rawFrontMatter,
        public bool $usesMermaid,
    ) {}

    /**
     * Table of contents for navigation: like $toc, but without the leading
     * level-1 heading when it is the only one, because that heading is the
     * page title shown right above the text.
     *
     * @return list<array{level: int, text: string, id: string}>
     */
    public function outline(): array
    {
        $levelOne = array_filter($this->toc, fn (array $heading) => $heading['level'] === 1);

        if (($this->toc[0]['level'] ?? null) === 1 && count($levelOne) === 1) {
            return array_slice($this->toc, 1);
        }

        return $this->toc;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            html: $data['html'],
            title: $data['title'],
            toc: $data['toc'],
            frontMatter: $data['frontMatter'],
            rawFrontMatter: $data['rawFrontMatter'],
            usesMermaid: $data['usesMermaid'],
        );
    }
}
