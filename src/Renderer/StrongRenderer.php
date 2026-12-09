<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\CommonMark\Node\Inline\Strong;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Strong emphasis, function form for the same reason as EmphasisRenderer.
 */
final class StrongRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof Strong);

        return '#strong[' . $this->renderInlines($node, $children) . ']';
    }
}
