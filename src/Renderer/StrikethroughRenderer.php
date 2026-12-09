<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\Strikethrough\Strikethrough;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * GFM strikethrough, function form.
 */
final class StrikethroughRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof Strikethrough);

        return '#strike[' . $this->renderInlines($node, $children) . ']';
    }
}
