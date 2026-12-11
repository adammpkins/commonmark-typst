<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Parser;

use Adammpkins\CommonMarkTypst\Node\Citation;
use Adammpkins\CommonMarkTypst\Node\CitationItem;
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;

/**
 * In-text citations: a bare "@doe" in running text names the author in the
 * sentence ("Doe (2020) argues"), and "@doe [p. 12]" adds a locator.
 *
 * The "@" has to start a word. "adam@example.edu" is an email address, not a
 * citation of "example.edu", so an "@" right after a letter, digit or one of
 * the characters an email's local part uses is left alone. Code spans,
 * autolinks and "\@" never get here: their own parsers consume the "@" first.
 */
final class InTextCitationParser implements InlineParserInterface
{
    /** What may not sit right before the "@" of a citation. */
    private const WORD_BEFORE = '/^[\p{L}\p{N}_.\-+@]$/u';

    /**
     * The key, then optionally a locator in brackets ("@doe [p. 12]") that is
     * neither a link, a footnote, nor a citation group of its own.
     */
    private const IN_TEXT = '/^@(?<key>' . CitationSyntax::KEY . ')(?:(?<gap> ?)\[(?<locator>[^\[\]@^\s][^\[\]@]*)\](?![(\[]))?/u';

    public function getMatchDefinition(): InlineParserMatch
    {
        return InlineParserMatch::string('@');
    }

    public function parse(InlineParserContext $inlineContext): bool
    {
        $cursor = $inlineContext->getCursor();
        $before = $cursor->peek(-1);

        if ($before !== null && \preg_match(self::WORD_BEFORE, $before) === 1) {
            return false;
        }

        if (\preg_match(self::IN_TEXT, $cursor->getRemainder(), $match) !== 1) {
            return false;
        }

        $consumed = $match[0];
        $locator = $match['locator'] ?? '';

        // "@doe [ref]" where [ref] is a link the document defines keeps the
        // link: only the key is a citation.
        if ($locator !== '' && $inlineContext->getReferenceMap()->contains($locator)) {
            $consumed = '@' . $match['key'];
            $locator = '';
        }

        $line = CitationSyntax::lineOf($inlineContext);
        $cursor->advanceBy(\mb_strlen($consumed, 'UTF-8'));

        $item = new CitationItem(
            key: CitationSyntax::normalizeKey($match['key']),
            locator: CitationSyntax::squash($locator),
            form: CitationItem::FORM_PROSE,
        );
        $inlineContext->getContainer()->appendChild(new Citation([$item], $line, $consumed));

        return true;
    }
}
