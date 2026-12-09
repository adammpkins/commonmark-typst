<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst;

use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * Renders one AST node into Typst markup.
 *
 * Extends league/commonmark's own NodeRendererInterface (same method shape)
 * with one deliberate difference: the return type is a plain string, never
 * null. A node that renders to nothing returns '' and its parent decides what
 * to do with that. Inheriting also means our renderers can be registered with
 * Environment::addRenderer() like any league renderer.
 */
interface TypstNodeRendererInterface extends NodeRendererInterface
{
    /**
     * Render the node.
     *
     * @param ChildNodeRendererInterface $children Use this to render child
     *                                            nodes; it is the TypstRenderer
     *                                            itself, so you can also call
     *                                            its renderNode() on single nodes.
     */
    public function render(Node $node, ChildNodeRendererInterface $children): string;
}
