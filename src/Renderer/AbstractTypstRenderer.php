<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use Adammpkins\CommonMarkTypst\TypstNodeRendererInterface;
use Adammpkins\CommonMarkTypst\TypstRenderer;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Shared plumbing for the bundled node renderers.
 *
 * Two ways to render a node's children:
 *
 * - renderBlocks(): join each child's output with a blank line, dropping
 *   children that rendered to nothing (a stripped HTML block, an orphaned
 *   footnote definition). This is how paragraphs, quotes and list items are
 *   stacked, and it matches Typst's own "blank line = new paragraph" rule.
 * - renderInlines(): glue the children together with no separator, which is
 *   what emphasis, links and friends need.
 */
abstract class AbstractTypstRenderer implements TypstNodeRendererInterface
{
    /**
     * Render every child as its own block and stack them with blank lines.
     */
    protected function renderBlocks(Node $node, ChildNodeRendererInterface $children): string
    {
        $parts = [];

        foreach ($node->children() as $child) {
            $rendered = $this->renderOne($child, $children);

            if ($rendered !== '') {
                $parts[] = $rendered;
            }
        }

        return \implode("\n\n", $parts);
    }

    /**
     * Render every child inline and glue the pieces together.
     */
    protected function renderInlines(Node $node, ChildNodeRendererInterface $children): string
    {
        return $children->renderNodes($node->children());
    }

    /**
     * Wrap inline content in a Typst content block "[...]", expanding to
     * multiple lines when the content itself contains newlines so the result
     * stays readable.
     */
    protected function bracketize(string $content): string
    {
        if ($content === '') {
            return '[]';
        }

        if (\str_contains($content, "\n")) {
            return "[\n" . $content . "\n]";
        }

        return '[' . $content . ']';
    }

    private function renderOne(Node $child, ChildNodeRendererInterface $children): string
    {
        // The $children object we are handed is the TypstRenderer itself,
        // which knows how to render a single node. Anything else gets the
        // one-element iterable treatment.
        if ($children instanceof TypstRenderer) {
            return $children->renderNode($child);
        }

        return $children->renderNodes([$child]);
    }
}
