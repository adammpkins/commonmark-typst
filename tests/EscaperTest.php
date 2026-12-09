<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Tests;

use Adammpkins\CommonMarkTypst\Escaper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the escaper. Every hostile string below must survive a trip
 * through markup() or string() and come back byte for byte, and nothing that
 * could start Typst syntax may be left unescaped in the result.
 *
 * The compile side of the story (does Typst actually read the output back as
 * plain text?) lives in EscaperProbeTest, which needs TYPST_BIN.
 */
final class EscaperTest extends TestCase
{
    private Escaper $escaper;

    protected function setUp(): void
    {
        $this->escaper = new Escaper();
    }

    /**
     * Hostile strings: everything that could turn into Typst syntax if left
     * alone. Kept deliberately ugly.
     *
     * @return array<string, array{string}>
     */
    public static function hostileStringsProvider(): array
    {
        return [
            'plain text stays put' => ['plain text stays put'],
            'single backslash' => ['Back\\slash'],
            'double backslash' => ['Double\\\\backslash'],
            'trailing backslash' => ['Trailing backslash\\'],
            'hash heading' => ['Hash #heading'],
            'double hash' => ['Double hash ##'],
            'set statement' => ['#set page: paper: "a4"'],
            'star emphasis' => ['*emphasis*'],
            'double star strong' => ['**strong**'],
            'underscore emphasis' => ['_emphasis_'],
            'snake case' => ['Snake_case_word'],
            'inline code' => ['`code`'],
            'double backticks' => ['``double `code` ticks``'],
            'math' => ['$math$'],
            'angle brackets' => ['<tag> and </tag>'],
            'at sign' => ['@mention'],
            'square brackets' => ['[brackets]'],
            'tilde' => ['~subscript~'],
            'equals heading' => ['= heading'],
            'minus list' => ['- list'],
            'plus enum' => ['+ enum'],
            'slash' => ['/division/'],
            'line comment' => ['// comment'],
            'block comment' => ['/* block comment */'],
            'parens' => ['(paren) and (nested (paren))'],
            'braces' => ['{brace}'],
            'double quote' => ['"quoted"'],
            'enum starter' => ['1. first item'],
            'version numbers' => ['2.5 released in 2026.12.09'],
            'http autolink bait' => ['http://example.com/path'],
            'https autolink bait' => ['https://example.com/a-b_c.d?q=1#frag'],
            'mixed emphasis' => ['*bold* and _italic_ together'],
            'code with quotes and backslash' => ['`with "quotes" and \\backslash`'],
            'every special at once' => ['All at once: \\ # * _ ` $ < > @ [ ] ~ = - + / " { } ( )'],
            'smart quotes stay straight' => ['Smart quotes "stay" as written'],
            'unicode' => ['Unicode émojis 🦅 falcon ñoño'],
            'line start equals' => ['=equals at line start'],
            'line start minus' => ['-minus at line start'],
            'line start plus' => ['+plus at line start'],
            'line start digit dot' => ['1.number at line start'],
            'tabs and spaces' => ["Tabs\tand   spaces"],
            'newline inside' => ["Newline\ninside"],
            'crlf inside' => ["CRLF\r\nline"],
            'apostrophes' => ["Apostrophe 'it' is fine"],
            'percent' => ['Percent 100% done'],
            'pipe' => ['Pipe | table'],
            'commas' => ['Comma, and , commas'],
            'colon' => ['Colon : label'],
            'misc punctuation' => ['; & ! ?'],
            'dashes' => ['--- triple dash and — em dash'],
            'nested containers' => ['(a [b {c} d] e)'],
            'raw call lookalike' => ['#raw("x") looks like a call'],
            'link lookalike' => ['#link("http://x.example")[y]'],
            'only hashes' => ['######'],
            'html entities' => ['&amp; &lt; entities'],
            'math-ish subscripts' => ['x^2 and y_1 math-ish'],
            'two enums on one line' => ['1. First 2. Second on one line'],
            'only specials' => ['Only specials: \\#*_`$<>@[]~=+\/(){}"'],
            'dots without digits' => ['a.b.c dots without digits stay'],
            'version triple' => ['9.9.9 versions'],
            'trailing backtick' => ['end with backtick `'],
            'leading backtick' => ['leading backtick `code'],
            'trailing quote' => ['quote at end "'],
            'backslash before newline' => ["backslash then newline\\\nafter"],
            'url with every letter' => ['https://sub.domain.example:8080/a/b?c=d&e=f#top'],
            'long run of stars' => ['***** five stars *****'],
            'backslash hash mix' => ['\\# mixed \\# again'],
        ];
    }

