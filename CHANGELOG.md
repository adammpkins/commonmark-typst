# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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
