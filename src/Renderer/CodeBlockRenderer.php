<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst\Renderer;

use Adammpkins\CommonMarkTypst\Escaper;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Fenced and indented code blocks both become #raw(block: true, ...). The
 * code travels inside a string literal, so backslashes and quotes in the code
 * are escaped and can never break out of the block.
 *
 * One escape hatch: a fence whose info string is `typst` is emitted verbatim
 * when the converter was built with raw_typst: true. Off by default, in which
 * case such a fence is just ordinary code.
 */
final class CodeBlockRenderer extends AbstractTypstRenderer
{
    public function __construct(
        private readonly Escaper $escaper,
        private readonly bool $rawTypst,
    ) {
    }

    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        \assert($node instanceof FencedCode || $node instanceof IndentedCode);

        $code = \rtrim($node->getLiteral(), "\n");
        $lang = '';

        if ($node instanceof FencedCode) {
            $words = $node->getInfoWords();
            $lang = \trim($words[0] ?? '');
        }

        if ($node instanceof FencedCode && $this->rawTypst && \strcasecmp($lang, 'typst') === 0) {
            return $code;
        }

        $args = 'block: true';

        if ($lang !== '') {
            $args .= ', lang: "' . $this->escaper->string($lang) . '"';
        }

        return '#raw(' . $args . ', "' . $this->escaper->string($code) . '")';
    }
}
