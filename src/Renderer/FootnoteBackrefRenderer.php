<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\Footnote\Node\FootnoteBackref;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * The "back to reference" arrow is an HTML nicety; Typst footnotes handle
 * their own navigation.
 */
final class FootnoteBackrefRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof FootnoteBackref);

        return '';
    }
}
