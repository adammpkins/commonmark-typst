<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use Adammpkins\CommonMarkTypst\Escaper;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Raw HTML has no place in Typst, so it is either dropped (html: "strip",
 * the default) or kept as visible text (html: "escape"). The decision is made
 * once at construction time from the converter config.
 */
final class HtmlBlockRenderer extends AbstractTypstRenderer
{
    public function __construct(
        private readonly string $mode,
        private readonly Escaper $escaper,
    ) {
    }

    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof HtmlBlock);

        if ($this->mode !== 'escape') {
            return '';
        }

        return $this->escaper->markup($node->getLiteral());
    }
}
