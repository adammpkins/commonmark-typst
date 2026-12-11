<?php

declare(strict_types=1);

/*
 * This file is part of the commonmark-typst package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Adammpkins\CommonMarkTypst;

use Adammpkins\CommonMarkTypst\Node\Citation;
use Adammpkins\CommonMarkTypst\Parser\CitationGroupParser;
use Adammpkins\CommonMarkTypst\Parser\InTextCitationParser;
use Adammpkins\CommonMarkTypst\Renderer\BlockQuoteRenderer;
use Adammpkins\CommonMarkTypst\Renderer\CitationRenderer;
use Adammpkins\CommonMarkTypst\Renderer\CodeBlockRenderer;
use Adammpkins\CommonMarkTypst\Renderer\DocumentRenderer;
use Adammpkins\CommonMarkTypst\Renderer\EmphasisRenderer;
use Adammpkins\CommonMarkTypst\Renderer\FootnoteBackrefRenderer;
use Adammpkins\CommonMarkTypst\Renderer\FootnoteContainerRenderer;
use Adammpkins\CommonMarkTypst\Renderer\FootnoteRefRenderer;
use Adammpkins\CommonMarkTypst\Renderer\FootnoteRenderer;
use Adammpkins\CommonMarkTypst\Renderer\HeadingRenderer;
use Adammpkins\CommonMarkTypst\Node\HtmlWrapper;
use Adammpkins\CommonMarkTypst\Renderer\HtmlBlockRenderer;
use Adammpkins\CommonMarkTypst\Renderer\HtmlInlineRenderer;
use Adammpkins\CommonMarkTypst\Renderer\HtmlWrapperRenderer;
use Adammpkins\CommonMarkTypst\Renderer\ImageRenderer;
use Adammpkins\CommonMarkTypst\Renderer\InlineCodeRenderer;
use Adammpkins\CommonMarkTypst\Renderer\LinkRenderer;
use Adammpkins\CommonMarkTypst\Renderer\ListBlockRenderer;
use Adammpkins\CommonMarkTypst\Renderer\ListItemRenderer;
use Adammpkins\CommonMarkTypst\Renderer\NewlineRenderer;
use Adammpkins\CommonMarkTypst\Renderer\ParagraphRenderer;
use Adammpkins\CommonMarkTypst\Renderer\StrikethroughRenderer;
use Adammpkins\CommonMarkTypst\Renderer\StrongRenderer;
use Adammpkins\CommonMarkTypst\Renderer\TableCellRenderer;
use Adammpkins\CommonMarkTypst\Renderer\TableRenderer;
use Adammpkins\CommonMarkTypst\Renderer\TableRowRenderer;
use Adammpkins\CommonMarkTypst\Renderer\TaskListItemMarkerRenderer;
use Adammpkins\CommonMarkTypst\Renderer\TextRenderer;
use Adammpkins\CommonMarkTypst\Renderer\ThematicBreakRenderer;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ListItem;
use League\CommonMark\Extension\CommonMark\Node\Block\ThematicBreak;
use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Extension\CommonMark\Node\Inline\Emphasis;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\CommonMark\Node\Inline\Strong;
use League\CommonMark\Extension\ConfigurableExtensionInterface;
use League\CommonMark\Extension\Footnote\Node\Footnote;
use League\CommonMark\Extension\Footnote\Node\FootnoteBackref;
use League\CommonMark\Extension\Footnote\Node\FootnoteContainer;
use League\CommonMark\Extension\Footnote\Node\FootnoteRef;
use League\CommonMark\Extension\Strikethrough\Strikethrough;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableCell;
use League\CommonMark\Extension\Table\TableRow;
use League\CommonMark\Extension\TaskList\TaskListItemMarker;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\Config\ConfigurationBuilderInterface;
use Nette\Schema\Expect;

/**
 * The extension that wires every default node renderer into the environment
 * and declares the three config options this package understands:
 *
 * - html: "strip" (default) drops raw HTML, "escape" keeps it as visible text,
 *   "convert" turns it into Typst through adammpkins/html-typst
 * - raw_typst: true lets a fence tagged `typst` pass through verbatim
 * - citations: true parses Pandoc-style citations ("[@doe, p. 12]", "@doe")
 *   into #cite() calls
 *
 * The renderers are also kept in a map that TypstConverter hands to its
 * TypstRenderer, so the same instances serve both the league registry and our
 * walk of the AST.
 */
final class TypstExtension implements ConfigurableExtensionInterface
{
    public const HTML_STRIP = 'strip';

    public const HTML_ESCAPE = 'escape';

    public const HTML_CONVERT = 'convert';

