<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Util;

use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\NodeIterator;

/**
 * Extracts the raw readable text out of a subtree, ignoring structure.
 *
 * Used where a value must be plain data rather than markup: heading slugs and
 * image alt text.
 */
final class PlainText
{
    private function __construct()
    {
    }

    public static function of(Node $node): string
    {
        $out = '';

        foreach (new NodeIterator($node) as $child) {
            if ($child instanceof Text) {
                $out .= $child->getLiteral();
            }
        }

        return $out;
    }
}
