<?php

namespace App\Markdown\Extension;

/**
 * Collects information while one document is rendered.
 */
final class RenderState
{
    /** @var list<array{level: int, text: string, id: string}> */
    public array $toc = [];

    public bool $usesMermaid = false;
}