    #[DataProvider('hostileStringsProvider')]
    public function testMarkupRoundTrips(string $hostile): void
    {
        $escaped = $this->escaper->markup($hostile);

        self::assertSame(
            $hostile,
            self::unescapeMarkup($escaped),
            sprintf('markup() did not round-trip %s', var_export($hostile, true)),
        );
    }

    #[DataProvider('hostileStringsProvider')]
    public function testStringRoundTrips(string $hostile): void
    {
        $escaped = $this->escaper->string($hostile);

        self::assertSame(
            $hostile,
            self::unescapeString($escaped),
            sprintf('string() did not round-trip %s', var_export($hostile, true)),
        );
    }

    #[DataProvider('hostileStringsProvider')]
    public function testMarkupLeavesNoUnescapedSpecials(string $hostile): void
    {
        $escaped = $this->escaper->markup($hostile);

        // Remove every well formed escape (a backslash in front of exactly
        // one character). Whatever survives must not contain a single
        // character that could start syntax.
        $leftover = (string) \preg_replace('/\\\\./us', '', $escaped);
        $pattern = '/[' . \preg_quote(Escaper::MARKUP_SPECIALS, '/') . ']/u';

        self::assertSame(
            0,
            \preg_match($pattern, $leftover),
            sprintf('Unescaped specials survived in %s (from %s)', $escaped, var_export($hostile, true)),
        );
    }

    #[DataProvider('hostileStringsProvider')]
    public function testStringLeavesNoUnescapedQuotesOrBackslashes(string $hostile): void
    {
        $escaped = $this->escaper->string($hostile);
        $leftover = (string) \preg_replace('/\\\\./us', '', $escaped);

        self::assertSame(
            0,
            \preg_match('/[\\\\"]/', $leftover),
            sprintf('Unescaped quote or backslash survived in %s (from %s)', $escaped, var_export($hostile, true)),
        );
    }

    public function testExactMarkupEscapes(): void
    {
        self::assertSame('', $this->escaper->markup(''));
        self::assertSame('\#', $this->escaper->markup('#'));
        self::assertSame('\\\\', $this->escaper->markup('\\'));
        self::assertSame('\*', $this->escaper->markup('*'));
        self::assertSame('\_', $this->escaper->markup('_'));
        self::assertSame('\`', $this->escaper->markup('`'));
        self::assertSame('\$', $this->escaper->markup('$'));
        self::assertSame('\<', $this->escaper->markup('<'));
        self::assertSame('\>', $this->escaper->markup('>'));
        self::assertSame('\@', $this->escaper->markup('@'));
        self::assertSame('\[', $this->escaper->markup('['));
        self::assertSame('\]', $this->escaper->markup(']'));
        self::assertSame('\~', $this->escaper->markup('~'));
        self::assertSame('\=', $this->escaper->markup('='));
        self::assertSame('\-', $this->escaper->markup('-'));
        self::assertSame('\+', $this->escaper->markup('+'));
        self::assertSame('\/', $this->escaper->markup('/'));
        self::assertSame('\^', $this->escaper->markup('^'));
        self::assertSame('\%', $this->escaper->markup('%'));
        self::assertSame('\"', $this->escaper->markup('"'));
        self::assertSame("\'", $this->escaper->markup("'"));
        self::assertSame('1\\.', $this->escaper->markup('1.'));
        self::assertSame('a.b', $this->escaper->markup('a.b'));
        self::assertSame('3\\.14', $this->escaper->markup('3.14'));
        self::assertSame("a\nb", $this->escaper->markup("a\nb"));
        self::assertSame('(paren)', $this->escaper->markup('(paren)'));
        self::assertSame('{brace}', $this->escaper->markup('{brace}'));
        self::assertSame('x', $this->escaper->markup('x'));
    }

    public function testExactStringEscapes(): void
    {
        self::assertSame('', $this->escaper->string(''));
        self::assertSame('\"', $this->escaper->string('"'));
        self::assertSame('\\\\', $this->escaper->string('\\'));
        self::assertSame('a\\"b\\\\c', $this->escaper->string('a"b\c'));
        self::assertSame("# and \$ stay", $this->escaper->string("# and \$ stay"));
        self::assertSame("line1\nline2", $this->escaper->string("line1\nline2"));
    }

    /**
     * The inverse of Escaper::markup(), used to prove round trips. Valid
     * because the escaper only ever emits maximal escape units: a backslash
     * in front of exactly one other character.
     */
    private static function unescapeMarkup(string $s): string
    {
        return (string) \preg_replace_callback(
            '/\\\\(.)/us',
            static fn (array $match): string => $match[1],
            $s,
        );
    }

    /**
     * The inverse of Escaper::string().
     */
    private static function unescapeString(string $s): string
    {
        return (string) \preg_replace_callback(
            '/\\\\(.)/us',
            static fn (array $match): string => $match[1],
            $s,
        );
    }
}
