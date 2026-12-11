# commonmark-typst

![CI](https://github.com/adammpkins/commonmark-typst/actions/workflows/ci.yml/badge.svg)
![Packagist Version](https://img.shields.io/packagist/v/adammpkins/commonmark-typst)
![Packagist License](https://img.shields.io/packagist/l/adammpkins/commonmark-typst)

A [league/commonmark](https://commonmark.thephpleague.com/) renderer that turns Markdown into [Typst](https://typst.app/) markup. You bring the Markdown, it brings the typesetting, and nobody has to remember how LaTeX spells a non-breaking space.

## Why

There was no PHP Markdown-to-Typst renderer, so this one exists now. It parses Markdown with league/commonmark (CommonMark core plus GFM tables, strikethrough, task lists, autolinks, footnotes and front matter) and walks the resulting AST with its own renderers, emitting Typst that compiles cleanly.

## Install

```bash
composer require adammpkins/commonmark-typst
```

Requires PHP 8.3 or newer.

## Quick start

```php
<?php

use Adammpkins\CommonMarkTypst\TypstConverter;

$converter = new TypstConverter();
$typst     = $converter->convert($markdown);

file_put_contents('out.typ', $typst->getContent());

// Front matter from the top of the document, or null when there was none.
$frontMatter = $typst->getFrontMatter();
```

The three config options this package adds go in the same constructor array; everything league/commonmark understands is passed straight through to its `Environment`:

```php
<?php

use Adammpkins\CommonMarkTypst\TypstConverter;

$converter = new TypstConverter([
    'html' => 'escape',   // 'strip' (default) drops raw HTML, 'escape' shows it as text, 'convert' turns it into Typst
    'raw_typst' => true,  // let ```typst fences pass through verbatim
    'citations' => true,  // turn Pandoc-style [@key] citations into #cite() (see below)
]);
```

## Converting raw HTML

With `html` set to `'convert'`, raw HTML is rendered as Typst by [adammpkins/html-typst](https://github.com/adammpkins/html-typst) instead of being dropped or shown as text. The package is optional, so install it yourself:

```bash
composer require adammpkins/html-typst
```

```php
$converter = new TypstConverter(['html' => 'convert']);

$converter->convert('Press <kbd>Ctrl</kbd> and <b>hold *tight*</b>.')->getContent();
// Press #box(...)[#raw("Ctrl")] and #strong[hold #emph[tight]].
```

HTML blocks convert as one fragment each. Inline tags arrive from the Markdown parser one tag at a time, so matching open and close tags are regrouped and the Markdown between them renders as usual inside the converted element; an open tag without a close tag wraps the rest of its parent, as in a browser. Tags that never render (`script`, `style`, `iframe`, forms) vanish with their content. In this mode `getDroppedHtml()` stays empty. Without the package installed, `html: 'convert'` throws when the converter is built.

A block of HTML that Markdown splits around a blank line (a `<details>` with Markdown inside) converts piece by piece, so the wrapper tags of such a split do not take effect.

## Citations

With `'citations' => true`, the citation syntax Pandoc users already type becomes Typst citations:

| Markdown | Typst | Reads (author-date) |
|---|---|---|
| `[@doe2020]` | `#cite(<doe2020>);` | (Doe 2020) |
| `[@doe2020, p. 12]` | `#cite(<doe2020>, supplement: [p. 12]);` | (Doe 2020, p. 12) |
| `[@doe2020; @roe2021]` | `#cite(<doe2020>);#cite(<roe2021>);` | (Doe 2020; Roe 2021) |
| `[-@doe2020]` | `(#cite(<doe2020>, form: "year");)` | (2020) |
| `[-@doe2020, p. 12]` | `(#cite(<doe2020>, form: "year");, p. 12)` | (2020, p. 12); Typst's year form drops a supplement, so the locator is written beside it |
| `@doe2020` | `#cite(<doe2020>, form: "prose");` | Doe (2020) |
| `@doe2020 [p. 12]` | `#cite(<doe2020>, supplement: [p. 12], form: "prose");` | Doe (2020, p. 12) |
| `[see @doe2020]` | `see #cite(<doe2020>);` | see (Doe 2020) |
| `[@{https://example.com/x}]` | `#cite(label("https://example.com/x"));` | keys a `<label>` cannot hold go through `label()` |

Keys follow Pandoc: a letter, digit or underscore, then alphanumerics, underscores and internal punctuation (`:.#$%&-+?<>~/`), so the period in "as @doe2020." stays in the sentence. Anything else goes in braces.

What stays an `@`: email addresses (`adam@example.edu`; an `@` right after a letter, digit, `.`, `-`, `+` or `_` never starts a citation), code spans, autolinks, `\@doe` (the escape hatch for a literal handle), brackets followed by `(` or `[` (those are links), and a bracket whose label the document defines as a reference link. `[see @a and @b]` names two sources without a `;` between them, so it is not guessed into a locator: both become in-text citations inside ordinary brackets. Prefixes and locators are plain text. Typst's `#cite` has no prefix argument, so a prefix prints in front of the citation.

The option is off by default, because it changes what a word-initial `@` means and a document that cites needs a bibliography. Adding the `#bibliography(...)` call (Typst takes a path or `bytes` of a `.bib` or Hayagriva `.yml` file) is up to you, and so is checking the keys: Typst refuses to compile a key its bibliography lacks, and its error points at the generated `.typ`. The result lists every key with the Markdown line it was cited on, so you can say it first:

```php
<?php

$typst = (new TypstConverter(['citations' => true]))->convert($markdown);

foreach ($typst->getCitedKeys() as $cited) {
    if (!isset($knownKeys[$cited->key])) {
        printf("line %s: @%s is not in the bibliography\n", $cited->line ?? '?', $cited->key);
    }
}
```

## Knowing what was dropped

The default `html: 'strip'` mode removes raw HTML without leaving a trace in the output. The result object keeps a record of what left, so a tool can warn an author "raw HTML on line 12 was removed":

```php
<?php

$typst = $converter->convert($markdown);

foreach ($typst->getDroppedHtml() as $dropped) {
    // kind is "block" or "inline", html a trimmed snippet of the raw tag
    // (capped at 200 characters), line the source line when known.
    printf('line %s: dropped %s HTML %s', $dropped->line ?? '?', $dropped->kind, $dropped->html);
}
```

The list is in source order and belongs to that one conversion only: two `convert()` calls never share entries, and in `html: 'escape'` mode nothing is dropped, so the list is always empty there.

## Using the extension with your own Environment

If you already build a league/commonmark `Environment` yourself, register `TypstExtension` alongside the others:

```php
<?php

use Adammpkins\CommonMarkTypst\TypstExtension;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Parser\MarkdownParser;

$environment = new Environment();
$extension   = new TypstExtension();

$environment->addExtension(new CommonMarkCoreExtension());
$environment->addExtension(new GithubFlavoredMarkdownExtension());
$environment->addExtension($extension);

$parser   = new MarkdownParser($environment);
$document = $parser->parse($markdown);

// The default renderers, keyed by node class, if you want to walk the AST
// yourself or register extras.
$renderers = $extension->getNodeRenderers();
```

To change how a node renders with `TypstConverter`, swap the renderer for that node class:

```php
<?php

use Adammpkins\CommonMarkTypst\TypstNodeRendererInterface;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

final class MyHeadingRenderer implements TypstNodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $children): string
    {
        // Your markup here.
        return '';
    }
}

$converter->getRenderer()->setRenderer(Heading::class, new MyHeadingRenderer());
```

Every renderer implements `TypstNodeRendererInterface::render(Node $node, ChildNodeRendererInterface $children): string`, so a custom one is a small class.

## Node mapping

| Markdown | Typst |
|---|---|
| Heading level n | `=` repeated n times, space, content, then a label `<slug>` from the heading text (unique per document: `-1`, `-2` suffixes) |
| Paragraph | content, blank line after |
| Emphasis / Strong | `#emph[...]` / `#strong[...]` (function form, so nested and adjacent cases are always safe) |
| Strikethrough | `#strike[...]` |
| Inline code | `#raw("...")` with the string escaped |
| Fenced or indented code | `#raw(block: true, lang: "php", "...")` (no `lang` when none) |
| Block quote | `#quote(block: true)[...]` |
| Bullet / ordered list | `#list(...)` / `#enum(start: n, ...)` with each item as a content block `[...]`, nesting works |
| Task list item | item content prefixed with `☐` or `☑` |
| Thematic break | `#line(length: 100%)` |
| Link | `#link("url")[text]`; a link whose target is `#slug` becomes `#link(<slug>)[text]` |
| Autolink | `#link("url")` |
| Image | `#image("src", alt: "alt text")`; empty alt stays `alt: ""` (the caller's accessibility gate decides) |
| Table (GFM) | `#table(columns: n, align: (left, center, ...), table.header([..], ..), [..], ..)` |
| Footnote | `#footnote[...]` at the reference point |
| Soft break / hard break | a space / `#linebreak()` |
| HTML block or inline | config `html`: `'strip'` (default, drop it), `'escape'` (render as text) or `'convert'` (render as Typst through [html-typst](https://github.com/adammpkins/html-typst)) |
| Fenced code with info `typst` and config `raw_typst: true` | emitted verbatim (default `false`, then it is ordinary code) |
| Citation (`[@key]`, `@key`) with config `citations: true` | `#cite(<key>);` and friends, see [Citations](#citations) (default `false`, then `@` is literal text) |

## Escaping

Text can never turn into Typst syntax. In markup mode the escaper backslashes every character that could start syntax (`` \ # * _ ` $ < > @ [ ] ~ = - + / ^ % " ' `` plus a dot where it could start an enum item or an ellipsis), and inside string literals (the arguments of `#raw`, `#link`, `#image`, ...) only `\` and `"` are special. When in doubt it over-escapes: an extra backslash costs nothing in the rendered output, a missing one turns your paragraph into a heading.

## What is not supported

- Images are referenced by path, so the files must exist where `typst compile` runs; the converter does not check.

- Raw HTML. Typst has no HTML mode, so raw HTML blocks and inlines are dropped by default. Set `html: 'escape'` if you would rather see the markup as visible text; in strip mode the result object still records what was dropped (see above).
- Front matter is not written into the Typst output. It comes back as data through `RenderedTypst::getFrontMatter()`, ready for you to feed into `#set document(...)` or wherever your pipeline keeps metadata.
- Math. Markdown has no standard math syntax here, so `$...$` is just (escaped) text; write Typst math directly if you need it.

## Compiling the output

The converter writes markup, not PDFs. Compile with the Typst CLI:

```bash
typst compile out.typ out.pdf
```

If you prefer to stay in PHP, any Typst binding will do: they wrap the same compiler, and the markup this package emits is plain Typst.

## Testing and contributing

Run the test suite and static analysis:

```bash
composer ci
```

The compile test looks for a Typst binary in `TYPST_BIN` and skips itself (rather than failing) when the variable is unset:

```bash
TYPST_BIN=/path/to/typst composer test
```

Contributions are welcome: open an issue or a pull request against `main`, and add a fixture pair for every new behavior.

## License

MIT. See [LICENSE](LICENSE).
