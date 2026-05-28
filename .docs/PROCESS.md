# Development Process & Choices — Estatein

## Approach

I treated the assessment as a portfolio submission, not a literal 4-hour race. The brief frames the timebox as a stress test; I chose to invest the time needed to deliver something I'd be comfortable shipping in production, while documenting deliberate scope decisions.

The work was driven by a written design spec (`.docs/specs/2026-05-25-estatein-design.md`) and a stage-by-stage implementation plan (`.docs/plans/2026-05-25-estatein-implementation.md`, ~140 tasks across 22 stages). Progress was tracked task-by-task in `.docs/IMPLEMENTATION_STATUS.md` — each commit ticks the matching checkbox so the doc and the git history stay in lockstep. Deviations from the plan-verbatim were captured in the status doc as "deviation" blocks, not silently merged.

## Decisions and tradeoffs

**Custom classic PHP theme over block theme.** The Figma is pixel-specific and editor flexibility wasn't a requirement; classic templates reach fidelity faster. I'd reach for a block theme on a project where editors compose pages freely.

**Core WP for custom fields — no ACF, no Meta Box.** Each CPT gets a hand-rolled metabox class. The Property pricing breakdown lives as serialised post meta with a JS-driven repeater UI in wp-admin. Cleaner dependency surface, more code, but no plugin lock-in for the data layer.

**Four bundled plugins for forms + uploads.** This is the one place I broke the "no plugins" rule — Contact Form 7 + Flamingo (lead capture) + Honeypot for CF7 (spam) for forms, Safe SVG for icon uploads. All four are free wp.org plugins committed in-tree so a fresh clone gets them without an extra `wp plugin install` step. Safe SVG is auto-activated by the theme on `after_switch_theme` because it's the only one whose absence breaks an admin surface (SVG icon pickers in the Service / Page metaboxes); the CF7-family three are activated manually so the operator stays in control of the form-handling stack.

**PSR-4 + Composer autoload + namespaces, but kept simple.** No interfaces, no factories, no DI containers. Each registration class is `final` with static methods. Procedural template helpers in `inc/` for things called from `.php` templates — same module split WP itself uses.

**Sass + esbuild instead of webpack/Vite.** Minimal Node toolchain: `sass`, `esbuild`, `npm-run-all`. Compressed CSS via `sass --style=compressed`. JS minified by esbuild. No dev dependencies the user can't easily inspect.

**Native CSS features (custom properties, `:has()`, container queries) over Sass abstractions.** Sass is used for partial organisation and a few mixins; design tokens are CSS custom properties so they can be overridden at runtime — the Customizer's `primary_color` setting does exactly this without rebuilding the stylesheet.

**Self-hosted Urbanist instead of Google Fonts.** Four weights (400/500/600/700) shipped as ttf in `assets/fonts/` with a preload hint for the 400 weight. No third-party request on initial paint. The font was shipped as ttf rather than woff2 (the more typical choice) because that's the format I had on hand; woff2 would shave ~30% off transfer.

**SEO hand-rolled.** Small `Seo` class outputs meta description, Open Graph, Twitter cards, and JSON-LD (WebSite, Organization with logo, RealEstateListing, BreadcrumbList). Restricts the WP sitemap to public CPTs (`post`, `page`, `property`). Saves the surface area of a Yoast / Rank Math install.

**Demo content via WP-CLI seeder.** `tools/seed-content.php` is idempotent (skip-if-seeded via a `_estatein_seeded` post meta flag) with a positional `fresh` argument that wipes seeded posts, nav menus, and theme mods before re-running. The argument is positional rather than a `--fresh` flag because WP-CLI 2.12+ rejects unknown `--`-prefixed flags on `eval-file` before the script can read them. Reviewer runs one command and gets a populated site.

## In scope

- 4 pages: Home, About, Properties archive, Property Detail.
- Full data layer: 7 CPTs, 4 taxonomies, per-page meta, Customizer (single panel, 6 sections), 6 nav menu locations.
- Pixel-perfect Figma fidelity across mobile / laptop / desktop breakpoints.
- Accessibility baseline: WCAG 2.2 AA target, skip link, focus styles, keyboard nav (accordion + tabs + mobile drawer), reduced-motion handling, `aria-invalid` on form errors.
- Performance baseline: emoji + block-library CSS dequeued, native lazy + eager + `fetchpriority` on images, font preload, deferred JS, no runtime third-party requests on initial paint.
- SEO baseline: meta tags, OG/Twitter, JSON-LD, sitemap filter.

## Explicitly out of scope (YAGNI)

Multilingual / i18n beyond a translation-ready textdomain. WooCommerce / payments. User registration, agent dashboards, saved searches. Embedded map on the Properties archive (office cards link to Google Maps instead). Blog / News. Property comparison tool. Mortgage calculator. Free-text search beyond the WP main query. Service worker / offline. Critical-CSS inlining (v1 baseline; revisit if Lighthouse FCP suffers). Formal PHPUnit test suite (out of scope per the simplicity principle — verification was empirical via headless `wp_remote_get` scripts per stage).

## What I'd add with more time

- Services and Contact pages (cut from v1 scope to land the rest at the fidelity bar).
- Live filtering on the Properties archive via REST + small JS (currently server-side via `pre_get_posts`).
- A small RealEstateListing structured-data test fixture and a quick CI check via Google Rich Results Test API.
- Variable Urbanist (single woff2 file instead of 4 ttf weights) for both compression and animation flexibility.
- A11y consultant pass beyond axe + manual keyboard testing.
- Per-property map embed (the office cards already demonstrate the pattern).
- `og:image:width` / `og:image:height` + per-CPT `og:type` correctness for Sharing Debugger silence.
