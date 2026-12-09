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
 * Escapes text so it can never be mistaken for Typst syntax.
 *
 * Two contexts exist, and they need different treatment:
 *
 * - Markup mode (plain document text): almost every punctuation character can
 *   start a heading, a list, a math expression, a link, a parameter or a
 *   comment, so nearly everything gets a backslash in front of it.
 * - String literals (the "..." arguments of #raw, #link, #image, ...): only
 *   the backslash and the double quote are special, everything else is taken
 *   literally, including newlines (Typst strings may span lines).
 *
 * When in doubt this class over-escapes: an extra backslash costs nothing in
 * the rendered output, a missing one turns your paragraph into a heading.
 */
final class Escaper
{
    /**
     * Every character that can change the meaning of markup mode text, mapped
     * to its escaped form. The backslash goes first because it is the escape
     * character itself, and "#" is doubled instead of backslashed, which is
     * how Typst itself writes it.
     *
     * @var array<string, string>
     */
    private const MARKUP_ESCAPES = [
        '\\' => '\\\\',
        '#' => '##',
        '*' => '\*',
        '_' => '\_',
        '`' => '\`',
        '$' => '\$',
        '<' => '\<',
        '>' => '\>',
        '@' => '\@',
        '[' => '\[',
        ']' => '\]',
        '~' => '\~',
        '=' => '\=',
        '-' => '\-',
        '+' => '\+',
        '/' => '\/',
        '(' => '\(',
        ')' => '\)',
        '{' => '\{',
        '}' => '\}',
        '"' => '\"',
    ];

    /**
     * The same set as a character class, for the "nothing unescaped survived"
     * checks in the tests.
     */
    public const MARKUP_SPECIALS = '\\#*_`$<>@[]~=+\/(){}"';

    /**
     * Escape text for use as plain markup (outside of any string literal).
     *
     * Newlines are left alone on purpose: they are structure, not syntax, and
     * smart quotes (or the lack thereof) survive exactly as written.
     */
    public function markup(string $text): string
    {
        $escaped = \preg_replace_callback(
            '/[\\\\#*_`$<>@\[\]~=+\/(){}"]/u',
            static fn (array $match): string => self::MARKUP_ESCAPES[$match[0]],
            $text,
        );

        // A line that starts with a digit followed by "." is an enum item in
        // Typst, so "1. Take off" would quietly become a numbered list. A dot
        // right after a digit is the only place a plain dot can bite, so we
        // escape exactly those and leave "3.14" looking like "3.14".
        return (string) \preg_replace('/(?<=\d)\./u', '\\.', $escaped);
    }

    /**
     * Escape text for use inside a double quoted Typst string literal.
     *
     * Only "\\" and "\"" are special in that context; newlines may stay
     * literal because Typst strings are allowed to span multiple lines.
     */
    public function string(string $s): string
    {
        return \str_replace(['\\', '"'], ['\\\\', '\\"'], $s);
    }
}
