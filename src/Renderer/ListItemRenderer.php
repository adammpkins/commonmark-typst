<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\CommonMark\Node\Block\ListItem;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * A list item is its blocks stacked with blank lines. Task list items carry
 * their checkbox as a TaskListItemMarker inline node in the first paragraph,
 * so nothing special is needed here: the marker renders itself.
 */
final class ListItemRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof ListItem);

        return $this->renderBlocks($node, $children);
    }
}
