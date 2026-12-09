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
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Links and autolinks share this renderer.
 *
 * league/commonmark models an autolink (<https://x.example>) as a Link whose
 * only child is a Text node repeating the URL verbatim, so "single Text child
 * equal to the URL" is the autolink test. Those render target-only, with no
 * body, because the URL is already the visible content.
 *
 * - [text](https://x.example)  ->  #link("https://x.example")[text]
 * - <https://x.example>        ->  #link("https://x.example")
 * - [section](#intro)          ->  #link(<intro>)[section]   (heading exists)
 * - [gone](#nope)              ->  #link("#nope")[gone]      (no such heading)
 */
final class LinkRenderer extends AbstractTypstRenderer
{
    public function __construct(private readonly Escaper $escaper)
    {
    }

    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof Link);

        $url = $node->getUrl();

        // A target that points at a heading slug becomes a label reference,
        // which is how Typst cross references work. "#" by itself is not a
        // label, so it stays an (odd but harmless) URL. A slug no heading
        // owns stays a URL too: Typst refuses to compile a reference to a
        // label that does not exist.
        if (\str_starts_with($url, '#') && \strlen($url) > 1) {
            $slug = \substr($url, 1);

            if (\array_key_exists($slug, $this->documentLabels($node))) {
                $target = '<' . $slug . '>';
            } else {
                $target = '"' . $this->escaper->string($url) . '"';
            }
        } else {
            $target = '"' . $this->escaper->string($url) . '"';
        }

        // An autolink carries the URL as its own single Text child; the URL is
        // already the visible content, so no body is emitted. A link with no
        // children at all is treated the same way.
        $first = $node->firstChild();

        if ($first === null || ($first instanceof Text && $first->next() === null && $first->getLiteral() === $url)) {
            return '#link(' . $target . ')';
        }

        return '#link(' . $target . ')[' . $this->renderInlines($node, $children) . ']';
    }

    /**
     * Walk up to the enclosing Document and hand back the set of heading
     * slugs assigned to it. Empty when the link floats outside a document
     * (a bare subtree fed to the renderer directly), in which case nothing
     * counts as a known label.
     *
     * @return array<string, bool>
     */
    private function documentLabels(Node $node): array
    {
        $current = $node->parent();

        while ($current !== null) {
            if ($current instanceof Document) {
                /** @var array<string, bool> $labels */
                $labels = $current->data->get('typst-labels', []);

                return $labels;
            }

            $current = $current->parent();
        }

        return [];
    }
}
