<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Block quotes become #quote(block: true)[...]. The body keeps its internal
 * paragraph breaks, so nested lists and multiple paragraphs survive intact.
 */
final class BlockQuoteRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof BlockQuote);

        $body = $this->renderBlocks($node, $children);

        if ($body === '') {
            return '';
        }

        return "#quote(block: true)[\n" . $body . "\n]";
    }
}
