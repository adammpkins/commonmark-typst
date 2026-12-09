<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use League\CommonMark\Extension\Footnote\Node\Footnote;
use League\CommonMark\Extension\Footnote\Node\FootnoteRef;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * A footnote reference becomes an inline #footnote[...] at exactly the spot
 * where the [^id] appears in the text. The definition itself lives elsewhere
 * in the AST (collected at the end of the document by the footnote extension),
 * so TypstConverter attaches it to each reference before rendering; a
 * reference whose definition is missing renders to nothing.
 */
final class FootnoteRefRenderer extends AbstractTypstRenderer
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof FootnoteRef);

        /** @var Footnote|null $definition */
        $definition = $node->data->get('typst-footnote');

        if ($definition === null) {
            return '';
        }

        $content = $this->renderBlocks($definition, $children);

        if ($content === '') {
            return '';
        }

        return '#footnote' . $this->bracketize($content);
    }
}
