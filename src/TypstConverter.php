<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst;

use Adammpkins\CommonMarkTypst\Util\PlainText;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\Footnote\Node\Footnote;
use League\CommonMark\Extension\Footnote\Node\FootnoteRef;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\NodeIterator;
use League\CommonMark\Parser\MarkdownParser;

/**
 * The front door of the package: Markdown in, Typst out.
 *
 *     $converter = new TypstConverter();
 *     $typst     = $converter->convert($markdown);
 *     file_put_contents('out.typ', $typst->getContent());
 *
 * Mirrors league/commonmark's CommonMarkConverter closely: same config array
 * in the constructor, one convert() call, an object back.
 */
final class TypstConverter
{
    private Environment $environment;

    private MarkdownParser $parser;

    private TypstRenderer $typstRenderer;

    /**
     * @param array<string, mixed> $config See TypstExtension for the options
     *                                     this package adds (html, raw_typst);
     *                                     everything league/commonmark
     *                                     understands is passed through.
     */
    public function __construct(array $config = [])
    {
        $this->environment = new Environment($config);

        $typstExtension = new TypstExtension();
        $this->environment->addExtension(new CommonMarkCoreExtension());
        $this->environment->addExtension(new GithubFlavoredMarkdownExtension());
        $this->environment->addExtension(new FootnoteExtension());
        $this->environment->addExtension(new FrontMatterExtension());
        $this->environment->addExtension($typstExtension);

        // Force the extensions to register their parts so the renderer map is
        // populated before we hand it over.
        $this->environment->getBlockStartParsers();

        $this->parser = new MarkdownParser($this->environment);
        $this->typstRenderer = new TypstRenderer($typstExtension->getNodeRenderers());
    }

    /**
     * Convert a Markdown document to Typst markup.
     */
    public function convert(string $markdown): RenderedTypst
    {
        $document = $this->parser->parse($markdown);
        $this->prepareDocument($document);

        $content = (string) \preg_replace('/\s+$/u', '', $this->typstRenderer->renderNode($document));
        $frontMatter = $document->data->get('front_matter', null);

        return new RenderedTypst($content . "\n", $frontMatter);
    }

    /**
     * The underlying environment, for advanced users who want to poke at
     * parsers, listeners or config after construction.
     */
    public function getEnvironment(): Environment
    {
        return $this->environment;
    }

    /**
     * The renderer doing the AST walk. Use setRenderer() on it to add or
     * replace the renderer for any node class:
     *
     *     $converter->getRenderer()->setRenderer(Heading::class, new MyHeading());
     */
    public function getRenderer(): TypstRenderer
    {
        return $this->typstRenderer;
    }

    /**
     * Two small pre-passes over the parsed tree:
     *
     * - give every heading a unique slug (league's slug normalizer already
     *   hands out "-1", "-2" suffixes per document), stored on the node for
     *   the heading renderer to turn into a <label>, and collect all of them
     *   on the Document so links can tell real labels from typos;
     * - attach each footnote definition to its references, so the reference
     *   can render #footnote[...] right where the [^id] sits in the text.
     */
    private function prepareDocument(Document $document): void
    {
        $normalizer = $this->environment->getSlugNormalizer();
        $footnotes = [];
        $labels = [];

        foreach (new NodeIterator($document) as $node) {
            if ($node instanceof Footnote) {
                $footnotes[$node->getReference()->getLabel()] = $node;
            }
        }

        foreach (new NodeIterator($document) as $node) {
            if ($node instanceof Heading) {
                $slug = $normalizer->normalize(PlainText::of($node));

                if ($slug !== '') {
                    $node->data->set('typst-slug', $slug);
                    $labels[$slug] = true;
                }
            } elseif ($node instanceof FootnoteRef) {
                $label = $node->getReference()->getLabel();

                if (isset($footnotes[$label])) {
                    $node->data->set('typst-footnote', $footnotes[$label]);
                }
            }
        }

        // The labels this document actually defines, keyed by slug. Typst
        // refuses to compile a reference to a label that does not exist, so
        // the link renderer only takes the #link(<slug>) form for slugs in
        // this set.
        $document->data->set('typst-labels', $labels);
    }
}
