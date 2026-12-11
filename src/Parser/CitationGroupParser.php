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
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;

/**
 * Bracketed citations: "[@doe]", "[@doe, p. 12]", "[@a; @b]",
 * "[see @doe, chap. 2]" and "[-@doe]".
 *
 * Runs before the core bracket parser and backs off whenever the brackets
 * are something else: a link ("[@doe](url)", "[@doe][ref]", or a shortcut
 * reference the document defines), a footnote, or text that only mentions an
 * "@" in passing ("[mail me at a@b.c]").
 */
final class CitationGroupParser implements InlineParserInterface
{
    /**
     * Brackets with no nested brackets inside, holding at least one "@",
     * and not followed by the "(" or "[" that would make them a link.
     */
    private const GROUP = '/^\[(?<body>[^\[\]^][^\[\]]*)\](?![(\[])/u';

    public function getMatchDefinition(): InlineParserMatch
    {
        return InlineParserMatch::string('[');
    }

    public function parse(InlineParserContext $inlineContext): bool
    {
        $cursor = $inlineContext->getCursor();

        if (\preg_match(self::GROUP, $cursor->getRemainder(), $match) !== 1 || !\str_contains($match['body'], '@')) {
            return false;
        }

        // A shortcut reference link ("[@doe]" with "[@doe]: https://..."
        // defined below) stays a link: the author asked for one.
        if ($inlineContext->getReferenceMap()->contains($match['body'])) {
            return false;
        }

        $items = CitationSyntax::parseGroup($match['body']);
        if ($items === null) {
            return false;
        }

        $line = CitationSyntax::lineOf($inlineContext);
        $cursor->advanceBy(\mb_strlen($match[0], 'UTF-8'));
        $inlineContext->getContainer()->appendChild(new Citation($items, $line, $match[0]));

        return true;
    }
}
