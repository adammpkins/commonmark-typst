<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use Adammpkins\CommonMarkTypst\Escaper;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Plain text: the one place where escaping actually matters, because this is
 * the only node whose output lands directly in markup mode.
 */
final class TextRenderer extends AbstractTypstRenderer
{
    public function __construct(private readonly Escaper $escaper)
    {
    }

    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof Text);

        return $this->escaper->markup($node->getLiteral());
    }
}
