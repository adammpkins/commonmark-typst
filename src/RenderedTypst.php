<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst;

/**
 * The result of a conversion: Typst markup, any front matter that was found
 * at the top of the Markdown input, and a record of the raw HTML that was
 * dropped from the output in html: "strip" mode.
 *
 * The front matter is whatever the front matter extension parsed out of the
 * document. With no YAML parser installed it is the raw text between the
 * "---" fences; if you install symfony/yaml or ext-yaml it becomes an array.
 * Either way, treat it as data, not as markup.
 */
final class RenderedTypst
{
    /**
     * @param string            $content     The rendered Typst markup (never empty; ends with a newline)
     * @param mixed             $frontMatter Parsed front matter, or null when the input had none
     * @param list<DroppedHtml> $droppedHtml Raw HTML pieces dropped in html: "strip" mode, in source order
     * @param list<CitedKey>    $citedKeys   Keys the document cites (citations option), in source order
     */
    public function __construct(
        private readonly string $content,
        private readonly mixed $frontMatter = null,
        private readonly array $droppedHtml = [],
        private readonly array $citedKeys = [],
    ) {
    }

    /**
     * The Typst markup, ready to be written to a .typ file or compiled.
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * Front matter from the top of the document, or null.
     *
     * @return mixed
     */
    public function getFrontMatter(): mixed
    {
        return $this->frontMatter;
    }

    /**
     * The raw HTML pieces dropped from the output in html: "strip" mode, in
     * source order. Empty when nothing was dropped, and always empty in
     * escape mode.
     *
     * @return list<DroppedHtml>
     */
    public function getDroppedHtml(): array
    {
        return $this->droppedHtml;
    }

    /**
     * Every citation key the document uses, one entry per citation, in
     * source order, so a caller can check them against its bibliography
     * before Typst does (Typst refuses to compile a key it cannot find).
     * Always empty unless the citations option is on.
     *
     * @return list<CitedKey>
     */
    public function getCitedKeys(): array
    {
        return $this->citedKeys;
    }

    public function __toString(): string
    {
        return $this->content;
    }
}
