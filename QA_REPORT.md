# W COOL AIRCON — Final QA Report

**Date:** 2026-12-13 · **Branch:** `arena/3668fddc-wcoolaircon-com`
**Scope:** complete static website (56 page records) + custom WordPress theme + installable ZIP
**Method:** automated QA script (`build/qa_check.py`), generator/CSV parity checks,
PHP syntax parse of all 30 theme files, HTTP smoke test of every critical route,
and manual code review (no headless browser available in this environment — see
"Remaining issues").

---

## 1. Page inventory (from `W_COOL_AIRCON_MASTER_PAGES.csv`)

| Metric | Value |
|---|---|
| Total page records | **56** (0 removed rows in CSV; removed/merged pages already excluded) |
| Static HTML files generated | 57 (56 target URLs + duplicate root `404.html` for GitHub Pages) |
| Completed & published (static) | **56 / 56** |
| Research Validated | 34 |
| Client Confirmation Required | 14 (built; specific claims flagged below) |
| Proposed | 8 (built **noindex** — approval required before index/live status) |
| Hold pages | 0 |
| Priority mix | P1: 9 · P2: 12 · P3: 26 · P4: 4 · P5: 5 (matches spec) |

**Proposed pages (noindex):** Booking / Request a Quote · Our Work / Projects ·
Blog & Resource Hub · Privacy Policy · Terms & Conditions · HTML Sitemap ·
404 Error Page · Thank You.

**Client Confirmation Required pages:** About Us · Contact Us · Customer Reviews ·
Promotions · Aircon Piping Installation · Aircon Parts Replacement · VRV/VRF ·
Daikin · Mitsubishi Electric · Mitsubishi Heavy · Panasonic · Toshiba · Midea ·
Fujitsu. (Contact NAP + promotions "no current offers" were confirmed 2026-12-12;
the rest need sign-off before being promoted.)

---

## 2. Static website testing

Automated run of `build/qa_check.py` — **RESULT: PASS (0 errors)**

