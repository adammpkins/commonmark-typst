<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Tests;

use Adammpkins\CommonMarkTypst\DroppedHtml;
use Adammpkins\CommonMarkTypst\Escaper;
use Adammpkins\CommonMarkTypst\RenderedTypst;
use Adammpkins\CommonMarkTypst\TypstConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * End to end tests for TypstConverter::convert(): Markdown in, Typst out.
 *
 * Every expectation below was derived by reading the bundled renderers, so a
 * failure means either a renderer changed its output or the expectation is
 * stale. The compile side (does a real Typst binary accept the output?) lives
 * in TypstCompileTest, which needs TYPST_BIN.
 */
final class ConverterTest extends TestCase
{
    private TypstConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new TypstConverter();
    }

    /**
     * Convert the markdown and compare the whole document byte for byte.
     * The expected value is given without the trailing newline, which
     * convert() always appends.
     */
    private function expect(string $markdown, string $expected): RenderedTypst
    {
        $rendered = $this->converter->convert($markdown);

        self::assertSame(
            $expected . "\n",
            $rendered->getContent(),
            sprintf('Conversion of %s did not match', var_export($markdown, true)),
        );

        return $rendered;
    }

    #[Test]
    public function rendersHeadingLevelsOneThroughSixWithLabels(): void
    {
        $expected = <<<'EOT'
= One <one>

== Two <two>

=== Three <three>

==== Four <four>

===== Five <five>

====== Six <six>
EOT;

        $this->expect("# One\n## Two\n### Three\n#### Four\n##### Five\n###### Six", $expected);
    }

    #[Test]
    public function appendsSuffixesToDuplicateHeadingSlugs(): void
    {
        $expected = <<<'EOT'
= Same <same>

= Same <same-1>

= Same <same-2>
EOT;

        $this->expect("# Same\n# Same\n# Same", $expected);
    }

    #[Test]
    public function rendersParagraphsAsPlainEscapedText(): void
    {
        $this->expect("Just a paragraph.\n\nSecond para.", "Just a paragraph.\n\nSecond para.");
    }

    #[Test]
    public function rendersEmphasisStrongStrikethroughAndNesting(): void
    {
        $this->expect(
            "*em* and **strong** and ~~gone~~ and ***both***\n\n*em **strong** em*",
            "#emph[em] and #strong[strong] and #strike[gone] and #emph[#strong[both]]\n\n#emph[em #strong[strong] em]",
        );
    }

    #[Test]
    public function rendersInlineCodeAsRawString(): void
    {
        $expected = <<<'EOT'
Use #raw("C:\\path\\to") and #raw("say \"hi\"") here.
EOT;

        $this->expect('Use `C:\path\to` and `say "hi"` here.', $expected);
    }

    #[Test]
    public function rendersCodeSpanContainingSingleBackticks(): void
    {
        // CommonMark only strips a leading and trailing space from a code span
        // when it has both, so the trailing space here survives into the raw
        // string.
        $this->expect('Span ``a `b` `` done', 'Span #raw("a `b` ") done');
    }

    #[Test]
    public function rendersFencedCodeWithLanguage(): void
    {
        $expected = <<<'EOT'
#raw(block: true, lang: "php", "$a = \"q\";
$b = '\\';
#hash")
EOT;

        $this->expect("```php\n\$a = \"q\";\n\$b = '\\';\n#hash\n```", $expected);
    }

    #[Test]
    public function rendersFencedCodeWithoutLanguage(): void
    {
        $this->expect("```\nplain\n```", '#raw(block: true, "plain")');
    }

    #[Test]
    public function rendersLongerFenceAroundShorterFence(): void
    {
        $expected = <<<'EOT'
#raw(block: true, "```
inner
```")
EOT;

        $this->expect("````\n```\ninner\n```\n````", $expected);
    }

    #[Test]
    public function rendersIndentedCodeBlock(): void
    {
        $expected = <<<'EOT'
#raw(block: true, "code one
code two")
EOT;

        $this->expect("    code one\n    code two", $expected);
    }

    #[Test]
    public function rendersBlockQuote(): void
    {
        $expected = <<<'EOT'
#quote(block: true)[
Quoted line second line
]
EOT;

        $this->expect("> Quoted line\n> second line", $expected);
    }

    #[Test]
    public function rendersBlockQuoteWithMultipleParagraphs(): void
    {
        // A ">" line by itself is a blank line inside ONE block quote, so the
        // two paragraphs share a single #quote call.
        $expected = <<<'EOT'
#quote(block: true)[
Para one

Para two
]
EOT;

        $this->expect("> Para one\n>\n> Para two", $expected);
    }

    #[Test]
    public function rendersTwoBlockQuotesWhenSeparatedByBlankLine(): void
    {
        // A real blank line (no ">") ends the first block quote, so the two
        // paragraphs become two sibling #quote calls.
        $expected = <<<'EOT'
#quote(block: true)[
Para one
]

#quote(block: true)[
Para two
]
EOT;

        $this->expect("> Para one\n\n> Para two", $expected);
    }

    #[Test]
    public function rendersBulletList(): void
    {
        $this->expect("- alpha\n- beta", '#list([alpha], [beta])');
    }

    #[Test]
    public function rendersOrderedListWithCustomStart(): void
    {
        $this->expect("3. three\n4. four", '#enum(start: 3, [three], [four])');
    }

    #[Test]
    public function rendersNestedLists(): void
    {
        $expected = <<<'EOT'
#list([
a

#list([b], [c])
], [d])
EOT;

        $this->expect("- a\n  - b\n  - c\n- d", $expected);
    }

    #[Test]
    public function rendersTaskListItems(): void
    {
        // The marker renders without a trailing space; the single space in
        // the output comes from the text node that follows it.
        $this->expect("- [x] done\n- [ ] todo", '#list([☑ done], [☐ todo])');
    }

    #[Test]
    public function rendersThematicBreak(): void
    {
        $this->expect('***', '#line(length: 100%)');
    }

    #[Test]
    public function rendersLinkWithTitle(): void
    {
        $this->expect('[site](https://x.example "My title")', '#link("https://x.example")[site]');
    }

    #[Test]
    public function rendersLinkWithUnderscoreAndParenInUrl(): void
    {
        $this->expect('[t](https://x.example/a_(b)_c)', '#link("https://x.example/a_(b)_c")[t]');
    }

    #[Test]
    public function rendersAnchorLinkAsLabelReference(): void
    {
        $this->expect(
            "# Intro\n\nGo to [section](#intro).",
            "= Intro <intro>\n\nGo to #link(<intro>)[section].",
        );
    }

    #[Test]
    public function rendersAutolinkWithoutBody(): void
    {
        $this->expect(
            'See <https://example.com/a?b=c#d> now.',
            'See #link("https://example.com/a?b=c#d") now.',
        );
    }

    #[Test]
    public function rendersEmailAutolink(): void
    {
        // An email autolink is a Link whose url is "mailto:..." and whose single
        // Text child repeats the bare address, so it keeps a visible body (the
        // "@" is escaped for markup mode).
        $this->expect('<user@example.com>', '#link("mailto:user@example.com")[user\@example.com]');
    }

    #[Test]
    public function rendersImageWithAltText(): void
    {
        $this->expect('![Alt text](img/pic.png)', '#image("img/pic.png", alt: "Alt text")');
    }

    #[Test]
    public function rendersImageWithEmptyAltText(): void
    {
        $this->expect('![](img/pic.png)', '#image("img/pic.png", alt: "")');
    }

    #[Test]
    public function rendersTableWithColumnAlignments(): void
    {
        $this->expect(
            "| Left | Center | Right |\n|:-----|:------:|------:|\n| a    | b      | c     |",
            '#table(columns: 3, align: (left, center, right), table.header([Left], [Center], [Right]), [a], [b], [c])',
        );
    }

    #[Test]
    public function rendersTableCellWithEscapedPipeHashAndDollar(): void
    {
        $this->expect(
            "| Cell |\n|:-----|\n| a\\|b #hash \$math |",
            '#table(columns: 1, align: (left), table.header([Cell]), [a|b \#hash \$math])',
        );
    }

    #[Test]
    public function rendersFootnoteAtItsReferencePoint(): void
    {
        $this->expect("Text here[^1]\n\n[^1]: The note", 'Text here#footnote[The note]');
    }

    #[Test]
    public function extractsFrontMatterAndKeepsItOutOfContent(): void
    {
        $rendered = $this->converter->convert("---\ntitle: Hello\n---\n\nBody here");

        self::assertSame(['title' => 'Hello'], $rendered->getFrontMatter());
        self::assertSame("Body here\n", $rendered->getContent());
    }

    #[Test]
    public function returnsNullFrontMatterWhenInputHasNone(): void
    {
        self::assertNull($this->converter->convert("# Top\n\nBody")->getFrontMatter());
    }

    #[Test]
    public function dropsRawHtmlByDefault(): void
    {
        $this->expect(
            "Before\n\n<div class=\"box\">\ninside\n</div>\n\nText <b>bold</b> more\n\nAfter",
            "Before\n\nText bold more\n\nAfter",
        );
    }

    #[Test]
    public function keepsRawHtmlAsEscapedTextWhenConfigured(): void
    {
        $markdown = "Before\n\n<div class=\"box\">\ninside\n</div>\n\nText <b>bold</b> more\n\nAfter";
        $content = (new TypstConverter(['html' => 'escape']))->convert($markdown)->getContent();

        // Every markup special in the tag gets a backslash, so the escaped
        // forms below are exactly what lands in the document. Note that the
        // escaped text still contains the raw "<div" substring (behind its
        // backslash), which is expected and fine.
        self::assertStringContainsString('\\<div class\\=\\"box\\"\\>', $content);
        self::assertStringContainsString('inside', $content);
        self::assertStringContainsString('Text \\<b\\>bold\\<\\/b\\> more', $content);
        self::assertStringContainsString('Before', $content);
        self::assertStringContainsString('After', $content);
    }

    #[Test]
    public function reportsDroppedBlockHtmlWithKindSnippetAndLine(): void
    {
        $rendered = $this->converter->convert("Before\n\n<div class=\"box\">\ninside\n</div>\n\nAfter");
        $dropped = $rendered->getDroppedHtml();

        self::assertCount(1, $dropped);
        self::assertSame(DroppedHtml::KIND_BLOCK, $dropped[0]->kind);
        self::assertSame("<div class=\"box\">\ninside\n</div>", $dropped[0]->html);
        self::assertSame(3, $dropped[0]->line);
    }

    #[Test]
    public function reportsDroppedInlineHtmlOnItsParagraphLine(): void
    {
        // Both tags of "<b>bold</b>" are separate inline nodes, so the drop
        // list carries one entry per tag, in source order.
        $rendered = $this->converter->convert("First line\n\nText <b>bold</b> more");
        $dropped = $rendered->getDroppedHtml();

        self::assertCount(2, $dropped);
        self::assertSame(DroppedHtml::KIND_INLINE, $dropped[0]->kind);
        self::assertSame('<b>', $dropped[0]->html);
        self::assertSame(3, $dropped[0]->line);
        self::assertSame('</b>', $dropped[1]->html);
        self::assertSame(3, $dropped[1]->line);
    }

    #[Test]
    public function reportsNoDroppedHtmlInEscapeMode(): void
    {
        $converter = new TypstConverter(['html' => 'escape']);
        $rendered = $converter->convert("Text <b>bold</b>\n\n<div class=\"box\">inside</div>");

        self::assertSame([], $rendered->getDroppedHtml());
    }

    #[Test]
    public function droppedHtmlDoesNotLeakBetweenConversions(): void
    {
        $first = $this->converter->convert("Keep <i>this</i>");
        $second = $this->converter->convert("Plain text only");
        $third = $this->converter->convert("Again <em>x</em>");

        self::assertCount(2, $first->getDroppedHtml());
        self::assertSame([], $second->getDroppedHtml());
        self::assertCount(2, $third->getDroppedHtml());
    }

    #[Test]
    public function capsLongDroppedHtmlAtTwoHundredCharacters(): void
    {
        $rendered = $this->converter->convert('<div data-x="' . \str_repeat('a', 300) . '">');
        $dropped = $rendered->getDroppedHtml();

        self::assertCount(1, $dropped);
        self::assertSame(201, \mb_strlen($dropped[0]->html));
        self::assertStringStartsWith('<div data-x="', $dropped[0]->html);
        self::assertStringEndsWith('…', $dropped[0]->html);
    }

    /**
     * Every character that can start Typst syntax, placed at line start or
     * mid line in a form where the markdown parser keeps it as literal text.
     * Each row is [markdown, expected escaped text without trailing newline].
     *
     * @return array<string, array{string, string}>
     */
    public static function hostileCharactersProvider(): array
    {
        return [
            'hash at line start' => ['#hash', '\\#hash'],
            'dollar at line start' => ['$math', '\\$math'],
            'at sign at line start' => ['@mention', '\\@mention'],
            'less than at line start' => ['<3 heart', '\\<3 heart'],
            'greater than mid line' => ['a > b', 'a \\> b'],
            'backslash mid line' => ['a\\b', 'a\\\\b'],
            'star at line start' => ['*star', '\\*star'],
            'underscore at line start' => ['_under', '\\_under'],
            'backtick mid line' => ['a ` b', 'a \\` b'],
            'tilde mid line' => ['a~b', 'a\\~b'],
            'open bracket at line start' => ['[open', '\\[open'],
            'close bracket mid line' => ['close]', 'close\\]'],
            'double quote mid line' => ['say "hi"', 'say \\"hi\\"'],
            'single quote mid line' => ["it's fine", "it\\'s fine"],
            'slash mid line' => ['a/b', 'a\\/b'],
            'equals at line start' => ['=equals', '\\=equals'],
            'plus at line start' => ['+plus', '\\+plus'],
            'minus at line start' => ['-dash', '\\-dash'],
            'caret at line start' => ['^sup', '\\^sup'],
            'percent at line start' => ['%off', '\\%off'],
            'digit dot at line start' => ['1.dot', '1\\.dot'],
            'digit dot mid line' => ['v1.2 release', 'v1\\.2 release'],
            'ellipsis' => ['wait...', 'wait\\.\\.\\.'],
        ];
    }

    #[DataProvider('hostileCharactersProvider')]
    #[Test]
    public function escapesEveryMarkupSpecialCharacter(string $markdown, string $expected): void
    {
        $content = $this->converter->convert($markdown)->getContent();

        self::assertSame(
            $expected . "\n",
            $content,
            sprintf('Conversion of %s did not match', var_export($markdown, true)),
        );

        // Strip every well formed escape (a backslash in front of exactly one
        // character), dropping escaped dots first so they cannot rejoin a
        // digit into a fake "digit dot" survivor. Whatever is left must not
        // contain a single character that could start Typst syntax.
        $leftover = (string) \preg_replace('/\\\\\./us', '', $content);
        $leftover = (string) \preg_replace('/\\\\./us', '', $leftover);
        $pattern = '/[' . \preg_quote(Escaper::MARKUP_SPECIALS, '/') . ']/u';

        self::assertSame(
            0,
            \preg_match($pattern, $leftover),
            sprintf('Unescaped specials survived in %s', $content),
        );
        self::assertSame(
            0,
            \preg_match('/\p{N}\./u', $leftover),
            sprintf('Unescaped digit dot survived in %s', $content),
        );
    }

    #[Test]
    public function contentAlwaysEndsWithExactlyOneNewline(): void
    {
        $samples = [
            '',
            'Just text',
            "# Head\n\nBody",
            "- a\n- b",
            "| H |\n|:-:|\n| x |",
            "```\ncode\n```",
        ];

        foreach ($samples as $sample) {
            $content = $this->converter->convert($sample)->getContent();

            self::assertNotSame('', $content, 'Content must never be empty');
            self::assertTrue(
                \str_ends_with($content, "\n"),
                sprintf('Missing trailing newline for %s', var_export($sample, true)),
            );
            self::assertFalse(
                \str_ends_with($content, "\n\n"),
                sprintf('Double trailing newline for %s', var_export($sample, true)),
            );
        }
    }

    #[Test]
    public function convertsEmptyInputToBareNewline(): void
    {
        $rendered = $this->converter->convert('');

        self::assertSame("\n", $rendered->getContent());
        self::assertNull($rendered->getFrontMatter());
    }
}
