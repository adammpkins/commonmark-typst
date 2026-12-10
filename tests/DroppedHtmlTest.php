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
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the DroppedHtml value: trimming and the 200 character cap
 * on the quoted snippet.
 */
final class DroppedHtmlTest extends TestCase
{
    #[Test]
    public function trimsWhitespaceAroundTheRawHtml(): void
    {
        $dropped = new DroppedHtml(DroppedHtml::KIND_BLOCK, "  <div>\n  \n</div>  ", 5);

        self::assertSame('block', $dropped->kind);
        self::assertSame("<div>\n  \n</div>", $dropped->html);
        self::assertSame(5, $dropped->line);
    }

    #[Test]
    public function keepsASnippetOfExactlyTwoHundredCharactersUntouched(): void
    {
        $html = \str_repeat('a', 200);
        $dropped = new DroppedHtml(DroppedHtml::KIND_INLINE, $html, null);

        self::assertSame($html, $dropped->html);
        self::assertNull($dropped->line);
    }

    #[Test]
    public function cutsLongerSnippetsAtTwoHundredCharactersWithAnEllipsis(): void
    {
        $dropped = new DroppedHtml(DroppedHtml::KIND_BLOCK, \str_repeat('b', 201), 1);

        self::assertSame(\str_repeat('b', 200) . '…', $dropped->html);
    }
}
