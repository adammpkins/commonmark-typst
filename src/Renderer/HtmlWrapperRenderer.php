<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use Adammpkins\CommonMarkTypst\HtmlBridge;
use Adammpkins\CommonMarkTypst\Node\HtmlWrapper;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * A paired inline HTML element (html: "convert"): html-typst supplies the
 * Typst around the content, the usual renderers supply the content.
 */
final class HtmlWrapperRenderer extends AbstractTypstRenderer
{
    public function __construct(private readonly HtmlBridge $bridge)
    {
    }

    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof HtmlWrapper);

        $parts = $this->bridge->wrapperParts($node);

        if ($parts === null) {
            return '';
        }

        return $parts[0] . $this->renderInlines($node, $children) . $parts[1];
    }
}
