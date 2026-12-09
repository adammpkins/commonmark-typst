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
 * - Markup mode (plain document text): punctuation can start headings, lists,
 *   math, links, references, raw spans, comments and code expressions, and
 *   straight quotes get smartened away by the typographer in you. Every one
 *   of those characters gets a backslash in front of it.
 * - String literals (the "..." arguments of #raw, #link, #image, ...): only
 *   the backslash and the double quote are special, everything else is taken
 *   literally, including newlines (Typst strings may span lines).
 *
 * Every mapping below was verified against Typst 0.14.2 by compiling the
 * escaped form and reading the text back out with `typst query`. When in
 * doubt this class over-escapes: an extra backslash costs nothing in the
 * rendered output, a missing one turns your paragraph into a heading.
 */
final class Escaper
{
    /**
     * Every character that can change the meaning of markup mode text, mapped
     * to its escaped form. Notes on the odd ones:
     *
     * - "#" must be backslashed, not doubled: in Typst 0.14 a bare "#" enters
     *   code mode and "##" is a hard error, while "\#" is a literal hash.
     * - "~" is a non-breaking space in markup mode, so it would quietly turn
     *   "a~b" into "a b" without the backslash.
     * - "'" and """ are eaten by smart punctuation (they become curly quotes
     *   or vanish from the text stream); backslashing keeps them straight.
     * - "^" starts a superscript and "%" is the comment introducer, so both
     *   stay put as well.
     *
     * @var array<string, string>
     */
    private const MARKUP_ESCAPES = [
        '\\' => '\\\\',
        '#' => '\#',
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
        '^' => '\^',
        '%' => '\%',
        '"' => '\"',
        "'" => "\'",
    ];

    /**
     * The same set as a plain string, for the "nothing unescaped survived"
     * checks in the tests. Dots are deliberately absent from this flat list:
     * they are only escaped in the shapes where they can start syntax (see
     * markup()), so a bare dot in the output is legal and must not count as
     * a survivor.
     */
    public const MARKUP_SPECIALS = '\\' . '#*_`$<>@[]~=+-/' . '^%"' . "'";

    /**
     * Escape text for use as plain markup (outside of any string literal).
     *
     * Newlines are left alone on purpose: they are structure, not syntax, and
     * a line that starts with "=", "-", "+" or "digit." would otherwise
     * become a heading or a list.
     *
     * Dots get a backslash only where they can actually change the meaning:
     * right after a digit they may start an enum item ("1."), and next to
     * another dot they get smartened into an ellipsis glyph ("...").
     * Everywhere else a dot is inert, so "a.b" stays exactly as written.
     * This method is for text content only: link targets and image paths
     * travel inside string literals and must never see these backslashes.
     */
    public function markup(string $text): string
    {
        $escaped = (string) \preg_replace_callback(
            '/[\\\\#*_`$<>@\[\]~=+\/^%"\'-]/u',
            static fn (array $match): string => self::MARKUP_ESCAPES[$match[0]],
            $text,
        );

        return (string) \preg_replace_callback(
            '/(?<=\p{N})\.|\.(?=\.)|(?<=\.)\./u',
            static fn (): string => '\\.',
            $escaped,
        );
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
