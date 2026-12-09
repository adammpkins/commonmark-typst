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
use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Inline code becomes a raw string. The content travels inside a Typst string
 * literal, so it is escaped for that context and can never leak back out as
 * markup.
 */
final class InlineCodeRenderer extends AbstractTypstRenderer
{
    public function __construct(private readonly Escaper $escaper)
    {
    }

    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof Code);

        return '#raw("' . $this->escaper->string($node->getLiteral()) . '")';
    }
}
