<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Node;

use League\CommonMark\Node\Inline\AbstractInline;

/**
 * A Pandoc-style citation: "[@doe]", "[@doe, p. 12]", "[@a; @b]",
 * "[-@doe]" or a bare "@doe" in running text. One node per citation group,
 * holding one item per cited key, in the order the author wrote them.
 */
final class Citation extends AbstractInline
{
    /**
     * @param non-empty-list<CitationItem> $items  The cited sources, in source order
     * @param int|null                     $line   The source line the citation sits on, when known
     * @param string                       $source The Markdown the citation was parsed from ("[@doe, p. 12]")
     */
    public function __construct(
        private readonly array $items,
        private readonly ?int $line = null,
        private readonly string $source = '',
    ) {
        parent::__construct();
    }

    /**
     * The Markdown text the citation was parsed from, for locating it in the
     * input when the block it sits in carries no line number (table cells).
     */
    public function getSource(): string
    {
        return $this->source;
    }

    /**
     * @return non-empty-list<CitationItem>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getLine(): ?int
    {
        return $this->line;
    }
}
