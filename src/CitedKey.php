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
 * One citation key the document uses, and the line it was cited on.
 *
 * Typst refuses to compile a citation whose key is missing from the
 * bibliography, and its error points at the generated .typ file, not at the
 * Markdown. This list lets a tool check the keys against its bibliography
 * first and tell the author "@doe on line 12 is not in refs.bib" instead.
 */
final readonly class CitedKey
{
    /**
     * @param string   $key  The citation key, exactly as written after the "@"
     * @param int|null $line The source line of the citation, when known
     */
    public function __construct(
        public string $key,
        public ?int $line,
    ) {
    }
}
