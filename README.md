# W COOL AIRCON — Complete Website Repository

**W COOL AIRCON ENGINEERING PTE. LTD.** (UEN 202655024M) · Air Conditioning Services · Singapore
Website: https://wcoolaircon.com

This repository contains the complete, production-ready website build:

1. **Complete custom-coded static website** → `/docs/` (GitHub Pages ready)
2. **Complete custom WordPress theme** → `/wordpress-theme/wcool-aircon/`
3. **Installable theme ZIP** → `/build/wcool-aircon-theme.zip`
4. **Build pipeline + QA tooling** → `/build/`
5. **Documentation** → this README + `QA_REPORT.md`

Both versions share one design system (Manrope + Inter, brand palette
`#16B8D4 / #123047 / #EAF7FB / #F5A623 …`, original logo) so the WordPress
version stays visually pixel-faithful to the static site.

---

## Repository structure

```text
/
├── docs/                          # ← STATIC SITE (GitHub Pages output)
│   ├── index.html                 #    Homepage (56 pages total)
│   ├── about-us/  contact-us/  booking/  services/  blog/ …
│   ├── aircon-*/  hdb-*/  condo-*/  commercial-*/  daikin-*/ …
│   ├── privacy-policy/  terms-conditions/  sitemap/  thank-you/  404/
│   ├── 404.html                   #    GitHub Pages error document
│   ├── assets/
│   │   ├── css/main.css           #    design system (shared with theme)
│   │   ├── js/main.js             #    nav, forms (shared with theme)
│   │   ├── fonts/                 #    self-hosted Manrope + Inter (OFL)
│   │   ├── images/                #    logo, favicons, photography, og-cover
│   │   └── …
│   ├── robots.txt
│   ├── sitemap.xml                #    54 URLs (404 + thank-you excluded)
│   └── .nojekyll
│
├── wordpress-theme/
│   └── wcool-aircon/              # ← CUSTOM WORDPRESS THEME
│       ├── style.css              #    theme header only (styling enqueued)
│       ├── functions.php          #    bootstrap, enqueues, Rank Math-safe
│       ├── header.php  footer.php #    identical markup to static site
│       ├── front-page.php         #    homepage
│       ├── home.php               #    /blog/ posts index (+ hub content)
│       ├── page.php  index.php  single.php  archive.php  search.php  404.php
│       ├── template-*.php         #    15 dedicated page templates
│       ├── inc/
│       │   ├── setup.php          #    IDEMPOTENT importer + admin UI + wp-cli
│       │   ├── nav-data.php       #    nav model + renderer (native menu)
│       │   ├── template-tags.php  #    hero / CTA / form / breadcrumb parts
│       │   ├── forms.php          #    REST enquiry endpoint + Enquiries CPT
│       │   └── data/pages.json    #    56 pages exported from the CSV
│       └── assets/                #    copies of css/js/fonts/images
│
├── build/
│   ├── W_COOL_AIRCON_MASTER_PAGES.csv   # SOURCE OF TRUTH (56 records, 39 cols)
│   ├── generate_site.py                 # static site generator
│   ├── qa_check.py                      # automated QA (structure/SEO/links)
│   ├── site-manifest.json               # page inventory
│   └── wcool-aircon-theme.zip           # installable theme
│
├── QA_REPORT.md
└── .github/workflows/qa.yml       # runs QA on every push
```

> **Rule followed:** static site and WordPress theme are fully separate.
> No PHP file exists inside `docs/`; no static page lives inside the theme.

---

## Source of truth & regeneration

| Concern | Source |
|---|---|
| Pages, URLs, content, SEO, nav placement, schema | `build/W_COOL_AIRCON_MASTER_PAGES.csv` |
| Design (colors, typography, layout, components) | Master Prompt + this repo's design system |
| Business facts (NAP, UEN, prices, claims) | CSV business rows (verified 2026-12-12) |

Regenerate the static site after any CSV change:

