<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\Table\TableRow;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * One table row: its cells as a comma separated argument list. Used directly
 * by anyone rendering a row on its own; TableRenderer walks the cells itself
 * so it can interleave header and body arguments.
 */
final class TableRowRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof TableRow);

        $cells = [];

        foreach ($node->children() as $cell) {
            $cells[] = $children->renderNodes([$cell]);
        }

        return \implode(', ', $cells);
    }
}
