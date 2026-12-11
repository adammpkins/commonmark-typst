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
use Adammpkins\CommonMarkTypst\Node\Citation;
use Adammpkins\CommonMarkTypst\Node\CitationItem;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * A citation becomes one #cite() per key:
 *
 *     [@doe]            #cite(<doe>);
 *     [@doe, p. 12]     #cite(<doe>, supplement: [p. 12]);
 *     [@a; @b]          #cite(<a>);#cite(<b>);
 *     [-@doe, p. 3]     (#cite(<doe>, form: "year");, p. 3)
 *     @doe              #cite(<doe>, form: "prose");
 *     [see @doe]        see #cite(<doe>);
 *
 * Every call ends in ";", which closes the embedded expression: without it a
 * "(" or ".x" right after the citation would be read as more code, and
 * "@doe(2020)" would try to call the citation like a function. Adjacent
 * calls still form one group, so "[@a; @b]" prints "(A 2020; B 2021)".
 *
 * Typst has no prefix argument, so a prefix is printed in front of the
 * citation ("see (Doe 2020)"). Keys that a Typst label literal cannot hold
 * ("weird/key", non-ASCII) go through label("...") instead of <...>.
 *
 * The document still needs a #bibliography() somewhere; adding it, and
 * checking the keys against it, is the caller's job (see CitedKey).
 */
final class CitationRenderer extends AbstractTypstRenderer
{
    /** Keys that are safe inside a <label> literal, and end like one. */
    private const LABEL_LITERAL = '/^[A-Za-z0-9_](?:[A-Za-z0-9_\-:.]*[A-Za-z0-9_\-])?$/';

    public function __construct(private readonly Escaper $escaper)
    {
    }

    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof Citation);

        $calls = [];
        $hasPrefix = false;

        foreach ($node->getItems() as $item) {
            $call = $this->cite($item);

            if ($item->prefix !== '') {
                $call = $this->escaper->markup($item->prefix) . ' ' . $call;
                $hasPrefix = true;
            }

            $calls[] = $call;
        }

        // Without prefixes the calls touch, which keeps them one group; a
        // prefix is words, and words want spaces around them.
        return \implode($hasPrefix ? ' ' : '', $calls);
    }

    private function cite(CitationItem $item): string
    {
        // Typst's year form prints a bare "2020" and ignores a supplement,
        // where Pandoc's [-@doe, p. 3] reads "(2020, p. 3)": the brackets and
        // the locator are written around it instead.
        if ($item->form === CitationItem::FORM_YEAR) {
            $locator = $item->locator !== '' ? ', ' . $this->escaper->markup($item->locator) : '';

            return '(#cite(' . $this->label($item->key) . ', form: "year");' . $locator . ')';
        }

        $arguments = [$this->label($item->key)];

        if ($item->locator !== '') {
            $arguments[] = 'supplement: [' . $this->escaper->markup($item->locator) . ']';
        }

        if ($item->form !== CitationItem::FORM_NORMAL) {
            $arguments[] = 'form: "' . $item->form . '"';
        }

        return '#cite(' . \implode(', ', $arguments) . ');';
    }

    private function label(string $key): string
    {
        if (\preg_match(self::LABEL_LITERAL, $key) === 1) {
            return '<' . $key . '>';
        }

        return 'label("' . $this->escaper->string($key) . '")';
    }
}
