<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ListItem;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Lists become #list(...) or #enum(start: n, ...). Each item is a content
 * block "[...]", which is what makes nesting work: a list inside an item is
 * just another #list call inside the brackets.
 */
final class ListBlockRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof ListBlock);

        $items = [];

        foreach ($node->children() as $item) {
            \assert($item instanceof ListItem);
            $items[] = $this->bracketize($this->renderOneItem($item, $children));
        }

        if ($items === []) {
            return '';
        }

        if ($node->getListData()->type === ListBlock::TYPE_ORDERED) {
            $start = $node->getListData()->start ?? 1;

            return '#enum(start: ' . $start . ', ' . \implode(', ', $items) . ')';
        }

        return '#list(' . \implode(', ', $items) . ')';
    }

    private function renderOneItem(ListItem $item, ChildNodeRendererInterface $children): string
    {
        // The item renderer knows about task list markers; ask it.
        return $children->renderNodes([$item]);
    }
}
