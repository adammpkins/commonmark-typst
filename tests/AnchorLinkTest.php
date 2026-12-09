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
use PHPUnit\Framework\TestCase;

/**
 * In-document anchors only become #link(<label>) references when some
 * heading actually owns that label: Typst refuses to compile a reference
 * to a label that does not exist. Anything else stays a plain string URL.
 */
final class AnchorLinkTest extends TestCase
{
    private TypstConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new TypstConverter();
    }

    public function testExistingHeadingAnchorBecomesALabelReference(): void
    {
        $content = $this->converter->convert("# Intro\n\nSee [it](#intro).\n")->getContent();

        self::assertStringContainsString('#link(<intro>)[', $content);
        self::assertStringNotContainsString('"#intro"', $content);
    }

    public function testMissingHeadingAnchorStaysAStringUrl(): void
    {
        $content = $this->converter->convert("# Intro\n\nSee [it](#nope).\n")->getContent();

        self::assertStringContainsString('#link("#nope")[', $content);
        self::assertStringNotContainsString('<nope>', $content);
    }
}
