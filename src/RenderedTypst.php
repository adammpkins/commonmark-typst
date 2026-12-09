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
 * The result of a conversion: Typst markup plus any front matter that was
 * found at the top of the Markdown input.
 *
 * The front matter is whatever the front matter extension parsed out of the
 * document. With no YAML parser installed it is the raw text between the
 * "---" fences; if you install symfony/yaml or ext-yaml it becomes an array.
 * Either way, treat it as data, not as markup.
 */
final class RenderedTypst
{
    /**
     * @param string $content     The rendered Typst markup (never empty; ends with a newline)
     * @param mixed  $frontMatter Parsed front matter, or null when the input had none
     */
    public function __construct(
        private readonly string $content,
        private readonly mixed $frontMatter = null,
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

    public function __toString(): string
    {
        return $this->content;
    }
}
