# Changelog

Notable changes to `particle-academy/fancy-seo`.

**BREAKING** marks anything that can stop working on upgrade. This package is
pre-1.0, so breaking changes land in MINOR releases — read those entries before
upgrading.

> Entries below **1.0** were reconstructed from git history when this file was
> introduced, so they summarise commit subjects rather than consumer impact.
> Everything from the next release onward is written by hand, in the same commit
> as the change.

---

## [Unreleased]

## [0.8.0] - 2026-12-22

### Security

- **`/sitemap.xml` and `SitemapBuilder::toXml()` escape `lastmod`, `changefreq` and `priority`.** Only `loc` was escaped, so a value from a provider (often a database column) such as `</lastmod><loc>https://evil.example/</loc>` wrote its own elements into the sitemap. Output changes only for a value containing `&`, `<` or `>`, which is now printed as `&amp;`, `&lt;` or `&gt;`; ordinary dates, frequencies and priorities print exactly as before. `SitemapBuilder::urlElement()` is the one place a row is written. Consumer action: none.

### Fixed

- **The head links to `/llms.txt` only when something serves it.** It linked whenever `routes.llms` was on (the default), so every page of a site with no `FancySeo::llms(...)` builder pointed crawlers at a 404. The link now appears when a GET route answers `/llms.txt`: your own, or fancy-seo's once a builder is registered. A new `llms_link` config key (default `null`, meaning "decide from the routes") overrides that: `true` for a file served outside Laravel, `false` to never link. **Output changes:** sites without an `llms()` builder or their own `/llms.txt` route lose the `<link rel="alternate" ... title="llms.txt">` tag. Consumer action: none if you register `FancySeo::llms(...)` or route `/llms.txt` yourself; if you serve `public/llms.txt` as a static file, set `'llms_link' => true` in `config/fancy-seo.php` to keep the link.
- **`/.md` no longer answers 500.** With the opt-in `{path}.md` route on, `/.md` matched with an empty path and the controller threw `ArgumentCountError`. It now asks your `markdownUsing()` renderer for `/`, the front page, and answers 404 when the renderer returns null, as for any other page. **Output changes:** `/.md` is a 200 with the front page's Markdown, or a 404. Consumer action: none; if your renderer should not serve the front page at `/.md`, return null for `/`.
- **A JSON-LD node that cannot be encoded is left out of the head.** A node holding `INF`, `NAN` or invalid UTF-8 made `json_encode()` fail, and the head printed an empty `<script type="application/ld+json"></script>`, which structured-data parsers reject. The node is now skipped and the other nodes print as before; `php artisan fancy-seo:validate` already reports it as "not JSON-serialisable". **Output changes** only for such a node: its empty script tag is gone. Consumer action: none, though running `fancy-seo:validate` shows which node to fix.
- **One JSON-LD node can be given without a list.** `defaults(['jsonLd' => JsonLd::website(...)])` or `for(['jsonLd' => $node])` spread the node's members into separate entries, so the head printed one `<script type="application/ld+json">` per member (`"https://schema.org"`, `"WebSite"`, ...) and no usable node. A bare node (an array with a JSON-LD `@` key such as `@type`, or an object) is now one node; any other array is still read as a list of nodes, keyed or not. **Output changes** for anyone who passed a bare node: the head now prints that node as one script instead of several broken ones. Lists (`'jsonLd' => [$a, $b]`) are unchanged. Consumer action: none.
- **`fancy-seo:validate --format=junit` writes well-formed XML.** `"` was not escaped in the `name` and `message` attributes, and the duplicate-title finding quotes the title, so any site with a duplicate title got a report a CI could not parse. `"` is now `&quot;`. Output changes only for findings that contain `"`. Consumer action: none.

## [0.7.0] - 2026-11-20

### Changed