```bash
python3 build/generate_site.py     # → docs/ + wordpress-theme/.../inc/data/pages.json
python3 build/qa_check.py          # → automated QA (exit 1 on failure)
cd wordpress-theme && zip -r ../build/wcool-aircon-theme.zip wcool-aircon
```

Requirements: Python 3.8+ (standard library only).

### Content compliance fixups (mandatory rules)

Two FAQ sentences in the CSV contained licence/certification claims that
conflict with the mandatory restriction (*ACRA verifies registration only —
no HVAC licence/accreditation claims*). They are corrected **at render time**
(the CSV is never modified) via `CONTENT_FIXUPS` in `build/generate_site.py`:

| Page | Fix |
|---|---|
| WC-SVC-10 Gas Top-Up | "requires licensed technicians" → "trained technicians … we claim no certifications or licences (ACRA registration only)" |
| WC-SVC-11 Gas Leak | mangled "ours are no certifications claimed" sentence → clean statement of the same policy |

No certification badges, awards, ratings or statistics appear anywhere in
either version.

---

## Static website deployment (GitHub Pages)

1. Push this repository to GitHub (branch `main`).
2. Repo **Settings → Pages → Build and deployment**:
   - Source: **Deploy from a branch**
   - Branch: `main`, folder: **`/docs`**
3. The site is live immediately at the **project URL**:
   `https://<user>.github.io/<repo>/` — the generator emits **portable
   depth-relative URLs** (`../assets/…`, `../about-us/`) so it works at any
   base path: GitHub project pages, a custom domain at the domain root, or a
   plain local server. Canonical/OG/JSON-LD URLs stay absolute
   (`https://wcoolaircon.com/…`) for SEO.
4. Later, under **Custom domain** enter `wcoolaircon.com` (DNS: A records →
   GitHub Pages IPs, or CNAME for a subdomain; enable **Enforce HTTPS**) —
   no rebuild needed, relative links resolve identically at the domain root.
   The root `404.html` is the one file kept root-absolute (GitHub serves it
   for unknown URLs at any depth).
5. `.nojekyll` is already present (keeps Jekyll from touching the files).

The QA workflow (`.github/workflows/qa.yml`) runs `build/qa_check.py` on every
push and fails the build on broken links, missing metas or form-rule violations.

---

## WordPress theme installation

### A. From the ZIP (dashboard)

1. **Appearance → Themes → Add New → Upload Theme** → `build/wcool-aircon-theme.zip` → **Activate**.
2. **Appearance → W COOL Setup → Run setup** (idempotent — safe to re-run; it
   never duplicates pages or menu items).
   - or via WP-CLI: `wp wcool-setup` (add `--force` to refresh page content).
3. Setup performs, in one run:
   - imports all 56 pages (content HTML, titles, page templates),
   - writes design meta (`_wcool_lead`, eyebrow, hero image, CTA labels/urls),
   - configures **Reading**: static front page = *Home*, posts page = *Blog*,
   - builds the native **Primary Navigation** menu (Services mega-menu,
     Solutions, Pricing, Blog, Areas We Serve, About, Contact) and assigns it,
   - flags the 8 *Proposed* pages with `_wcool_pending_approval` + Rank Math
     `noindex` until the client approves them,
   - flushes rewrite rules.

### B. Verify

- Visit the front page, one service page, pricing, booking and the mobile menu.
- **Enquiries** appears in the admin — test submissions land there + email.
- No PHP warnings under **Tools → Site Health**.

### Page-to-template mapping

