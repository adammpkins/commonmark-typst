<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Headings become "=" times the level, followed by the content and a label
 * "<slug>" computed from the heading text (unique per document, assigned by
 * TypstConverter before rendering so "#(heading)" style cross references work).
 */
final class HeadingRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof Heading);

        $text = $this->renderInlines($node, $children);
        $prefix = \str_repeat('=', $node->getLevel());

        /** @var string|null $slug */
        $slug = $node->data->get('typst-slug');
        $label = ($slug !== null && $slug !== '') ? ' <' . $slug . '>' : '';

        if ($text === '') {
            return $prefix . $label;
        }

        return $prefix . ' ' . $text . $label;
    }
}
