<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Parser;

use Adammpkins\CommonMarkTypst\Node\CitationItem;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Parser\InlineParserContext;

/**
 * The grammar both citation parsers share, following Pandoc's citation
 * syntax so Markdown written for Pandoc keeps working here.
 *
 * A key starts with a letter, digit or underscore and may contain
 * alphanumerics, underscores and internal punctuation (:.#$%&-+?<>~/), so
 * "@doe99." cites "doe99" and the period stays in the sentence. Anything
 * wilder goes in braces: "@{https://example.com/a?b}".
 *
 * @internal
 */
final class CitationSyntax
{
    /** A key as Pandoc spells it: no trailing punctuation, braces for the exotic ones. */
    public const KEY = '(?:\{[^{}]+\}|[\p{L}\p{N}_](?:[\p{L}\p{N}_]|[:.#$%&\-+?<>~\/](?=[\p{L}\p{N}_]))*)';

    /**
     * One item of a bracketed group: an optional prefix that ends in
     * whitespace, an optional "-" to suppress the author, the key, then the
     * rest (a locator after a comma or a space, or nothing).
     */
    private const ITEM = '/^\s*(?<prefix>(?:.*?\s)?)(?<minus>-?)@(?<key>' . self::KEY . ')(?<rest>(?:[,\s].*)?)$/su';

    /** An "@key" that starts a word, as a key that could be cited. */
    private const CITE_LIKE = '/(?:^|\s)-?@[\p{L}\p{N}_{]/u';

    /**
     * Parse the inside of "[...]" as a citation group: "@a; see @b, p. 3".
     * Null when any item is not a citation, so the brackets fall back to
     * being ordinary brackets (or a link).
     *
     * @return non-empty-list<CitationItem>|null
     */
    public static function parseGroup(string $body): ?array
    {
        $items = [];

        foreach (\explode(';', $body) as $raw) {
            if (\preg_match(self::ITEM, $raw, $match) !== 1) {
                return null;
            }

            $rest = \trim($match['rest']);
            if (\str_starts_with($rest, ',')) {
                $rest = \ltrim(\substr($rest, 1));
            }

            // "[see @a and @b]" names two sources without a ";" between them.
            // Guessing which is the locator would hide a key from the caller's
            // bibliography check, so the group is not a group at all.
            if (\preg_match(self::CITE_LIKE, $rest) === 1) {
                return null;
            }

            $items[] = new CitationItem(
                key: self::normalizeKey($match['key']),
                prefix: self::squash($match['prefix']),
                locator: self::squash($rest),
                form: $match['minus'] === '-' ? CitationItem::FORM_YEAR : CitationItem::FORM_NORMAL,
            );
        }

        // explode() always yields at least one piece, so a group that got
        // this far holds at least one item.
        return $items;
    }

    /**
     * "{https://x}" becomes "https://x"; plain keys pass through.
     */
    public static function normalizeKey(string $raw): string
    {
        if (\str_starts_with($raw, '{') && \str_ends_with($raw, '}')) {
            return \trim(\substr($raw, 1, -1));
        }

        return $raw;
    }

    /**
     * The source line the cursor sits on: the containing block's start line
     * plus the newlines before the cursor (a paragraph's inline text keeps
     * its line breaks). When the block has no start line (table cells), the
     * nearest ancestor that has one answers instead.
     */
    public static function lineOf(InlineParserContext $context): ?int
    {
        $cursor = $context->getCursor();
        $before = \mb_substr($cursor->getLine(), 0, $cursor->getPosition(), 'UTF-8');
        $container = $context->getContainer();

        for ($node = $container; $node !== null; $node = $node->parent()) {
            if ($node instanceof AbstractBlock && $node->getStartLine() !== null) {
                $offset = $node === $container ? \substr_count($before, "\n") : 0;

                return $node->getStartLine() + $offset;
            }
        }

        return null;
    }

    /**
     * Prefixes and locators are plain text: collapse runs of whitespace (soft
     * line breaks included) to one space and drop the backslash of a
     * Markdown escape ("\*" is a star), since the renderer escapes for Typst
     * on its own.
     */
    public static function squash(string $text): string
    {
        $text = (string) \preg_replace('/\\\\([!-\/:-@\[-`{-~])/u', '$1', $text);

        return \trim((string) \preg_replace('/\s+/u', ' ', $text));
    }

    private function __construct()
    {
    }
}
