<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\CommonMark\Node\Inline\Emphasis;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Emphasis uses the function form #emph[...] rather than the *asterisk*
 * shorthand, so nested and adjacent emphasis can never re-parse as syntax.
 */
final class EmphasisRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof Emphasis);

        return '#emph[' . $this->renderInlines($node, $children) . ']';
    }
}
