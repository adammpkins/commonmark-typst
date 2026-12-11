<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst;

use Adammpkins\CommonMarkTypst\Node\HtmlWrapper;
use Adammpkins\HtmlTypst\Converter;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\NodeIterator;

/**
 * The seam to adammpkins/html-typst, used when the html option is "convert".
 *
 * Block HTML converts as one fragment. Inline HTML is harder: CommonMark hands
 * over every tag as its own node, with the Markdown between them as sibling
 * nodes. group() pairs the tags up again, and wrapperParts() asks html-typst
 * how a pair wraps its content by converting the open tag, a placeholder and
 * the close tag, then splitting the answer on the placeholder.
 */
final class HtmlBridge
{
    private const PLACEHOLDER = "\u{E000}";

    private const VOID_TAGS = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];

    private readonly Converter $converter;

    public function __construct()
    {
        $this->converter = new Converter();
    }

    public static function isAvailable(): bool
    {
        return \class_exists(Converter::class);
    }

    public function block(string $html): string
    {
        return \trim($this->converter->convertBlock($html)->typst);
    }

    public function inline(string $html): string
    {
        return $this->converter->convertInline($html)->typst;
    }

    /**
     * @return array{string, string}|null The Typst before and after the content, or null when the tag drops its content
     */
    public function wrapperParts(HtmlWrapper $wrapper): ?array
    {
        $typst = $this->converter->convertInline(
            $wrapper->getOpenTag() . self::PLACEHOLDER . '</' . $wrapper->getTagName() . '>',
        )->typst;

        $pieces = \explode(self::PLACEHOLDER, $typst);

        if (\count($pieces) !== 2) {
            // The tag drops its content (a script, say).
            return null;
        }

        return [$pieces[0], $pieces[1]];
    }

    /**
     * Regroup matching inline tags under HtmlWrapper nodes. Unpaired tags stay
     * as plain HtmlInline nodes and convert on their own.
     */
    public function group(Document $document): void
    {
        $parents = [];

        foreach (new NodeIterator($document) as $node) {
            foreach ($node->children() as $child) {
                if ($child instanceof HtmlInline) {
                    $parents[] = $node;
                    break;
                }
            }
        }

        foreach ($parents as $parent) {
            $this->groupChildren($parent);
        }
    }

    private function groupChildren(Node $parent): void
    {
        $children = [];

        foreach ($parent->children() as $child) {
            $children[] = $child;
        }

        // Frames of open wrappers; frame 0 is the parent itself.
        $containers = [$parent];
        $tags = [''];

        foreach ($children as $child) {
            $child->detach();
            $current = $containers[\count($containers) - 1];

            if (!$child instanceof HtmlInline) {
                $current->appendChild($child);
                continue;
            }

            $literal = \trim($child->getLiteral());

            if (\preg_match('/^<([A-Za-z][A-Za-z0-9-]*)(?:\s[^>]*)?>$/s', $literal, $m) === 1
                && !\str_ends_with($literal, '/>')
                && !\in_array(\strtolower($m[1]), self::VOID_TAGS, true)
            ) {
                $wrapper = new HtmlWrapper($literal, \strtolower($m[1]));
                $current->appendChild($wrapper);
                $containers[] = $wrapper;
                $tags[] = \strtolower($m[1]);
                continue;
            }

            if (\preg_match('/^<\/([A-Za-z][A-Za-z0-9-]*)\s*>$/', $literal, $m) === 1) {
                $index = \array_search(\strtolower($m[1]), $tags, true);

                if (\is_int($index) && $index > 0) {
                    // Close the matching wrapper; wrappers opened inside it
                    // and never closed end here too.
                    $containers = \array_slice($containers, 0, $index);
                    $tags = \array_slice($tags, 0, $index);
                    continue;
                }
            }

            $current->appendChild($child);
        }
    }
}
