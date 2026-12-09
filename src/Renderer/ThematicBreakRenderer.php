<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\CommonMark\Node\Block\ThematicBreak;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Thematic breaks (---, ***, ___) become a full-width horizontal line.
 */
final class ThematicBreakRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof ThematicBreak);

        return '#line(length: 100%)';
    }
}
