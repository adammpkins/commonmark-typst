<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Node;

use League\CommonMark\Node\Inline\AbstractInline;

/**
 * An inline HTML element that was written as separate tags in Markdown
 * ("<b>", some Markdown, "</b>"), regrouped so the tags and what sits between
 * them render together. Only built when the html option is "convert".
 */
final class HtmlWrapper extends AbstractInline
{
    /**
     * @param string $openTag The opening tag exactly as written ("<a href=\"x\">")
     * @param string $tagName The lower case tag name ("a")
     */
    public function __construct(
        private readonly string $openTag,
        private readonly string $tagName,
    ) {
        parent::__construct();
    }

    public function getOpenTag(): string
    {
        return $this->openTag;
    }

    public function getTagName(): string
    {
        return $this->tagName;
    }
}
