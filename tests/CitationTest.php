<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Tests;

use Adammpkins\CommonMarkTypst\CitedKey;
use Adammpkins\CommonMarkTypst\TypstConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Pandoc-style citations with the citations option on: every shape Pandoc
 * users reach for, and every "@" that must stay an "@" (email addresses,
 * code spans, escapes, links). The compile side lives in TypstCompileTest.
 */
final class CitationTest extends TestCase
{
    private TypstConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new TypstConverter(['citations' => true]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function shapesProvider(): array
    {
        return [
            'parenthetical' => ['As shown [@doe2020].', 'As shown #cite(<doe2020>);.'],
            'with a locator' => ['As shown [@doe2020, p. 12].', 'As shown #cite(<doe2020>, supplement: [p. 12]);.'],
            'locator after a space' => ['[@doe2020 chap. 3]', '#cite(<doe2020>, supplement: [chap. 3]);'],
            'two sources' => ['Both [@doe2020; @roe2021] agree.', 'Both #cite(<doe2020>);#cite(<roe2021>); agree.'],
            'two with locators' => [
                '[@doe2020, pp. 3-5; @roe2021, sec. 2]',
                '#cite(<doe2020>, supplement: [pp. 3\-5]);#cite(<roe2021>, supplement: [sec. 2]);',
            ],
            'author suppressed' => ['Doe says so [-@doe2020].', 'Doe says so (#cite(<doe2020>, form: "year");).'],
            'author suppressed, locator' => ['Doe says so [-@doe2020, p. 3].', 'Doe says so (#cite(<doe2020>, form: "year");, p. 3).'],
            'in text' => ['@doe2020 argues the point.', '#cite(<doe2020>, form: "prose"); argues the point.'],
            'in text with a locator' => [
                '@doe2020 [p. 33] argues.',
                '#cite(<doe2020>, supplement: [p. 33], form: "prose"); argues.',
            ],
            'in text, trailing period' => ['As argued by @doe2020.', 'As argued by #cite(<doe2020>, form: "prose");.'],
            'in text, internal punctuation' => ['See @doe:2020.a here.', 'See #cite(<doe:2020.a>, form: "prose"); here.'],
            'in text, parenthesis after' => ['@doe2020(x)', '#cite(<doe2020>, form: "prose");(x)'],
            'prefix' => ['[see @doe2020, chap. 2]', 'see #cite(<doe2020>, supplement: [chap. 2]);'],
            'prefixes in a group' => [
                '[see @doe2020; also @roe2021]',
                'see #cite(<doe2020>); also #cite(<roe2021>);',
            ],
            'braced key' => ['[@{https://example.com/a?b}]', '#cite(label("https://example.com/a?b"));'],
            'slash in key' => ['[@weird/key]', '#cite(label("weird/key"));'],
            'non-ASCII key' => ['[@müller2020]', '#cite(label("müller2020"));'],
            'in a heading' => ['# Since @doe2020', '= Since #cite(<doe2020>, form: "prose"); <since>'],
            'in emphasis' => ['*see [@doe2020]*', '#emph[see #cite(<doe2020>);]'],
            'escaped locator text' => ['[@doe2020, fig. \*3]', '#cite(<doe2020>, supplement: [fig. \*3]);'],
        ];
    }

    #[DataProvider('shapesProvider')]
    #[Test]
    public function rendersEveryCitationShape(string $markdown, string $expected): void
    {
        self::assertSame($expected . "\n", $this->converter->convert($markdown)->getContent());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function notCitationsProvider(): array
    {
        return [
            'email address' => ['Write to adam@example.edu today.', 'Write to #link("mailto:adam@example.edu")[adam\@example.edu] today.'],
            'email in brackets' => ['[mail adam@example.edu]', '\[mail #link("mailto:adam@example.edu")[adam\@example.edu]\]'],
            'code span' => ['Type `@doe2020` here.', 'Type #raw("@doe2020") here.'],
            'code span with brackets' => ['Type `[@doe2020]` here.', 'Type #raw("[@doe2020]") here.'],
            'escaped at sign' => ['Ping \@doe2020 now.', 'Ping \@doe2020 now.'],
            'lonely at sign' => ['Meet me @ noon.', 'Meet me \@ noon.'],
            'autolink' => ['<mailto:doe@example.edu>', '#link("mailto:doe@example.edu")'],
            'footnote' => ["Note[^1].\n\n[^1]: Plain.", 'Note#footnote[Plain.].'],
            'brackets without a key' => ['[draft]', '\[draft\]'],
        ];
    }

    #[DataProvider('notCitationsProvider')]
    #[Test]
    public function leavesEveryOtherAtSignAlone(string $markdown, string $expected): void
    {
        $rendered = $this->converter->convert($markdown);

        self::assertSame($expected . "\n", $rendered->getContent());
        self::assertSame([], $rendered->getCitedKeys());
    }

    #[Test]
    public function aBracketedCitationFollowedByAUrlIsALink(): void
    {
        $content = $this->converter->convert('[@doe2020](https://example.com)')->getContent();

        self::assertStringStartsWith('#link("https://example.com")[', $content);
        self::assertStringNotContainsString('#cite(<doe2020>);', $content);
    }

    #[Test]
    public function aShortcutReferenceTheDocumentDefinesStaysALink(): void
    {
        $rendered = $this->converter->convert("See [@doe2020].\n\n[@doe2020]: https://example.com/doe");

        self::assertSame("See #link(\"https://example.com/doe\")[#cite(<doe2020>, form: \"prose\");].\n", $rendered->getContent());
    }

    #[Test]
    public function twoKeysWithoutASemicolonAreNotGuessedIntoALocator(): void
    {
        $rendered = $this->converter->convert('[see @doe2020 and @roe2021]');

        self::assertSame(
            '\[see #cite(<doe2020>, form: "prose"); and #cite(<roe2021>, form: "prose");\]' . "\n",
            $rendered->getContent(),
        );
        self::assertSame(['doe2020', 'roe2021'], \array_map(static fn (CitedKey $k): string => $k->key, $rendered->getCitedKeys()));
    }

    #[Test]
    public function citationsAreOffByDefault(): void
    {
        $rendered = (new TypstConverter())->convert('As shown [@doe2020] by @roe2021.');

        self::assertSame('As shown \[\@doe2020\] by \@roe2021\.' . "\n", $rendered->getContent());
        self::assertSame([], $rendered->getCitedKeys());
    }

    #[Test]
    public function reportsEveryCitedKeyWithItsSourceLine(): void
    {
        $markdown = <<<'MD'
---
title: Lines
---

# Intro [@alpha]

A paragraph that runs
over two lines [@beta; @gamma, p. 2]
and a third with @delta.

| Source | Note |
|---|---|
| [@epsilon] | cell |

Text with a note[^n].

[^n]: Noted by @zeta.
MD;

        $cited = $this->converter->convert($markdown)->getCitedKeys();
        $pairs = \array_map(static fn (CitedKey $k): array => [$k->key, $k->line], $cited);

        self::assertSame(
            [
                ['alpha', 5],
                ['beta', 8],
                ['gamma', 8],
                ['delta', 9],
                ['epsilon', 13],
                ['zeta', 17],
            ],
            $pairs,
        );
    }

    #[Test]
    public function repeatedCitationsAreReportedEachTime(): void
    {
        $cited = $this->converter->convert("[@doe2020]\n\nAgain [@doe2020, p. 4].")->getCitedKeys();

        self::assertCount(2, $cited);
        self::assertSame(1, $cited[0]->line);
        self::assertSame(3, $cited[1]->line);
    }
}
