<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Node;

/**
 * One cited source inside a citation: the key, plus whatever the author wrote
 * around it.
 *
 * In "[see @doe, p. 12]" the prefix is "see", the key is "doe" and the
 * locator is "p. 12". A "-@doe" in brackets suppresses the author and keeps
 * only the year (FORM_YEAR); a bare "@doe" in running text names the author
 * in the sentence (FORM_PROSE).
 */
final readonly class CitationItem
{
    /** "(Doe 2020)": the default, parenthetical form. */
    public const FORM_NORMAL = 'normal';

    /** "Doe (2020)": a bare @doe in running text. */
    public const FORM_PROSE = 'prose';

    /** "(2020)": a [-@doe] that suppresses the author. */
    public const FORM_YEAR = 'year';

    /**
     * @param string $key     The citation key, exactly as it appears in the bibliography
     * @param string $prefix  Text before the key inside the brackets ("see"), or ""
     * @param string $locator Text after the key ("p. 12"), the Typst supplement, or ""
     * @param string $form    self::FORM_NORMAL, self::FORM_PROSE or self::FORM_YEAR
     */
    public function __construct(
        public string $key,
        public string $prefix = '',
        public string $locator = '',
        public string $form = self::FORM_NORMAL,
    ) {
    }
}