| CSV pages | Template file |
|---|---|
| Homepage (WC-HOME-01) | `front-page.php` |
| Blog index at `/blog/` | `home.php` (renders imported hub content + latest posts) |
| About Us | `template-about.php` |
| Contact Us | `template-contact.php` (+ lead form) |
| Booking / Request a Quote | `template-booking.php` (+ lead form) |
| All Services Hub | `template-services-hub.php` |
| 14 Service pages | `template-service.php` |
| 3 Residential pages | `template-residential.php` |
| 6 Commercial pages | `template-commercial.php` |
| 7 Brand pages | `template-brand.php` |
| 2 Pricing pages | `template-pricing.php` |
| 10 Location pages | `template-location.php` (+ areas chips band) |
| Customer Reviews, Our Work | `template-trust.php` |
| Promotions | `template-promotion.php` |
| Privacy / Terms / Sitemap | `template-utility.php` (narrow layout) |
| Thank You | `template-thankyou.php` |
| 404 | `404.php` (content from SUP-04 record) |
| Everything else | `page.php` |

Full machine-readable mapping: `wordpress-theme/wcool-aircon/inc/data/pages.json`
(slug, template, status, CTAs, SEO reference).

---

## Rank Math Pro compatibility

The theme is **deliberately SEO-silent**:

- No `<title>`, meta description, canonical, robots or Open Graph output from
  the theme — Rank Math's hooks stay untouched, nothing to override or dedupe.
- No `BreadcrumbList` JSON-LD in the theme (the visible breadcrumb is plain
  HTML); Rank Math emits breadcrumb schema site-wide.
- No duplicate `FAQPage`/`Service`/`LocalBusiness` schema in the theme — the
  CSV's Schema column is implemented in the **static** version, and in WordPress
  you enable the equivalent per page in Rank Math (below).
- Each page stores reference meta written by setup:
  `_wcool_seo_title_ref`, `_wcool_seo_desc_ref`, `_wcool_focus_kw_ref`
  (values from `SEO_Title`, `Meta_Description`, `Primary_Keyword`).

**Per-page Rank Math mapping (paste from `pages.json` → `seo` object):**

| Rank Math field | CSV column |
|---|---|
| SEO Title | `SEO_Title` |
| Meta Description | `Meta_Description` |
| Focus Keyword | `Primary_Keyword` |
| Canonical | default (= `Full_URL`) |
| Schema type | `Schema` column (Organization/Service/FAQPage/BreadcrumbList/LocalBusiness…) |
| OG image | `/assets/images/og-cover.jpg` (site default) |

Do **not** add Review/AggregateRating or Offer schema — the CSV marks both
conditional and no genuine reviews/active offers exist yet.

---

## Lead generation forms (strict 4-field contract)

Both versions expose **exactly four fields** — Name, Phone Number, Service
Type, Description. Email, company, address, budget, uploads and extra questions
are forbidden by the spec and simply do not exist in the code.

| | Static site | WordPress |
|---|---|---|
| Endpoint | **Not configured by default** — the form honestly says so and offers WhatsApp/phone instead (no fake success message) | Nonce-protected REST route `POST /wp-json/wcool/v1/enquiry` |
| Enable online submission | set `window.WCOOL_CONFIG.formEndpoint` in `docs/assets/js/main.js` (e.g. Formspree URL) | works out of the box after setup |
| Storage | n/a | `wcool_enquiry` post type (**Enquiries** in admin) + `wp_mail` to admin |
| Spam control | n/a | WP REST nonce + per-IP rate limit (5 / 10 min) |
| Success flow | redirect to `/thank-you/` when endpoint configured | redirect to `/thank-you/` |

Service Type options are the business's real services (servicing, maintenance
plan, chemical wash, overhaul, repair, troubleshooting, gas, leak, installation,
replacement, piping, parts, condenser, commercial, not-sure).

---

## Configuration requirements

| Item | Where | Notes |
|---|---|---|
| Form endpoint (static only) | `docs/assets/js/main.js` → `WCOOL_CONFIG.formEndpoint` | empty = offline-honest mode |
| Form recipient (WP) | filter `wcool_enquiry_recipient` | default = `get_option('admin_email')` |
| Analytics / GTM | not included | no measurement IDs were provided — add yours before launch; `dataLayer` events (`booking_submit`, `quote_request`) already fire |
| Blog articles (22) | separate `W_COOL_AIRCON_BLOG_POSTS.xlsx` | import with the provided workbook plugin; templates `single.php` / `home.php` are ready |
| Rank Math Pro | WP admin | per-page mapping table above |
| GBP link | already wired sitewide | https://share.google/oSuFzRfulZj8n785u |

