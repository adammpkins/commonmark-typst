<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\TaskList\TaskListItemMarker;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * The checkbox at the start of a task list item. It sits inside the item's
 * first paragraph, so rendering it as plain text prefixes the item content
 * exactly where the spec asks for it.
 */
final class TaskListItemMarkerRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof TaskListItemMarker);

        return $node->isChecked() ? '☑ ' : '☐ ';
    }
}
