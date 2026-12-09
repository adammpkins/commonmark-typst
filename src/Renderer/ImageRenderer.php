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
use Adammpkins\CommonMarkTypst\Util\PlainText;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Images become #image("src", alt: "..."). The alt text is extracted as plain
 * text (not rendered markup) because it goes into a string literal, and an
 * empty alt stays an empty string: whether that is acceptable is the caller's
 * accessibility gate to decide, not the renderer's.
 */
final class ImageRenderer extends AbstractTypstRenderer
{
    public function __construct(private readonly Escaper $escaper)
    {
    }

    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof Image);

        $src = $this->escaper->string($node->getUrl());
        $alt = $this->escaper->string(PlainText::of($node));

        return '#image("' . $src . '", alt: "' . $alt . '")';
    }
}