- **BREAKING:** Laravel 13 is the minimum; an app on Laravel 12 or older can no longer install this; upgrade Laravel. On Laravel 13, do nothing.
- Declares `illuminate/console` ^13.0, which `src/` already used.
- Rebranded the display name to Fancy Dev Kit (README and package description). Package names, the npm scope, URLs and the `fancy-ui` MCP id are unchanged.
- **Docs:** `AGENTS.md` added: the guide to using this package (install, its entries on the Fancy MCP catalog server, API essentials, traps). `CONTRIBUTING.md` added for the contributor notes, with `CLAUDE.md` as a symlink to it. The README points to the MCP server and to `AGENTS.md`. No code changed; nothing to do.
- CI: re-pin org third-party allowlist to 2614224
- Tests: the suite boots a first-party Laravel kernel (`tests/TestCase.php`) instead of `orchestra/testbench`, which is removed from `require-dev`; Pest moves to `^5.0`. `laravel/framework` is now a direct test dependency (the framework this package integrates with). The command tests read `Artisan::output()` rather than mocked console output. Same 30 tests, same 88 assertions. No runtime change; nothing to do.
- Tests: a second test case, `tests/HostTestCase.php`, builds a host whose routes load after the package boots (Laravel's own `withRouting()`), for the `tests/Host` suite. No runtime change; nothing to do.

### Fixed

- **The opt-in `{path}.md` route no longer takes URLs the host routes itself.** It is registered while the package boots, before the host's `routes/web.php`, so it matched first and answered for a host's own `about.md` or `docs/{page}.md` route. Once the app has booted it now excludes every URL one of the host's GET routes ending in `.md` matches (static or parameterised, honouring that route's `where`); the exclusion is part of the route's requirement, so it holds under `route:cache`. Every other `*.md` URL, including pages behind a parameterised host route such as `blog/{slug}`, still reaches `FancySeo::markdownUsing(...)`. Consumer action: none; if you cache routes, re-run `php artisan route:cache` after upgrading.
- **Docs: delete `public/robots.txt`.** The Laravel skeleton and the Fancy starter kit ship one, and the web server serves it before Laravel runs, so fancy-seo's `/robots.txt` never answered. README and `AGENTS.md` now say so. Consumer action: `rm public/robots.txt` (and any `public/sitemap.xml`, `public/llms.txt` or `public/humans.txt` you want fancy-seo to serve).

## [0.6.0] - 2026-10-02

### Fixed

- **BREAKING (loudly, on purpose): a sitemap provider that RETURNS its URLs
  instead of adding them now throws instead of silently producing an empty
  sitemap.**

  `sitemap()` hands your closure a `SitemapBuilder` and **discards the return
  value**. So this:

  ```php
  FancySeo::sitemap(fn () => ['/', '/about']);          // WRONG
  ```

  contributed nothing, and `/sitemap.xml` answered **200** with a valid, empty
  `<urlset>`. There was no exception, no log line and no signal at any layer — a
  silently empty sitemap looks exactly like a site with nothing to list, which is
  why it survives review and deploys. Reported by the GuardCard team after it
  cost them real time.

  **What you must do:** nothing, unless you have this bug — in which case your
  sitemap has been empty all along and you now get told. The fix is to add rather
  than return:

  ```php
  FancySeo::sitemap(fn ($map) => $map->addMany(['/', '/about']));
  ```

  **Why this is BREAKING even though it only fires on broken code:** a route that
  answered 200 can now answer 500. That is the correct trade — an empty sitemap is
  a silent SEO outage, and a loud failure is strictly better than a quiet one —
  but it is a behaviour change and belongs under this heading rather than buried.

  **It fires only on the case that cannot mean anything else:** the provider
  returned a list AND added nothing. Deliberately *not* errors: returning the
  builder (`fn ($map) => $map->add('/')` — `add()` returns `$this`, so the
  idiomatic chain returns a builder); adding URLs *and* returning a list (sloppy,
  not broken — throwing would break live sitemaps to punish a style); and adding
  nothing while returning nothing (legitimate — a feature flag off, a query with
  no rows). The message names the provider's position, how many URLs were dropped,
  and what to call instead, because "invalid provider" would just send you back
  here.


## 0.5.0 — 2026-08-07

### Changed

- **BREAKING — PHP 8.2 is no longer supported.** `require.php` moves from `^8.2` to `^8.4`.

  **What you must do:** on PHP 8.4 or newer, nothing. On 8.2, either upgrade PHP first or stay on the previous release — it keeps working and is unaffected by this.

- **BREAKING — Laravel 11 and 12 are no longer supported.** The framework requirement narrows from `^11.0|^12.0|^13.0` to `^13.0`.

  **What you must do:** on Laravel 13, nothing. On 11 or 12, stay on the previous release until you upgrade the framework.

- CI now tests PHP 8.4 with Laravel 13 only, instead of a matrix spanning versions this package no longer claims to support. A matrix that tests what the manifest forbids is worse than none — it reports green for a combination nobody can install.

### Why

These are the kit 0.5 platform floors. The suite was split across PHP 8.2 and 8.3 with the framework spanning 11–13, so no package could rely on anything newer than its weakest sibling. Every PHP package in the kit takes the same floors at once, so a consumer never has to resolve a mix.

Pre-1.0, so this lands in a MINOR. **No API changed, nothing was removed, nothing was renamed** — only what the package requires.


## 0.4.0 — 2026-07-07

### Added

- og:image:type support (image_type config + imageType payload key)

## 0.3.0 — 2026-06-24

### Added

- sitemap leak-guard + x-files delegation guidance

## 0.2.1 — 2026-06-15

### Fixed

- **validate:** skip noindex routes — they're not search-facing

## 0.2.0 — 2026-06-14

### Changed

- Add HowTo JSON-LD, og:image alt/dims, CSP nonce, and seo:validate command

## 0.1.0 — 2026-06-14

### Added

- initial release — server-rendered SEO + crawlability for Laravel + Inertia
