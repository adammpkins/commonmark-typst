<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Tests;

use Adammpkins\CommonMarkTypst\TypstConverter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The html: "convert" option, which hands raw HTML to adammpkins/html-typst.
 */
final class HtmlConvertTest extends TestCase
{
    private function convert(string $markdown): string
    {
        return (new TypstConverter(['html' => 'convert']))->convert($markdown)->getContent();
    }

    #[Test]
    public function convertsAnHtmlBlock(): void
    {
        self::assertSame("= Title\n", $this->convert("<h1>Title</h1>\n"));
    }

    #[Test]
    public function convertsABlockWithSeveralElements(): void
    {
        self::assertSame("#line(length: 100%)\n", $this->convert("<hr>\n"));
    }

    #[Test]
    public function convertsPairedInlineTagsAroundMarkdown(): void
    {
        self::assertSame(
            "A #strong[bold and #emph[slanted]] word.\n",
            $this->convert('A <b>bold and *slanted*</b> word.'),
        );
    }

    #[Test]
    public function convertsALinkWrappingMarkdown(): void
    {
        self::assertSame(
            "See #link(\"https://example.com\")[the `x` site] now.\n",
            \str_replace('#raw("x")', '`x`', $this->convert('See <a href="https://example.com">the `x` site</a> now.')),
        );
    }

    #[Test]
    public function convertsNestedInlineTags(): void
    {
        self::assertSame(
            "#strong[a #emph[b] c]\n",
            $this->convert('<b>a <i>b</i> c</b>'),
        );
    }

    #[Test]
    public function convertsVoidInlineTagsOnTheirOwn(): void
    {
        self::assertSame("one#linebreak()two\n", $this->convert('one<br>two'));
    }

    #[Test]
    public function convertsSuperscriptNextToText(): void
    {
        self::assertSame("x#super[2] and H#sub[2]O\n", $this->convert('x<sup>2</sup> and H<sub>2</sub>O'));
    }

    #[Test]
    public function dropsTheContentOfTagsThatNeverRender(): void
    {
        self::assertSame("a  b\n", $this->convert('a <script>alert(1)</script> b'));
    }

    #[Test]
    public function anUnclosedTagRunsToTheEndLikeInHtml(): void
    {
        self::assertSame("a #strong[ b]\n", $this->convert('a <b> b'));
    }

    #[Test]
    public function aStrayCloseTagIsHarmless(): void
    {
        self::assertSame("a  b\n", $this->convert('a </b> b'));
    }

    #[Test]
    public function escapeStaysTheBehaviourOfTheEscapeMode(): void
    {
        $content = (new TypstConverter(['html' => 'escape']))->convert('a <b>x</b>')->getContent();

        self::assertStringContainsString('\<b\>', $content);
    }

    #[Test]
    public function stripStaysTheDefault(): void
    {
        self::assertSame("a x\n", (new TypstConverter())->convert('a <b>x</b>')->getContent());
    }

    #[Test]
    public function convertModeRecordsNoDroppedHtml(): void
    {
        $result = (new TypstConverter(['html' => 'convert']))->convert('a <b>x</b>');

        self::assertSame([], $result->getDroppedHtml());
    }
}
