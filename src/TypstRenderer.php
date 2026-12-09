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

/**
 * Walks the parsed AST and asks the registered node renderers for their share
 * of the output.
 *
 * One renderer per node class, looked up by exact class first and then up the
 * inheritance chain, so a renderer registered for Node::class acts as a catch
 * all. Nodes nobody claims fall back to "render my children", which keeps
 * unknown or custom nodes degrading gracefully instead of crashing.
 */
final class TypstRenderer implements ChildNodeRendererInterface
{
    /**
     * @var array<class-string<Node>, TypstNodeRendererInterface>
     */
    private array $renderers;

    /**
     * @param array<class-string<Node>, TypstNodeRendererInterface> $renderers
     */
    public function __construct(array $renderers)
    {
        $this->renderers = $renderers;
    }

    /**
     * Add or replace the renderer for a node class. This is the supported way
     * to customize output after construction:
     *
     *     $converter->getRenderer()->setRenderer(Heading::class, new MyHeading());
     *
     * @param class-string<Node> $nodeClass
     */
    public function setRenderer(string $nodeClass, TypstNodeRendererInterface $renderer): void
    {
        $this->renderers[$nodeClass] = $renderer;
    }

    /**
     * @param class-string<Node> $nodeClass
     */
    public function getRenderer(string $nodeClass): ?TypstNodeRendererInterface
    {
        return $this->renderers[$nodeClass] ?? null;
    }

    /**
     * {@inheritDoc}
     */
    public function renderNodes(iterable $nodes): string
    {
        $out = '';

        foreach ($nodes as $node) {
            $out .= $this->renderNode($node);
        }

        return $out;
    }

    /**
     * Render a single node.
     */
    public function renderNode(Node $node): string
    {
        $class = $node::class;

        while ($class !== false) {
            if (isset($this->renderers[$class])) {
                return $this->renderers[$class]->render($node, $this);
            }

            $class = \get_parent_class($class);
        }

        // Nobody claimed this node: show what is inside it.
        return $this->renderNodes($node->children());
    }

    /**
     * Separator between sibling blocks; Typst wants a blank line there.
     */
    public function getBlockSeparator(): string
    {
        return "\n\n";
    }

    /**
     * Separator between siblings inside a block; a space, like plain text.
     */
    public function getInnerSeparator(): string
    {
        return ' ';
    }
}
