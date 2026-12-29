# Proto-theme

A batteries-included WordPress block-theme starter built for [Proto-Blocks](https://github.com/GustavoGomez092/Proto-Blocks) development. It ships with a clean, brand-free foundation: neutral Tailwind tokens, vendored animation libraries (GSAP, SplitText, Lottie, Lenis), a builder-canvas page editor, and CI deploy workflows for WP Engine.

Proto-theme is a **parent theme**. Each site gets a small child theme with its own blocks, tokens and templates, and the parent updates itself from GitHub. Do not clone or edit this theme per project.

---

## Starting a Site

1. Install `proto-theme-<version>.zip` from the [latest release](https://github.com/GustavoGomez092/proto-blocks-theme/releases/latest).
2. Install the starter child, [`proto-theme-child.zip`](https://github.com/GustavoGomez092/proto-blocks-theme/releases/download/child-theme/proto-theme-child.zip), rename its folder to the client slug, and activate it.
3. Turn on auto-updates for Proto-theme in Appearance > Themes.

The starter's source is [`child-theme/`](child-theme/); its [README](child-theme/README.md) lists what goes where. Wherever this document says to edit or replace a theme file, do it in the child theme, at the same path.

## Theme Updates

New `vX.Y.Z` releases of this repository appear as normal WordPress theme updates: Dashboard > Updates, Appearance > Themes, the auto-update toggle and `wp theme update proto-theme`. Code: `inc/proto-updater.php`.

- The release lookup is cached for 12 hours (1 hour after a failure). **Check again** on Dashboard > Updates asks GitHub immediately.
- The zip must match the sha256 digest GitHub publishes for it, or nothing is installed.
- An update replaces the whole `proto-theme` folder, so updates are **off** when that would destroy work: no child theme is active, the folder is a git checkout, or it is a renamed or forked copy.
- `add_filter('proto_theme_updates_enabled', '__return_false')` turns updates off for a site.

### Moving an existing fork to a child theme

Forks keep working as they are and never receive these updates. To convert one, on a copy of the site first:

1. Find the Proto-theme version it was cloned from and diff the fork against that tag.
2. In the fork, delete every file that is unchanged from that tag, plus everything in `inc/` and `scripts/` that the site did not deliberately change. Reduce `functions.php` and `style.css` to the site's own additions.
3. Add `Template: proto-theme` and `Update URI: false` to its `style.css`. **Keep the folder name**, so menus, template edits and theme settings stay attached.
4. Install the parent as `proto-theme`. If the fork's own folder is already called `proto-theme` it has to be renamed, and those database records moved with it.

---

## Requirements

- WordPress 6.9+
- PHP 8.0+
- Proto-Blocks plugin (auto-prompted on activation via TGMPA)

---

## Activation and Required Plugins

When you activate Proto-theme, WordPress will display a **"Install Required Plugins"** notice at the top of the dashboard (powered by TGM Plugin Activation). Install all flagged plugins before building:

| Plugin | Source | Required |
|---|---|---|
| **Safe SVG** | WordPress.org | Yes |
| **Yoast SEO** | WordPress.org | Yes |
| **Yoast Duplicate Post** | WordPress.org | Yes |
| **Proto-Blocks** | GitHub (latest release) | Yes |
| **Wordfence Security** | WordPress.org | Recommended |

Click "Begin installing plugins", check all items, and choose "Install". After installation the notice will resolve automatically.

> **Note on Safe SVG:** it enables SVG uploads for every role with `upload_files` (Author and up). Restrict it to administrators in its settings page unless lower roles genuinely need to upload SVGs.

> **Note on Wordfence:** It is marked recommended rather than required. You can safely skip it during local development and install it only on staging/production environments.

---

## The Builder Canvas (Default Page Editor)

Proto-theme configures all **Pages** to use the builder canvas by default (`page.html`). This means:

- The default WordPress post-title input is **hidden from the editing canvas** so blocks fill the full viewport edge-to-edge.
- The page title is not gone — it is moved to the **"Page Title" panel** in the document sidebar (right side, under the "Summary" section). Edit it there; it continues to power the URL slug, navigation menus, browser tab, SEO title, and breadcrumbs.
- All other post types (posts, custom post types) are unaffected and render normally with a visible title.

If you want to disable the builder canvas for a specific page, open the page, go to the document sidebar, and switch its template to a different one.

---

## Custom JSON-LD (Yoast extension)

Yoast SEO only lets you add arbitrary schema in Premium. Proto-theme adds it to free Yoast: a collapsible **JSON-LD** row in Yoast's own editor UI (at the end of the SEO tab in the metabox, and at the end of the Yoast SEO sidebar panel), and the stored nodes are merged into the **single** schema graph Yoast already prints. No second `<script type="application/ld+json">` is added.

The feature is inert unless Yoast SEO is active (`defined('WPSEO_VERSION')`): no meta, no editor UI, no output.

Code: `inc/proto-yoast-jsonld.php` (meta + `wpseo_schema_graph` filter) and `assets/editor/proto-yoast-jsonld.js` (editor row, plain script, no build). The row fills Yoast's public `YoastMetabox` / `YoastSidebar` SlotFill slots with Yoast's own `MetaboxCollapsible` / `SidebarCollapsible` components from `window.yoast.editorModules`, the same extension point Yoast Premium uses.

The code field is the CodeMirror build bundled with WordPress core (`wp_enqueue_code_editor()` in `application/ld+json` mode). It has line numbers, JSON-LD highlighting, bracket matching and auto-closing, auto-indent, 2-space soft tabs, and core's jsonlint gutter. It grows from about 14 to 18 lines, then scrolls. A live status line under it shows whether the JSON is valid and lists the nodes that will be output. On a parse error it names the line and column, highlights that line, and offers **Go to line**. **Format** pretty-prints valid JSON. Press Escape, then Tab, to move focus out of the editor. If a user has turned off syntax highlighting in their profile, the field falls back to a plain textarea.

### Data contract

| | |
|---|---|
| **Meta key** | `_proto_jsonld`, a single **string** containing JSON. Registered with `show_in_rest` for every public post type that supports the editor (default `''`; editable by anyone who can `edit_post`). REST exposure also needs `custom-fields` support, which posts and pages have. |
| **Invalid JSON** | Saved as typed (so it can be fixed later) but never output. Yoast's normal graph renders unchanged. |
| **Accepted shapes** | A single node object, an array of nodes, or an object with `@graph`. `@context` is optional and is removed from every node. |
| **Scope** | Singular post indexables only (posts, pages, CPT singles). Skipped for password-protected posts. |

**Merge into Yoast's WebPage.** A node is merged into Yoast's WebPage piece when its `@id` equals the page's main schema id (the permalink) or `#webpage`, or when its `@type` includes `WebPage` or a WebPage subtype (`FAQPage`, `AboutPage`, `ContactPage`, `CollectionPage`, `ItemPage`, `ProfilePage`, `QAPage`, `SearchResultsPage`, `CheckoutPage`, `MedicalWebPage`, `RealEstateListing`, `MediaGallery`, `ImageGallery`, `VideoGallery`). Its properties are `array_merge`d into the piece, the piece keeps Yoast's `@id`, and the `@type`s are unioned (for example `["WebPage", "FAQPage"]`).

**Every other node is appended** to the graph:

- Relative ids starting with `#` resolve to `<canonical>#…`, anywhere in the node (so references like `{"@id": "#q1"}` work in both merged and appended nodes).
- A missing `@id` becomes `<canonical>#proto-<lowercased first type>-<n>`, where `n` counts per type from 1 (e.g. `#proto-service-1`).
- A missing `isPartOf` becomes `{"@id": <main schema id>}`, except for `Organization`, `Person`, `Brand`, `WebSite`, `ImageObject` and `Place`.

To reference Yoast's site-wide entities, use their absolute ids (e.g. `https://example.com/#organization`). A relative `#organization` resolves against the page URL, not the home URL.

### Example

```json
{
  "@context": "https://schema.org",
  "@graph": [
    { "@type": "FAQPage", "mainEntity": [ { "@id": "#q1" }, { "@id": "#q2" } ] },
    { "@type": "Question", "@id": "#q1", "name": "Do you ship abroad?",
      "acceptedAnswer": { "@type": "Answer", "text": "Yes, worldwide." } },
    { "@type": "Question", "@id": "#q2", "name": "How long does it take?",
      "acceptedAnswer": { "@type": "Answer", "text": "3 to 5 business days." } },
    { "@type": "Service", "name": "Website build", "areaServed": "US" }
  ]
}
```

On `https://example.com/faq/` this produces Yoast's WebPage piece with `"@type": ["WebPage", "FAQPage"]` and `mainEntity` pointing at `https://example.com/faq/#q1` / `#q2`, plus three appended nodes: the two Questions (`https://example.com/faq/#q1`, `#q2`) and the Service (`https://example.com/faq/#proto-service-1`), each with `"isPartOf": {"@id": "https://example.com/faq/"}`.

Writing it from WP-CLI:

```bash
wp post meta update <post-id> _proto_jsonld "$(cat faq.json)"
```

### Filters

| Filter | Default | Purpose |
|---|---|---|
| `proto_jsonld_post_types` | public post types with editor support | Post types that get the meta and the editor row. |
| `proto_jsonld_webpage_types` | WebPage + subtypes listed above | Types that merge into Yoast's WebPage. |
| `proto_jsonld_standalone_types` | Organization, Person, Brand, WebSite, ImageObject, Place | Types that never get an automatic `isPartOf`. |

---

## Page Transitions (Taxi.js)

Proto-theme ships [Taxi.js](https://taxi.js.org/) 1.9.1 (with its `@unseenco/e`
2.5.0 event-emitter dependency), vendored as UMD builds so the theme stays
build-free. Same-origin links swap the page's `<main>` in place; the header,
footer, Lenis scroll instance and intro overlay persist. The default
transition is a GSAP fade, and `prefers-reduced-motion: reduce` makes it an
instant swap.

### Markup requirement

Every front-end template must wrap its `<main>` group:

```html
<div data-taxi>
  <div data-taxi-view>
    <!-- wp:group {"tagName":"main", …} --> … <!-- /wp:group -->
  </div>
</div>
```

Header and footer template parts stay **outside** the wrapper. `templates/index.html`,
`templates/page.html` and `templates/single.html` already do this. If the
wrapper is missing, transitions are disabled and a warning is logged to the
console.

### Writing blocks that survive a swap

Nothing in a fetched page runs unless its `<script>` tag carries
`data-taxi-reload`. The theme stamps that attribute by rule
(`proto_taxi_reload_rules` in `inc/proto-taxi.php`) and re-runs the marked
tags itself, in document order (`reloadScripts()` in `scripts/proto-taxi.js`;
Taxi's own loader is off). Two modes:

- `data-taxi-reload` (**rerun**): the file executes again on every
  navigation. A block's `view.js` gets this by default (handle
  `proto-blocks-{name}`). Plain IIFE blocks need no changes, but they must be
  idempotent: bind `document` listeners once behind a flag, clean up on
  `proto:page-leave`.
- `data-taxi-reload="once"` (**once**): the file is loaded when the document
  does not hold it yet, then kept. For libraries that bind themselves once
  (jQuery, a form plugin's runtime). A rule with `deps` walks the handle's
  dependency chain; conflicts resolve to `once`; `jquery*` can never be rerun.

Inline tags WordPress prints for a covered handle (localized data,
before/after scripts) always re-run. Files are fetched in parallel (preload
hints the moment the HTML arrives, prefetch on hover) and executed in order;
an inline script waits for every file printed before it; the new view stays
`inert` and hidden until the chain settled (4 s cap), and
`proto:scripts-ready` fires before `proto:page-ready`. A `once` library whose
version changed since the document loaded makes the page load in full.
Gravity Forms works out of the box (`inc/proto-gravity-forms.php`, the
template for other plugins). The full contract, the consent-manager policy
and the plugin recipe: [docs/script-reloading.md](docs/script-reloading.md).

Two cases need the lifecycle event instead:

- Blocks declaring `viewScriptModule` in `block.json`. These are registered
  through WordPress's Script Modules API rather than `wp_enqueue_script()`, so
  they're printed outside the `script_loader_tag` filter entirely — the theme
  never gets a chance to tag them — and even if it could, an ES module only
  evaluates once per resolved URL, so re-appending the tag would not re-run
  it anyway. **This is not just a Proto-Blocks concern**: it's a general
  WordPress limitation that also affects *core* blocks. WordPress's own
  Interactivity API (`@wordpress/block-library/navigation/view-js-module`,
  and plugins that hook into it — e.g. WooCommerce's `customer-account.js`)
  ships as `type="module"` and hydrates `data-wp-interactive` regions once
  at load, with no observer for DOM inserted later by a Taxi swap. Core
  blocks that depend on it — the image lightbox, the query loop's enhanced
  pagination, the file block — go inert inside `<main>` after a client-side
  navigation. There is no `data-taxi-reload`-style fix for these; if a page
  needs one of them, either add it to `proto_taxi_ignore_urls` (full page
  loads that route) or accept the degradation.
- Code that must react to a navigation without owning a block script.

```js
document.addEventListener('proto:page-ready', (e) => {
  // fires on initial load AND after every navigation
  init(e.detail.container) // the [data-taxi-view] element
  // e.detail.url is also available (the new page's URL)
})

document.addEventListener('proto:page-leave', (e) => {
  teardown(e.detail.container) // only { container } is provided here
})
```

### Custom transitions

```js
window.protoTaxi.addTransition('slide', class extends window.protoTaxi.Transition {
  onLeave({ from, done }) { /* animate out, then */ done() }
  onEnter({ to, done })   { /* animate in, then */  done() }
})
```

```html
<a href="/about" data-transition="slide">About</a>
```

`window.protoTaxi` exposes:

| Property | What it is |
|---|---|
| `core` | The Taxi `Core` instance — `navigateTo()`, `preload()`, `addRoute()`, cache control |
| `Transition` | Alias for `window.taxi.Transition`, the base class custom transitions extend |
| `addTransition(name, TransitionClass)` | Registers a transition usable via `<a data-transition="name">` |

### Which links are intercepted

Same-origin links, excluding: links inside the admin bar (`#wpadminbar`), links
to `/wp-admin` or `wp-login`, `mailto:` and `tel:` links, `[download]` links,
hash-only links (`href="#…"`), `[target]` links, `[data-taxi-ignore]` links,
and the two WooCommerce add-to-cart triggers (`.add_to_cart_button` and
`.wc-block-components-product-button a`). Links to the WooCommerce cart,
checkout and my-account pages are marked `data-taxi-ignore` server-side.
Forms always submit with a full page load — Taxi only intercepts `<a>` clicks.

### Anchor links

Links to an id on the **current** page (`href="#team"`, or `/about/#team` while
on `/about/`; `/about#team` counts too) never start a transition: `proto-init.js`
scrolls to the target through Lenis and updates the hash. Links to an id on
**another** page (`/services/#fabrication` clicked from the home page) run the
transition, then `proto-taxi.js` scrolls to that id and restores the hash in the
URL, since Taxi writes the resolved fetch URL back without it. Both stop the
target just below a fixed or sticky header (the header template part, or a
fixed element directly inside it; `window.protoHeaderOffset()` is the measure)
plus the target's own CSS `scroll-margin-top`, the standard property for
"where links into me should land" (`window.protoAnchorOffset(target)` is the
sum). Put the id on the section itself and let its CSS set the landing: a
section with `6rem` of top padding that should show a 40px gap under the
header declares `scroll-margin-top: calc(40px - 6rem)`. No extra anchor
elements are needed.

### Routes this integration doesn't cover

The `[data-taxi]` / `[data-taxi-view]` wrapper only exists because this
theme's own templates (`templates/index.html`, `templates/page.html`,
`templates/single.html`) put it there. Any route rendered by a **plugin-
supplied** block template never gets it — WooCommerce, for example, ships
its own `archive-product`, `single-product` and `taxonomy-product_cat`
templates, so `/shop/` and every product page have zero `[data-taxi-view]`
elements. Clicking into one still works — Taxi's `createCacheEntry` throws
on the missing wrapper, the `.catch` falls through to a real
`window.location` navigation — but it wastes a full WordPress render on
every click, and, because `enablePrefetch` defaults to `true`, on every
hover/focus too (`preload()`'s catch logs a console warning each time).

If a fork adds a plugin whose templates aren't wrapped, either:

- add the wrapper to that plugin's templates (override them in the theme), or
- add the route's URL(s) to `proto_taxi_ignore_urls` so links to it stay full
  page loads and skip the wasted prefetch/click round-trip.

The WooCommerce shop page is handled in code already — `wc_get_page_id('shop')`
is included in the theme's `proto_taxi_ignore_urls` default alongside cart,
checkout and my-account, since it's the one plugin-supplied route linked from
the default navigation. Other WooCommerce routes (individual products,
product categories) are not — add them via the filter if needed.

### Known behaviour: Back/Forward during a transition

The fade transition takes ~0.9s (0.4s out, 0.5s in). If the user presses
Back or Forward **while one is still running**, Taxi does not queue or
interrupt it — `allowInterruption` is `false` — it silently restores the
previous history entry, logs `A transition is currently in progress` to the
console, and the popstate navigation is dropped. This is stock Taxi
behaviour, not a bug in this integration.

To shrink the window, shorten the tween durations in the `ProtoFade`
transition in `scripts/proto-taxi.js` — 0.25s out and 0.3s in roughly halves
it and reads as snappier anyway.

**Do not reach for Taxi's `allowInterruption: true` to solve this.** The
synchronisation layer in `scripts/proto-taxi.js` assumes one navigation at a
time. With interruption enabled two navigations overlap, each emitting its own
`NAVIGATE_IN`, and the order is decided by which fetch finishes first rather
than which link was clicked first. The visible content comes from whichever
renderer updated last; the head tags come from whichever `NAVIGATE_IN` emitted
last. Those can disagree, leaving the document advertising one page's
`canonical` and `og:url` while displaying another — wrong for crawlers, share
sheets and analytics, and with nothing visibly broken on screen to reveal it.
The announcer would also read the wrong title. Making the option safe requires
threading a per-navigation token through `syncBodyClass`, `syncHead`,
`syncNavState` and `syncAdminBar` so each can check whether it still belongs to
the current navigation before touching the document.

### PHP filters

| Filter | Purpose |
|---|---|
| `proto_taxi_enabled` | Master switch. `add_filter('proto_taxi_enabled', '__return_false');`. Always `false` in `wp-admin` and on JSON requests, regardless of the filter. |
| `proto_taxi_reload_rules` | Script reload rules: `['prefix' => 'gform_', 'mode' => 'once', 'deps' => true]` or `['handle' => 'my-lib', ...]`; `mode` is `rerun` (default) or `once`, `deps` (default `true`) gives the dependency chain the same mode. Built in: `proto-blocks-` prefix as `rerun` without deps. See [docs/script-reloading.md](docs/script-reloading.md). |
| `proto_taxi_reload_handles` | Legacy form: extra handles re-run on every navigation (a `rerun` rule without deps). Empty by default. |
| `proto_taxi_reload_inline_patterns` | Substrings that mark an inline script printed through `wp_get_inline_script_tag()` for re-running. Last resort; prefer the plugin's own output filter. Empty by default. |
| `proto_taxi_once_only_handles` | Handles that are never rerun whatever rule reaches them (`jquery`, `jquery-core`, `jquery-migrate`, `wp-polyfill`): a rule naming them gets `once`. |
| `proto_taxi_denied_handles` | Handles that must never be re-run. Defaults to the theme's own animation/runtime scripts (`proto-gsap`, `proto-split-text`, `proto-scroll-trigger`, `proto-lottie`, `proto-lenis`, `proto-taxi-e`, `proto-taxi`, `proto-taxi-init`, `proto-init`, `proto-intro`) — re-running any of these would create a second Lenis instance, RAF loop or Taxi Core. The deny list wins over every rule; handles ending in `-view-script` (core's copy of a `block.json` `viewScript`) are skipped too. |
| `proto_taxi_ignore_urls` | Extra URLs whose links get `data-taxi-ignore`. Defaults to the WooCommerce cart/checkout/my-account/shop permalinks when WooCommerce is active, otherwise empty. See "Routes this integration doesn't cover" above for why `shop` is included. |

### Upgrading Taxi

`taxi.umd.js` externalizes its dependency and reads `window.E` at runtime,
which `e.umd.js` provides — the two must always be upgraded together. Run
this from a scratch directory (not inside the theme):

```bash
npm pack @unseenco/taxi@<version> @unseenco/e@<version>

mkdir -p taxi-upgrade e-upgrade
tar -xzf unseenco-taxi-<version>.tgz -C taxi-upgrade --strip-components=1
tar -xzf unseenco-e-<version>.tgz -C e-upgrade --strip-components=1

# copy only the UMD builds — never the .map files, which reference sources
# the theme doesn't ship and would leave broken sourcemap references
cp taxi-upgrade/dist/taxi.umd.js e-upgrade/dist/e.umd.js /path/to/proto-theme/scripts/

rm -rf unseenco-taxi-<version>.tgz unseenco-e-<version>.tgz taxi-upgrade e-upgrade
```

`npm pack` only writes `.tgz` tarballs to the current directory — it does not
extract them, so the `tar` step above is required before there is a `dist/`
to copy from. Vendored files must stay byte-identical to the npm package's
`dist/` originals; do not hand-edit them.

Then bump the two `version` values in the `$libs` map in `functions.php`
(the `taxi-e` and `taxi` entries) to match, and keep the `'taxi' => [...,
'deps' => ['proto-taxi-e']]` dependency in place so `e.umd.js` always loads
first.

### Running the E2E suite

**Prerequisite:** the site must use pretty permalinks (Settings → Permalinks
→ "Post name", i.e. `/%postname%/`), not "Plain". Under plain permalinks
every page resolves to a `/?page_id=…` (or `/?p=…`) URL whose path is just
`/`, and `proto_taxi_mark_ignored_links()` in `inc/proto-taxi.php`
deliberately skips a bare `/` (it would otherwise substring-match every
internal href on the site) — so the ignore-URL marking it tests never fires.
Several assertions in `tests/e2e/php-integration.spec.js` depend on real
paths being present.

```bash
npm install && npx playwright install chromium
./tests/fixtures/setup.sh          # creates /taxi-test-a/ and /taxi-test-b/
npm test
```

Point at another site with `PROTO_BASE_URL=https://example.test npm test`.
`tests/e2e/nav-state.spec.js` is the exception: it serves its own two-page
fixture through route interception with the theme's scripts, so it runs
without a WordPress site (`npx playwright test tests/e2e/nav-state.spec.js`).
The `tests/`, `playwright.config.js`, `package.json` and `package-lock.json`
paths are all `export-ignore`d — none of this ships in the release zip built
by `git archive`.

---

## Scaffolding a Block

All custom blocks live in `proto-blocks/`. Each block is a folder containing at minimum a `block.json` and a `template.php`. Proto-Blocks discovers all folders in this directory automatically — no registration code needed.

**The fastest way to scaffold:**

```bash
wp proto-blocks create my-block --title="My Block" --fields="heading:text,body:wysiwyg"
```

This creates `proto-blocks/my-block/block.json` and `proto-blocks/my-block/template.php` with the declared fields pre-wired.

**Manual scaffold — minimum viable block:**

1. Create `proto-blocks/my-block/block.json` with a `protoBlocks` key defining fields and controls.
2. Create `proto-blocks/my-block/template.php` with PHP/HTML markup. Mark editable elements with `data-proto-field="fieldName"` attributes.
3. Save. The block appears in the "Proto Blocks" inserter category immediately (no build step).

If the block does not appear after saving, clear the Proto-Blocks template cache:

```bash
wp proto-blocks cache clear
```

For a complete field/control reference see the Proto-Blocks plugin documentation.

---

## Customizing Design Tokens

All Tailwind utility tokens are declared in `tailwind-theme.css` under a single `@theme {}` block. This file is read by Proto-Blocks' server-side Tailwind compiler — any token you define here becomes a Tailwind utility class available in every block.

The starter ships with a neutral grayscale ramp and one placeholder accent:

```css
--color-accent: #2563eb; /* placeholder accent — change me */
```

Replace these values with your brand colors. Token names become utility class suffixes: `--color-accent` → `bg-accent`, `text-accent`; `--font-display` → `font-display`; `--text-h1` → `text-h1`; and so on.

After editing `tailwind-theme.css`, reload any open editor tabs to pick up the new classes in block previews.

---

## Animation Globals

Proto-theme enqueues all animation libraries as self-hosted scripts and exposes them as window globals so blocks and inline scripts can use them without bundling:

| Global | Library | Version |
|---|---|---|
| `window.gsap` | GSAP Core | 3.15.0 |
| `window.SplitText` | GSAP SplitText | 3.15.0 |
| `window.ScrollTrigger` | GSAP ScrollTrigger | 3.15.0 |
| `window.lottie` | lottie-web (light) | 5.13.0 |
| `window.Lenis` | Lenis smooth scroll | 1.1.13 |

Lenis is initialized automatically by `scripts/proto-init.js` and exposed as `window.protoLenis`. To pause smooth scroll during a transition (e.g., while a modal is open), call `window.protoLenis.stop()` and `window.protoLenis.start()`.

All library files live in `scripts/` and are versioned by their `filemtime`, so browsers bust the cache on update automatically.

---

## Intro Animation and Favicon

### Intro overlay

The intro overlay plays once per browser session and fades out before the page is visible. It is powered by `scripts/proto-intro.js` and reads a Lottie JSON file pointed to by the `data-lottie-url` attribute.

To swap the animation, replace `assets/lottie/intro.json` with your own Lottie file. The overlay dimensions are controlled by `.proto-intro__lottie` in `style.css` (default: 200×200 px).

To disable the intro entirely, add `add_filter('proto_intro_enabled', '__return_false');` to the child theme's `functions.php`.

### Favicon

The theme registers a custom SVG favicon from `assets/img/favicon.svg`, bypassing the WordPress Customizer setting. Replace that file with your own SVG. The URL includes a `filemtime` cache-buster so browsers pick up changes immediately.

---

## Updating Proto-Blocks

Proto-theme automatically resolves the **latest Proto-Blocks release** at install time. `proto_protoblocks_release()` in `inc/proto-required-plugins.php` calls the GitHub Releases API (`/releases/latest`), picks the release's `proto-blocks-<version>.zip` asset, and caches the result in a WordPress transient.

**How it works:**

1. On a screen that can install plugins (the TGMPA page, Plugins, Updates) with an empty cache, the theme queries `https://api.github.com/repos/GustavoGomez092/Proto-Blocks/releases/latest` (5-second timeout). Other admin pages never wait on GitHub.
2. Only an asset at `https://github.com/GustavoGomez092/Proto-Blocks/releases/download/v<ver>/proto-blocks-<ver>.zip` is accepted; its URL, version and sha256 `digest` are stored in the `proto_protoblocks_release` transient (12 hours after a successful lookup, 1 hour after a failed one).
3. TGMPA reads the URL as the plugin `source`. When the archive is downloaded, an `upgrader_pre_download` filter verifies its sha256 against the release digest (or the `.zip.sha256` sidecar asset) and refuses to install on a mismatch.
4. If the API is unreachable (rate limit, no network) or returns nothing acceptable, the theme uses a **pinned fallback** (URL + sha256) hard-coded in the file.

**Refreshing the cached release** — if you need the latest release to resolve immediately (e.g., after a new Proto-Blocks release), run:

```bash
wp transient delete proto_protoblocks_release
```

The next visit to the install screen will re-query the API and cache the new release.

**Updating the pinned fallback** — open `inc/proto-required-plugins.php` and update `proto_protoblocks_fallback_release()` with the latest release zip URL and its sha256 (the `digest` shown by `gh release view vX.Y.Z --json assets`, or the contents of the `.zip.sha256` asset):

```php
'version' => 'X.Y.Z',
'url'     => 'https://github.com/GustavoGomez092/Proto-Blocks/releases/download/vX.Y.Z/proto-blocks-X.Y.Z.zip',
'sha256'  => '<64 hex characters>',
```

**Pinning a specific version** — to freeze the theme to a particular Proto-Blocks release (useful for stability on production), override its `source` from the child theme with a direct, version-pinned URL:

```php
add_filter('proto_required_plugins', function ($plugins) {
    foreach ($plugins as &$plugin) {
        if ($plugin['slug'] === 'proto-blocks') {
            $plugin['source'] = 'https://github.com/GustavoGomez092/Proto-Blocks/releases/download/v2.3.1/proto-blocks-2.3.1.zip';
        }
    }
    return $plugins;
});
```

With a hard-coded URL the `proto_protoblocks_zip_url()` resolver is bypassed entirely for that entry. Remove the filter to resume auto-resolution.

---

## Deploy Workflows (WP Engine)

The starter child theme ships two GitHub Actions workflows in `child-theme/.github/workflows/`, which run once the child is its own repository. They deploy the child only; install the parent on the server once and let it update itself. (The copies in this repository's own `.github/workflows/` are placeholders for existing forks.)

- `deploy-wpengine-development.yml` — triggers on every push to the `development` branch.
- `deploy-wpengine-production.yml` — **manual only** (`workflow_dispatch`); never auto-deploys to production.

Both workflows deploy from a `git archive` of the commit rather than from the raw checkout, so everything marked `export-ignore` in `.gitattributes` (`.github/`, `docs/`, `tests/`, `package.json`, `package-lock.json`, `playwright.config.js`, the `proto-blocks/taxi-fixture-*` test blocks, `README.md`, dotfiles) stays out — the same list the release zip uses. Only tracked theme files reach the server; untracked local files and `.git/` never do. The rsync `--delete` is scoped to `REMOTE_PATH` (the theme folder); do not shorten that path.

### Setup steps

1. **Add the SSH key secret.** In your GitHub repository go to Settings → Secrets and variables → Actions and add a secret named `WPE_SSHG_KEY_PRIVATE` containing your WP Engine SSH gateway private key.

2. **Set the install names.** In each workflow file, replace the placeholder values:

   In `deploy-wpengine-development.yml`:
   ```yaml
   WPE_ENV: YOUR_DEV_INSTALL_NAME
   ```

   In `deploy-wpengine-production.yml`:
   ```yaml
   WPE_ENV: YOUR_PROD_INSTALL_NAME
   ```

   Also set `REMOTE_PATH` in both files to the child theme's folder.

   The install name is the short identifier for your WP Engine environment (the subdomain part of `*.wpengine.com`).

3. **Set the trigger branch.** The development workflow triggers on pushes to `development`. If your branch is named differently (e.g., `staging`), update the `branches:` value in the workflow file.

4. **Trigger a deployment.** Push to `development` to deploy to the dev environment. To deploy to production, go to Actions → "Deploy to WP Engine Production" → "Run workflow".
