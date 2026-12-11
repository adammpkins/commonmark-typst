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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * Compile tests: they hand the converter's output to a real Typst binary and
 * demand a clean compile (exit code 0, no "error" on stderr). They stay out
 * of the way when no binary is around: set TYPST_BIN to the path of a typst
 * executable (0.14.x) to enable them.
 *
 * Each test compiles inside its own private temp directory: the .typ file,
 * the 1x1 dot.png it references and the pdf output all live there, and the
 * whole directory is removed in tearDown, so a run never leaves litter
 * behind.
 */
final class TypstCompileTest extends TestCase
{
    /** A 1x1 transparent PNG so #image("dot.png") has something to load. */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private string $bin = '';

    /** The private per-test temp directory, or null before it is created. */
    private ?string $tempDir = null;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        $bin = \getenv('TYPST_BIN');

        if ($bin === false || $bin === '') {
            self::markTestSkipped('TYPST_BIN is not set; skipping Typst compile tests.');
        }

        if (!\is_executable($bin)) {
            self::markTestSkipped(sprintf('TYPST_BIN (%s) is not an executable file.', $bin));
        }

        $this->bin = $bin;
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (\is_file($path)) {
                \unlink($path);
            }
        }

        $this->tempFiles = [];

        if ($this->tempDir !== null && \is_dir($this->tempDir)) {
            foreach (\glob($this->tempDir . \DIRECTORY_SEPARATOR . '*') ?: [] as $leftover) {
                if (\is_file($leftover)) {
                    \unlink($leftover);
                }
            }

            \rmdir($this->tempDir);
        }

        $this->tempDir = null;
    }

    #[Test]
    public function compilesDocumentUsingEveryFeature(): void
    {
        $markdown = <<<'MD'
---
title: Feature tour
---

# Feature tour

A paragraph with *emphasis*, **strong**, ~~strike~~ and `inline code`.

Hostile line: #hash $math @mention <3 a>b a\b a~b a`b "q" 'a' a/b =e +p -m 1.dot v1.2 wait... *star _under [open close]

- alpha
- beta
  - nested one
  - nested two
- [x] done task
- [ ] open task

3. first
4. second

> A quoted line
> continued here.

```php
$code = "quoted \" and \\ backslash";
# not a heading
```

| Name | Count | Align |
|:-----|:-----:|------:|
| a\|b | 3 | $x #y |

An [anchor](#feature-tour) and an <https://example.com/a?b=c#d> autolink.

An image ![tiny](dot.png) and a footnote[^1].

***

[^1]: A note with a #hash and $dollar.
MD;

        $rendered = (new TypstConverter())->convert($markdown);

        self::assertSame(['title' => 'Feature tour'], $rendered->getFrontMatter());

        $dir = $this->tempDir();
        $typPath = $this->writeTemp($dir . \DIRECTORY_SEPARATOR . 'document.typ', $rendered->getContent());
        $this->writePng($dir . \DIRECTORY_SEPARATOR . 'dot.png');

        [$exitCode, $stderr] = $this->compile($typPath, $dir . \DIRECTORY_SEPARATOR . 'document.pdf');

        self::assertSame(0, $exitCode, 'typst compile failed: ' . $stderr);
        self::assertStringNotContainsStringIgnoringCase('error', $stderr);
        self::assertFileExists($dir . \DIRECTORY_SEPARATOR . 'document.pdf');
        self::assertGreaterThan(0, (int) \filesize($dir . \DIRECTORY_SEPARATOR . 'document.pdf'));
    }

    #[Test]
    public function compilesEveryCitationShapeAgainstABibliography(): void
    {
        $markdown = <<<'MD'
# Sources

Parenthetical [@knuth1984], with a locator [@knuth1984, p. 12], two at once
[@knuth1984; @lamport1986], author suppressed [-@lamport1986], and in text
@lamport1986 [chap. 2] says so, as does @knuth1984. A prefix [see @{weird/key}].

Mail adam@example.edu or type `@knuth1984`; neither is a citation.
MD;

        $bib = <<<'BIB'
@book{knuth1984, author = {Knuth, Donald E.}, title = {The TeXbook}, publisher = {Addison-Wesley}, year = {1984}}
@book{lamport1986, author = {Lamport, Leslie}, title = {LaTeX}, publisher = {Addison-Wesley}, year = {1986}}
@misc{weird/key, author = {Doe, Jane}, title = {A Weird Key}, year = {2020}}
BIB;

        $rendered = (new TypstConverter(['citations' => true]))->convert($markdown);
        $source = $rendered->getContent()
            . "\n#bibliography(bytes(\"" . \str_replace(['\\', '"'], ['\\\\', '\\"'], $bib) . "\"), style: \"chicago-author-date\")\n";

        $dir = $this->tempDir();
        $typPath = $this->writeTemp($dir . \DIRECTORY_SEPARATOR . 'document.typ', $source);

        [$exitCode, $stderr] = $this->compile($typPath, $dir . \DIRECTORY_SEPARATOR . 'document.pdf');

        self::assertSame(0, $exitCode, 'typst compile failed: ' . $stderr);
        self::assertStringNotContainsStringIgnoringCase('error', $stderr);
        self::assertCount(8, $rendered->getCitedKeys());
    }

    /**
     * Single hostile strings, each kept single line and free of pipes,
     * newlines and "](" so it stays inert markdown in every placement below:
     * heading, paragraph, table cell, list item, link text, image alt and
     * footnote body.
     *
     * @return array<string, array{string}>
     */
    public static function hostileStringsProvider(): array
    {
        return [
            'hash' => ['#hash'],
            'dollar' => ['$math'],
            'at sign' => ['@mention'],
            'angle brackets' => ['<3 heart'],
            'greater than' => ['a>b'],
            'backslash' => ['a\\b'],
            'star' => ['*star'],
            'underscore' => ['_under'],
            'backtick' => ['a`b'],
            'tilde' => ['a~b'],
            'equals' => ['=equals'],
            'plus' => ['+plus'],
            'minus' => ['-dash'],
            'digit dot' => ['1.dot'],
            'double quote' => ['"quote'],
            'apostrophe' => ["'apos"],
            'slash' => ['a/b'],
            'open bracket' => ['[open'],
        ];
    }

    #[DataProvider('hostileStringsProvider')]
    #[Test]
    public function compilesHostileStringInEveryPlacement(string $text): void
    {
        $markdown = <<<MD
# Head {$text}

Para {$text}

| C1 | C2 |
|----|----|
| {$text} | x |

- item {$text}

[link {$text}](https://example.com)

![alt {$text}](dot.png)

Foot note[^1]

[^1]: note {$text}
MD;

        $rendered = (new TypstConverter())->convert($markdown);

        $dir = $this->tempDir();
        $typPath = $this->writeTemp($dir . \DIRECTORY_SEPARATOR . 'document.typ', $rendered->getContent());
        $this->writePng($dir . \DIRECTORY_SEPARATOR . 'dot.png');

        [$exitCode, $stderr] = $this->compile($typPath, $dir . \DIRECTORY_SEPARATOR . 'document.pdf');

        self::assertSame(0, $exitCode, sprintf('typst compile failed for %s: %s', $text, $stderr));
        self::assertStringNotContainsStringIgnoringCase('error', $stderr);
        self::assertFileExists($dir . \DIRECTORY_SEPARATOR . 'document.pdf');
    }

    /**
     * A unique private directory under the system temp dir, created on first
     * use in this test. The .typ file, dot.png and the pdf output all live
     * inside it, which is what lets #image("dot.png") resolve: Typst looks
     * for relative paths next to the input file.
     */
    private function tempDir(): string
    {
        if ($this->tempDir === null) {
            $dir = \sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'ctypst-' . \bin2hex(\random_bytes(8));
            \mkdir($dir, 0777, true);
            $this->tempDir = $dir;
        }

        return $this->tempDir;
    }

    private function writeTemp(string $path, string $content): string
    {
        \file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }

    private function writePng(string $path): void
    {
        $this->writeTemp($path, (string) \base64_decode(self::PNG_BASE64, true));
    }

    /**
     * Run "typst compile" with both the working directory and --root pinned
     * to the private temp dir, so relative paths in the document (dot.png)
     * resolve against it no matter where the suite is launched from. Returns
     * [exit code, stderr].
     *
     * @return array{0: int, 1: string}
     */
    private function compile(string $typPath, string $pdfPath): array
    {
        $dir = $this->tempDir();
        $process = new Process([$this->bin, 'compile', '--root', $dir, $typPath, $pdfPath], $dir, null, null, 120.0);
        $process->run();

        return [$process->getExitCode() ?? -1, $process->getErrorOutput()];
    }
}
