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
 * One piece of raw HTML the converter dropped from the output.
 *
 * Only the default html: "strip" mode drops anything, and every drop lands
 * here so a tool can tell an author what went missing and where, e.g. "raw
 * HTML on line 12 was removed". The snippet is short on purpose: enough to
 * spot the culprit, not enough to repeat the whole tag.
 */
final readonly class DroppedHtml
{
    public const KIND_BLOCK = 'block';

    public const KIND_INLINE = 'inline';

    /**
     * How many characters of the raw tag the snippet may quote before it
     * gets an ellipsis.
     */
    private const SNIPPET_LENGTH = 200;

    /**
     * Which node the HTML came from: self::KIND_BLOCK or self::KIND_INLINE.
     */
    public string $kind;

    /**
     * The raw HTML text, trimmed and capped at 200 characters (an ellipsis
     * marks the cut).
     */
    public string $html;

    /**
     * The source line the node started on, or null when it could not be
     * located in the input.
     */
    public ?int $line;

    /**
     * @param string   $kind Kind of node the HTML came from (self::KIND_BLOCK or self::KIND_INLINE)
     * @param string   $html Raw HTML text; stored trimmed and capped at 200 characters
     * @param int|null $line Source line the node started on, when known
     */
    public function __construct(string $kind, string $html, ?int $line)
    {
        $this->kind = $kind;
        $this->line = $line;

        $html = \trim($html);

        if (\mb_strlen($html) > self::SNIPPET_LENGTH) {
            $html = \mb_substr($html, 0, self::SNIPPET_LENGTH) . '…';
        }

        $this->html = $html;
    }
}
