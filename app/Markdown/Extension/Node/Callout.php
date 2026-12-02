<?php

namespace App\Markdown\Extension\Node;

use League\CommonMark\Node\Block\AbstractBlock;

/**
 * Obsidian callout: > [!type]± Title
 *
 * Children: one CalloutTitle followed by the body blocks.
 */
final class Callout extends AbstractBlock
{
    /**
     * @param  string  $type  lower-case callout type (note, warning, tip, …)
     * @param  string  $fold  "" = not foldable, "+" = foldable/open, "-" = foldable/closed
     */
    public function __construct(
        private readonly string $type,
        private readonly string $fold = '',
    ) {
        parent::__construct();
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getFold(): string
    {
        return $this->fold;
    }
}
