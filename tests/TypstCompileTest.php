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
 * Every temporary file written here (.typ, .png, .pdf) is removed in
 * tearDown, so a run never leaves litter behind.
 */
final class TypstCompileTest extends TestCase
{
    /** A 1x1 transparent PNG so #image("dot.png") has something to load. */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private string $bin = '';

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

        $base = $this->tempBase();
        $typPath = $this->writeTemp($base . '.typ', $rendered->getContent());
        $this->writePng($base . '.png');

        [$exitCode, $stderr] = $this->compile($typPath, $base . '.pdf');

        self::assertSame(0, $exitCode, 'typst compile failed: ' . $stderr);
        self::assertStringNotContainsStringIgnoringCase('error', $stderr);
        self::assertFileExists($base . '.pdf');
        self::assertGreaterThan(0, (int) \filesize($base . '.pdf'));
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

        $base = $this->tempBase();
        $typPath = $this->writeTemp($base . '.typ', $rendered->getContent());
        $this->writePng($base . '.png');

        [$exitCode, $stderr] = $this->compile($typPath, $base . '.pdf');

        self::assertSame(0, $exitCode, sprintf('typst compile failed for %s: %s', $text, $stderr));
        self::assertStringNotContainsStringIgnoringCase('error', $stderr);
        self::assertFileExists($base . '.pdf');
    }

    /**
     * A unique base name under the system temp dir; callers append the
     * extension. Everything created from it is tracked for cleanup.
     */
    private function tempBase(): string
    {
        return \sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'ctypst-' . \bin2hex(\random_bytes(8));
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
     * Run "typst compile input output" and return [exit code, stderr].
     *
     * @return array{0: int, 1: string}
     */
    private function compile(string $typPath, string $pdfPath): array
    {
        $process = new Process([$this->bin, 'compile', $typPath, $pdfPath], null, null, null, 120.0);
        $process->run();

        return [$process->getExitCode() ?? -1, $process->getErrorOutput()];
    }
}
