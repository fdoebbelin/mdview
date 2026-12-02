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
