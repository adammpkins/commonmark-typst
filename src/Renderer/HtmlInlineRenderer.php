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
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Inline raw HTML: same strip-or-escape policy as HtmlBlockRenderer.
 */
final class HtmlInlineRenderer extends AbstractTypstRenderer
{
    public function __construct(
        private readonly string $mode,
        private readonly Escaper $escaper,
    ) {
    }

    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof HtmlInline);

        if ($this->mode !== 'escape') {
            return '';
        }

        return $this->escaper->markup($node->getLiteral());
    }
}