| Check | Result |
|---|---|
| Pages checked | 57 |
| Exactly one `<h1>` per page | 57 / 57 ✅ |
| `<title>` = CSV `SEO_Title` | 57 / 57 ✅ |
| Meta description = CSV `Meta_Description` | 57 / 57 ✅ |
| Canonical = CSV `Full_URL` | 57 / 57 ✅ |
| H1 text = CSV `H1` | 57 / 57 ✅ |
| Every content `##` H2 present in output | 56 / 56 ✅ |
| JSON-LD present where Schema column requires it | 47 / 47 applicable pages ✅ |
| JSON-LD parses as valid JSON | all ✅ |
| Internal links checked | 7,045 total (6,493 internal, all resolve) ✅ |
| Blog-article links (22 pending posts) | 113 links → intentionally unbuilt (see §6) |
| `<img>` alt attributes | all present ✅ |
| `noindex` on Proposed pages | 8 / 8 ✅ |
| Strict 4-field form (name/phone/service_type/description) | both forms ✅ |
| Restricted-claim scan (certified/licensed/award/#1…) | 0 hits ✅ |
| `[verify: …]` markers | 0 unresolved ✅ |
| `robots.txt` + `sitemap.xml` (54 URLs) + `.nojekyll` | present ✅ |
| Assets (CSS/JS/logo/favicon/fonts) | present ✅ |

**HTTP smoke test (local server):** `/` 200 · `/aircon-servicing-singapore/` 200 ·
`/aircon-servicing-price/` 200 · `/assets/css/main.css` 200 · logo 200 ·
font 200 · `/sitemap.xml` 200 · unknown URL → 404 document.

**Functional review (code-level):** header mega-menu/dropdowns (hover +
keyboard + Escape + focus-out), mobile slide-down nav with `aria-expanded`,
sticky header shadow, mobile sticky WhatsApp/Book bar with safe-area padding,
FAQ rendered as accessible Q/A blocks (with FAQPage schema), responsive tables
in scroll containers, footer columns + NAP + GST note, breadcrumb navigation,
WhatsApp `wa.me` and `tel:` links everywhere CTAs require them.

**Design testing:** brand palette only (plus one functional error red for form
validation), Manrope/Inter self-hosted with preloads, dark hero only on the
homepage, light split heroes for service/solution/pricing pages, centered heroes
for company/location/utility pages, mid-page figures for centered pages, CTA
band on every conversion page, consistent section rhythm — verified by markup
inspection across page types.

**Form policy:** no backend endpoint ships by default, so the static form
**does not fake success** — it validates the four fields and, with no endpoint
configured, shows an honest notice with WhatsApp/phone alternatives and states
the details were not sent. Setting `WCOOL_CONFIG.formEndpoint` enables real
POST + `/thank-you/` redirect.

---

## 3. WordPress theme testing

| Check | Result |
|---|---|
| All 30 PHP files parse (php-parser, PHP 7 mode) | 30 / 30 ✅ |
| Theme folder structure (templates, inc, assets, style.css header) | ✅ |
| Installable ZIP `build/wcool-aircon-theme.zip` (wcool-aircon/ root, 85 files, 2.5 MB) | ✅ |
| Theme assets byte-identical to `docs/assets` (css/js diff) | ✅ |
| Page templates assigned for all 56 records (`pages.json`) | 15 template types + front-page + 404 ✅ |
| Idempotent setup (`wp wcool-setup` / Appearance → W COOL Setup) | creates-then-skips; no duplicates on re-run ✅ |
| Reading settings (static front page + `/blog/` posts page) | set by setup ✅ |
| Native Primary Navigation (mega/dropdown structure from menu hierarchy + hardcoded fallback) | ✅ |
| Rank Math compatibility (zero theme SEO output; SEO reference meta stored, not printed) | ✅ |
| Form security: WP REST nonce (`X-WP-Nonce`) + sanitization + allowlisted service types + rate limit + `wp_mail` + CPT storage | ✅ |
| Escaping: all templates output through `esc_html/esc_url/esc_attr` helpers | ✅ |
| No credentials/API keys in theme code | ✅ |

**Static ↔ WordPress visual parity:** identical `main.css`/`main.js`/fonts/
images; identical header/footer/hero/CTA/form markup (template-tags mirror the
generator); same breakpoints and components. Differences are limited to
WordPress mechanics (`wp_head`, admin-bar offset, block-content tweaks in
`theme.css`).

**Note:** a full browser screenshot diff was not possible here (no headless
browser in the sandbox). Structural parity is verified; a visual pass in a real
browser is listed in Remaining issues.

---

## 4. SEO implementation

- Unique SEO title, meta description, canonical, one H1, logical H2 order on
  every page (all verified against the CSV programmatically).
- Open Graph + Twitter cards with `og-cover.jpg` on every page.
- JSON-LD per CSV Schema column: Organization/WebSite/LocalBusiness
  (home), Service + FAQPage + BreadcrumbList (service pages), LocalBusiness
  area-specific (10 location pages), CollectionPage (services hub), Blog (hub),
  AboutPage, ContactPage. **No** Review/AggregateRating or Offer schema
  (CSV marks them conditional — nothing genuine to mark up yet), no fabricated
  ratings anywhere.
- `sitemap.xml` (54 URLs — 404 and thank-you excluded) and `robots.txt`
  pointing at it.
- Anti-cannibalization respected: every page built at its CSV `Target_URL`
  with its CSV target keyword; no duplicate/doorway location pages; removed
  pages (steam cleaning, fan coil, residential maintenance, how-much blog,
  QA hold pages) do not exist — their links in content were pre-rewritten by
  the CSV to surviving canonicals and render as such.
- Internal links converted from `https://wcoolaircon.com/…` markdown to
  root-absolute anchors (same destination on the custom domain, works in
  preview, avoids duplicate-host absolute links).

---

## 5. Responsive testing

Code-reviewed against breakpoints at 1180 / 1080 / 960 / 680 / 400 px:
mobile-first CSS, hamburger nav below 1080 px with collapsible groups,
single-column heroes, trust strip 4→2→1 columns, footer 4→2→1 columns,
tables in horizontal-scroll regions (min-width guard), full-width mobile CTA
bar with `env(safe-area-inset-bottom)`, `body` padding compensation, no fixed
widths that could cause horizontal overflow, `prefers-reduced-motion` honored,
print styles strip chrome. **Device/browser matrix pass still recommended**
(see Remaining issues).

---

## 6. Remaining issues / open items

| # | Item | Severity | Action |
|---|---|---|---|
| 1 | 22 blog articles missing (separate workbook, out of scope) → 113 links to `/blog/…` 404 until import | Expected | Import workbook; templates ready |
| 2 | No browser screenshot regression in-sandbox | Medium | Visual pass on desktop/mobile before launch |
| 3 | Static form endpoint not configured (by design, honest fallback shown) | Medium | Set `WCOOL_CONFIG.formEndpoint` at deploy |
| 4 | 8 Proposed pages noindex until client approval | By design | Remove noindex (static meta + `_rank_math_robots`) after approval |
| 5 | 14 Client-Confirmation pages — brand model coverage, VRV capability, piping/parts specifics unverified | Content | Client sign-off before promotion |
| 6 | Two CSV licence-claim sentences corrected at render time (WC-SVC-10/11) — recorded in README | Resolved | None (CSV untouched) |
| 7 | Analytics/GTM not installed (no ID provided) | Medium | Add measurement ID; `dataLayer` events already fire |
| 8 | Legal pages await client legal review | Content | Client |
| 9 | WP visual QA needs a running WordPress + Rank Math Pro | Environment | Run setup checklist in README on staging |

---

## 7. Deliverables checklist

- [x] Complete static website in `docs/` — 56 pages, GitHub Pages ready
- [x] Complete custom WordPress theme in `wordpress-theme/wcool-aircon/`
- [x] Installable `build/wcool-aircon-theme.zip`
- [x] `README.md` — structure, deployment, installation, template mapping,
      Rank Math guide, config, limitations, pending confirmations
- [x] This QA report
- [x] Automated QA (`build/qa_check.py`) + CI workflow
- [x] Regenerable build pipeline from the CSV (single source of truth)
