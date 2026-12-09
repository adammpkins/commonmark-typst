<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableCell;
use League\CommonMark\Extension\Table\TableSection;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * GFM tables become #table(columns: n, align: (...), table.header(...), ...).
 *
 * The layout is:
 *
 *     #table(columns: 2, align: (left, center), table.header([Name], [Count]), [Alpha], [3])
 *
 * The align tuple is only emitted when at least one column asks for an
 * alignment; unaligned columns inside such a tuple are written as none.
 */
final class TableRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof Table);

        $columns = 0;
        $aligns = [];
        $hasAlign = false;
        $headerCells = [];
        $bodyCells = [];

        foreach ($node->children() as $section) {
            \assert($section instanceof TableSection);

            $rows = \iterator_to_array($section->children(), false);

            if ($rows === []) {
                continue;
            }

            // The first row of the first section defines the grid: how many
            // columns there are and which way each one points.
            if ($columns === 0) {
                $firstRow = $rows[0];
                $gridCells = \iterator_to_array($firstRow->children(), false);
                $columns = \count($gridCells);

                foreach ($gridCells as $cell) {
                    $align = $cell instanceof TableCell ? $cell->getAlign() : null;

                    if ($align !== null) {
                        $hasAlign = true;
                    }

                    $aligns[] = $align ?? 'none';
                }
            }

            foreach ($rows as $row) {
                foreach ($row->children() as $cell) {
                    $rendered = $children->renderNodes([$cell]);

                    if ($section->isHead()) {
                        $headerCells[] = $rendered;
                    } else {
                        $bodyCells[] = $rendered;
                    }
                }
            }
        }

        if ($columns === 0) {
            return '';
        }

        $args = ['columns: ' . $columns];

        if ($hasAlign) {
            $args[] = 'align: (' . \implode(', ', $aligns) . ')';
        }

        if ($headerCells !== []) {
            $args[] = 'table.header(' . \implode(', ', $headerCells) . ')';
        }

        \array_push($args, ...$bodyCells);

        return '#table(' . \implode(', ', $args) . ')';
    }
}