    /**
     * @var array<class-string<Node>, TypstNodeRendererInterface>
     */
    private array $nodeRenderers = [];

    public function configureSchema(ConfigurationBuilderInterface $builder): void
    {
        $builder->addSchema('html', Expect::anyOf(self::HTML_STRIP, self::HTML_ESCAPE, self::HTML_CONVERT)->default(self::HTML_STRIP));
        $builder->addSchema('raw_typst', Expect::bool(false));
        $builder->addSchema('citations', Expect::bool(false));
    }

    public function register(EnvironmentBuilderInterface $environment): void
    {
        $config = $environment->getConfiguration();
        $htmlMode = (string) $config->get('html');
        $rawTypst = (bool) $config->get('raw_typst');
        $escaper = new Escaper();
        $bridge = null;

        if ($htmlMode === self::HTML_CONVERT) {
            if (!HtmlBridge::isAvailable()) {
                throw new \RuntimeException('The html option "convert" needs adammpkins/html-typst: composer require adammpkins/html-typst');
            }

            $bridge = new HtmlBridge();
            $this->registerNode($environment, HtmlWrapper::class, new HtmlWrapperRenderer($bridge));
        }

        // Blocks.
        $this->registerNode($environment, Document::class, new DocumentRenderer());
        $this->registerNode($environment, Heading::class, new HeadingRenderer());
        $this->registerNode($environment, Paragraph::class, new ParagraphRenderer());
        $this->registerNode($environment, BlockQuote::class, new BlockQuoteRenderer());
        $this->registerNode($environment, ListBlock::class, new ListBlockRenderer());
        $this->registerNode($environment, ListItem::class, new ListItemRenderer());
        $this->registerNode($environment, FencedCode::class, new CodeBlockRenderer($escaper, $rawTypst));
        $this->registerNode($environment, IndentedCode::class, new CodeBlockRenderer($escaper, $rawTypst));
        $this->registerNode($environment, ThematicBreak::class, new ThematicBreakRenderer());
        $this->registerNode($environment, HtmlBlock::class, new HtmlBlockRenderer($htmlMode, $escaper, $bridge));
        $this->registerNode($environment, Table::class, new TableRenderer());
        $this->registerNode($environment, TableRow::class, new TableRowRenderer());
        $this->registerNode($environment, TableCell::class, new TableCellRenderer());
        $this->registerNode($environment, Footnote::class, new FootnoteRenderer());
        $this->registerNode($environment, FootnoteContainer::class, new FootnoteContainerRenderer());

        // Inlines.
        $this->registerNode($environment, Text::class, new TextRenderer($escaper));
        $this->registerNode($environment, Emphasis::class, new EmphasisRenderer());
        $this->registerNode($environment, Strong::class, new StrongRenderer());
        $this->registerNode($environment, Strikethrough::class, new StrikethroughRenderer());
        $this->registerNode($environment, Code::class, new InlineCodeRenderer($escaper));
        $this->registerNode($environment, Newline::class, new NewlineRenderer());
        $this->registerNode($environment, Link::class, new LinkRenderer($escaper));
        $this->registerNode($environment, Image::class, new ImageRenderer($escaper));
        $this->registerNode($environment, HtmlInline::class, new HtmlInlineRenderer($htmlMode, $escaper, $bridge));
        $this->registerNode($environment, TaskListItemMarker::class, new TaskListItemMarkerRenderer());
        $this->registerNode($environment, FootnoteRef::class, new FootnoteRefRenderer());
        $this->registerNode($environment, FootnoteBackref::class, new FootnoteBackrefRenderer());
        $this->registerNode($environment, Citation::class, new CitationRenderer($escaper));

        // Citations are opt-in: with them on, a word-initial "@doe" stops
        // being literal text, and a Typst document that cites needs a
        // bibliography the caller provides. The group parser has to beat the
        // core "[" parser (priority 20); the in-text one only ever competes
        // with parsers that start somewhere else.
        if ((bool) $config->get('citations')) {
            $environment->addInlineParser(new CitationGroupParser(), 60);
            $environment->addInlineParser(new InTextCitationParser(), 45);
        }
    }

    /**
     * The default renderers, keyed by node class. Populated once register()
     * has run.
     *
     * @return array<class-string<Node>, TypstNodeRendererInterface>
     */
    public function getNodeRenderers(): array
    {
        return $this->nodeRenderers;
    }

    /**
     * @param class-string<Node> $nodeClass
     */
    private function registerNode(
        EnvironmentBuilderInterface $environment,
        string $nodeClass,
        TypstNodeRendererInterface $renderer,
    ): void {
        $this->nodeRenderers[$nodeClass] = $renderer;
        $environment->addRenderer($nodeClass, $renderer);
    }
}
