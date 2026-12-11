# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.4.0] - 2026-12-11

### Added

- Config option `html: 'convert'`: raw HTML blocks and inline HTML are rendered as Typst through the optional `adammpkins/html-typst` package (suggested in `composer.json`). Paired inline tags are regrouped so the Markdown between them renders inside the converted element.

## [0.3.0] - 2026-12-10

### Added

- Config option `citations` (default `false`): Pandoc-style citations become Typst citations. `[@key]`, `[@key, p. 12]`, `[@a; @b]`, `[-@key]` (the year in parentheses, with any locator beside it, since Typst's year form prints neither), `[see @key]` (a prefix), a bare `@key` in running text (the prose form) and `@key [p. 12]`. Each key renders as `#cite(<key>);`, or `#cite(label("..."));` when a label literal cannot hold it. Email addresses, code spans, autolinks, `\@`, links and defined reference labels are never read as citations.
- `RenderedTypst::getCitedKeys()`: every cited key as a `CitedKey` (key and source line), in source order, so a caller can check the keys against its bibliography before Typst refuses to compile a missing one.

## [0.2.0] - 2026-12-10

### Added

- `RenderedTypst::getDroppedHtml()`: in the default `html: 'strip'` mode the result now lists every piece of raw HTML that was dropped from the output, as a `DroppedHtml` value with the kind (`block` or `inline`), a trimmed snippet of the raw tag capped at 200 characters, and the source line when it could be located in the input. The list is in source order, belongs to that one conversion only, and is always empty in `html: 'escape'` mode.

## [0.1.0] - 2026-12-09

### Added

- First public release: Markdown in, Typst markup out.
- `TypstConverter`: the front door, mirroring league/commonmark's `CommonMarkConverter` (config array in the constructor, one `convert()` call, a result object back).
- `RenderedTypst` result object: the rendered markup plus any front matter parsed from the top of the document.
- `TypstExtension` with default node renderers for headings, paragraphs, emphasis, strong, strikethrough, inline code, fenced and indented code blocks, block quotes, bullet and ordered lists, task list items, thematic breaks, links, autolinks, images, GFM tables, footnotes, soft and hard breaks, and raw HTML.
- `Escaper` for markup mode and Typst string literals, verified against Typst 0.14.2.
- Per-document heading slugs rendered as `<label>`, so links to `#heading-slug` become Typst cross references (a link to a slug no heading owns stays a plain URL, because Typst refuses to compile a missing label).
- Config options `html` (`strip` by default, or `escape`) and `raw_typst` (pass through `typst`-tagged fences verbatim when enabled).
- Customization via `TypstNodeRendererInterface` and `TypstRenderer::setRenderer()`.
- Test suite with fixture pairs and a Typst compile check driven by `TYPST_BIN`.
- Static analysis with PHPStan level 8.
- GitHub Actions CI across PHP 8.3 to 8.6 with a pinned Typst binary.