---

## Asset management

- **Logo**: original PNG (`Modern HVAC Cooling Logo.png`) optimized to
  `logo.png` (1050px) + WebP + 338/640 responsive variants + favicon/apple-touch
  (emblem crop). Shape and proportions unchanged; on dark footers the logo sits
  on a white chip so it stays legible without recoloring.
- **Fonts**: Manrope (500–800) + Inter (400–700) self-hosted woff2 (OFL
  licenses included in `assets/fonts/`), preloaded 2 critical files, `font-display: swap`.
- **Photography**: AI-generated illustrative images (6 scenes) — all marked
  *"(illustrative)"* in alt text / captions, never presented as real customer
  jobs. WebP + JPEG variants, `loading="lazy"`, explicit dimensions.
- **Icons**: hand-written inline SVG (no icon library, no external requests).
- Theme assets are byte-identical copies of `docs/assets/`
  (`diff -q` verified) — change once in `docs/`, re-copy, re-zip.

---

## Known limitations

1. **22 blog articles are not built** (their content lives in a separate
   workbook, out of scope by design). The113 internal links to `/blog/…`
   therefore 404 until the articles are imported. The blog hub, archive,
   single-post and related-posts templates are complete.
2. **No browser screenshot testing was possible in this environment** (no
   headless browser available) — visual QA was done through structural checks,
   code review and the automated QA script; a human pass on device sizes is
   recommended before launch.
3. **Static form has no backend** until an endpoint is configured (by design —
   it never fakes success).
4. **LocalBusiness "pending address"** in the CSV was resolved with the
   *verified* registered office; if the client wants a separate customer-facing
   address, update both versions.
5. **`/404/` page**: GitHub Pages serves `docs/404.html` for unknown URLs;
   `docs/404/index.html` also exists to honour the CSV target URL.
6. WordPress menu editing is supported through the native menu; the mega-menu
   grouping (columns/brands) is structural — item order and membership can be
   edited in **Appearance → Menus**, while column grouping follows the
   service/brand sets defined in `inc/nav-data.php`.

---

## Pending client confirmations (strict status rules)

| Status | Count | Handling |
|---|---|---|
| Research Validated | 34 | built and indexable |
| Client Confirmation Required | 14 | built; specific claims listed below need sign-off before promotion |
| Proposed | 8 | built, **`noindex`** in static `<meta>` and via Rank Math robots meta in WP — remove after approval |
| Hold | 0 | — |

**Proposed (noindex until approval):** Booking / Request a Quote · Our Work /
Projects · Blog & Resource Hub · Privacy Policy · Terms & Conditions · HTML
Sitemap · 404 Error Page · Thank You.

**Client Confirmation Required (verify before promoting):** About Us (founding
date/team/awards — unverified, not published) · Contact Us (NAP confirmed
2026-12-12) · Customer Reviews (genuine reviews only, plugin-driven) ·
Promotions (no current offers, confirmed Dec 2026) · Piping Installation ·
Parts Replacement · VRV/VRF capability · all 7 brand servicing pages (model
coverage unverified). Legal pages also require the client's legal review.

**Never published anywhere:** certification/licence badges, awards, fabricated
statistics, review counts, warranty/diagnosis/cancellation fee claims not in the
owner-verified facts, HDB paperwork claims.

---

## QA

```bash
python3 build/qa_check.py
```

Checks every page for: exactly one H1, title/meta/canonical match with the CSV,
H1 text match, JSON-LD validity, resolved internal links, image `alt`,
`noindex` on Proposed pages, FAQPage/BreadcrumbList presence per Schema column,
content-H2 preservation, the strict 4-field form rule, restricted-claim scan
and sitemap/robots/asset presence.

Full results and remaining issues: **[QA_REPORT.md](QA_REPORT.md)**.
