<?php

namespace App\Markdown\Extension\Node;

use League\CommonMark\Node\Inline\AbstractInline;

/**
 * [[Target]] whose target does not exist in the repository.
 */
final class MissingWikilink extends AbstractInline
{
    public function __construct(
        private readonly string $label,
        private readonly string $target,
    ) {
        parent::__construct();
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getTarget(): string
    {
        return $this->target;
    }
}
