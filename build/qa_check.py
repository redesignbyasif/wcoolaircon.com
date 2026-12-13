#!/usr/bin/env python3
"""QA checks for the generated static site (build/qa_check.py).

Validates structure, SEO markup, internal links, form rules and content
restrictions across every generated page. Prints a report; exit code 1 on
hard failures.
"""
from __future__ import annotations

import csv
import json
import re
import sys
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urljoin, urlparse

ROOT = Path(__file__).resolve().parent.parent
DOCS = ROOT / "docs"
CSV_PATH = ROOT / "build" / "W_COOL_AIRCON_MASTER_PAGES.csv"
BASE = "https://wcoolaircon.com"

errors: list[str] = []
warnings: list[str] = []
stats = {"pages": 0, "links": 0, "internal_ok": 0, "h1": 0, "schema": 0}


class Checker(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.tags = []
        self.h1 = 0
        self.title = ""
        self._in_title = False
        self.meta_desc = ""
        self.canonical = ""
        self.robots = ""
        self.schemas = 0
        self.links: list[str] = []
        self.imgs: list[tuple[str, str]] = []
        self.forms = 0
        self.form_fields: list[str] = []
        self._in_form = False
        self.lang = ""
        self.has_header = False
        self.has_footer = False
        self.has_main = False
        self.skiplink = False
        self.labels: list[str] = []
        self._label_for = None

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        self.tags.append(tag)
        if tag == "html":
            self.lang = a.get("lang", "")
        elif tag == "h1":
            self.h1 += 1
        elif tag == "title":
            self._in_title = True
        elif tag == "meta":
            if a.get("name") == "description":
                self.meta_desc = a.get("content", "")
            if a.get("name") == "robots":
                self.robots = a.get("content", "")
        elif tag == "link" and a.get("rel") == "canonical":
            self.canonical = a.get("href", "")
        elif tag == "script" and a.get("type") == "application/ld+json":
            self.schemas += 1
        elif tag == "a":
            href = a.get("href", "")
            self.links.append(href)
            if href == "#main":
                self.skiplink = True
        elif tag == "img":
            self.imgs.append((a.get("src", ""), a.get("alt")))
        elif tag == "form":
            self.forms += 1
            self._in_form = True
        elif tag in ("input", "select", "textarea") and self._in_form:
            if a.get("type") not in ("hidden", "submit", "button"):
                self.form_fields.append(a.get("name", ""))
        elif tag == "header":
            self.has_header = True
        elif tag == "footer":
            self.has_footer = True
        elif tag == "main":
            self.has_main = True
        elif tag == "label":
            self.labels.append(a.get("for", ""))

    def handle_endtag(self, tag):
        if tag == "title":
            self._in_title = False
        elif tag == "form":
            self._in_form = False

    def handle_data(self, data):
        if self._in_title:
            self.title += data


def load_pages():
    with open(CSV_PATH, newline="", encoding="utf-8") as f:
        rows = list(csv.reader(f))
    header = rows[8]
    return [dict(zip(header, r)) for r in rows[9:] if r and r[0].strip()]


def resolve_local(route: str, ref: str) -> str:
    """Resolve a root-relative or depth-relative ref against the page route."""
    return urlparse(urljoin("https://site.local" + route, ref)).path


def check_page(path: Path, page: dict | None, route: str = "/"):
    rel = path.relative_to(DOCS)
    text = path.read_text(encoding="utf-8")
    c = Checker()
    c.feed(text)
    stats["pages"] += 1
    tag = str(rel)

    # --- universal structural checks ---
    if c.h1 != 1:
        errors.append(f"{tag}: expected exactly 1 <h1>, found {c.h1}")
    else:
        stats["h1"] += 1
    if not c.title.strip():
        errors.append(f"{tag}: missing <title>")
    if not c.meta_desc:
        errors.append(f"{tag}: missing meta description")
    if not c.canonical:
        errors.append(f"{tag}: missing canonical")
    if c.lang != "en-SG":
        errors.append(f"{tag}: html lang={c.lang!r} (expected en-SG)")
    if not (c.has_header and c.has_footer and c.has_main):
        errors.append(f"{tag}: missing header/footer/main landmark")
    if not c.skiplink:
        warnings.append(f"{tag}: no skip link")
    if c.schemas:
        stats["schema"] += 1
        for m in re.finditer(r'<script type="application/ld\+json">(.*?)</script>', text, re.S):
            try:
                json.loads(m.group(1))
            except Exception as e:  # noqa: BLE001
                errors.append(f"{tag}: invalid JSON-LD ({e})")

    # --- links (root-relative, depth-relative and absolute all supported) ---
    # The root 404.html is intentionally root-absolute (served at any depth).
    root_error_doc = str(rel) == "404.html"

    def check_target(href: str, p: str):
        if p.endswith("/"):
            target = DOCS / p.lstrip("/") / "index.html"
        else:
            target = DOCS / p.lstrip("/")
        if not target.exists():
            # blog posts are provided in a separate workbook — flagged as warning
            if p.startswith("/blog/") and p != "/blog/":
                warnings.append(f"{tag}: pending blog article link {p}")
            else:
                errors.append(f"{tag}: broken internal link {href} → {p}")
        else:
            stats["internal_ok"] += 1

    for href in c.links:
        stats["links"] += 1
        if not href or href.startswith(("javascript:", "mailto:", "tel:", "#")):
            continue
        if href.startswith("http"):
            if not href.startswith(BASE):
                continue  # external
            if not root_error_doc:
                errors.append(f"{tag}: absolute internal <a href> (must be portable): {href}")
                continue
            check_target(href, urlparse(href).path or "/")
            continue
        check_target(href, resolve_local(route, href.split("#")[0].split("?")[0]))

    # --- images ---
    for src, alt in c.imgs:
        if alt is None:
            errors.append(f"{tag}: <img> without alt attribute: {src}")
        elif alt.strip() == "":
            warnings.append(f"{tag}: empty alt on {src}")
        if src.startswith(BASE):
            if not root_error_doc:
                errors.append(f"{tag}: absolute image src {src}")
        elif src and not src.startswith("http"):
            ip = resolve_local(route, src)
            if not (DOCS / ip.lstrip("/")).exists():
                errors.append(f"{tag}: broken image src {src}")

    # --- page-specific vs CSV ---
    if page:
        if c.title.strip() != page["SEO_Title"]:
            errors.append(f"{tag}: title mismatch\n  csv : {page['SEO_Title']}\n  html: {c.title.strip()}")
        if c.meta_desc != page["Meta_Description"]:
            errors.append(f"{tag}: meta description mismatch")
        want_canonical = page["Full_URL"]
        if c.canonical != want_canonical:
            errors.append(f"{tag}: canonical {c.canonical} != {want_canonical}")
        # H1 text (unescape entities before comparing with the CSV)
        import html as _html
        m = re.search(r"<h1[^>]*>(.*?)</h1>", text, re.S)
        h1_txt = _html.unescape(re.sub(r"<[^>]+>", "", m.group(1))).strip() if m else ""
        if h1_txt != page["H1"].strip():
            errors.append(f"{tag}: H1 mismatch\n  csv : {page['H1']}\n  html: {h1_txt}")
        # noindex on Proposed
        if page["Page_Status"] == "Proposed" and "noindex" not in c.robots:
            errors.append(f"{tag}: Proposed page must be noindex")
        # schema expectations
        sc = page["Schema"]
        if "FAQPage" in sc:
            if '"FAQPage"' not in text:
                warnings.append(f"{tag}: FAQPage schema expected but missing")
        if "BreadcrumbList" in sc and page["Target_URL"] != "/":
            if '"BreadcrumbList"' not in text:
                warnings.append(f"{tag}: BreadcrumbList schema expected but missing")
        # content presence: every H2 from content in html (entity-aware)
        import html as _html
        for h2 in re.findall(r"^## (.+)$", page["PAGE_CONTENT_FULL"], re.M):
            plain = re.sub(r"\[([^\]]+)\]\([^)]+\)", r"\1", h2)
            plain = plain.replace("**", "")
            if _html.escape(plain, quote=False) not in text and plain not in text:
                errors.append(f"{tag}: content H2 missing from output: {plain[:60]!r}")
        # verify markers
        if "[verify:" in text:
            errors.append(f"{tag}: unresolved [verify: ...] marker")

    # --- form rules (strict: exactly 4 fields, no extras) ---
    if c.forms:
        expected = ["name", "phone", "service_type", "description"]
        if sorted(c.form_fields) != sorted(expected):
            errors.append(f"{tag}: form fields {c.form_fields} != {expected}")

    # --- portability scan: no root-absolute href/src outside the root 404 ---
    if str(rel) != "404.html":
        for m in re.finditer(r'(href|src|srcset|data-success-url)="/(?!/)', text):
            errors.append(f"{tag}: non-portable root-absolute URL {m.group(0)!r}")

    # --- restriction scan ---
    lowered = text.lower()
    for bad in ("award-winning", "best in singapore", "#1 in singapore",
                "accredited by", "neac certified", "licensed technician",
                "certified technician", "smac certified"):
        if bad in lowered:
            errors.append(f"{tag}: restricted claim found: {bad!r}")


def main():
    pages = load_pages()
    by_path = {p["Target_URL"]: p for p in pages}

    # every CSV target must exist
    for p in pages:
        t = p["Target_URL"]
        if t == "/404/":
            if not (DOCS / "404.html").exists():
                errors.append("missing docs/404.html")
            continue
        out = DOCS / "index.html" if t == "/" else DOCS / t.strip("/") / "index.html"
        if not out.exists():
            errors.append(f"missing page for {t}")

    for f in sorted(DOCS.rglob("*.html")):
        rel = "/" + str(f.relative_to(DOCS)).replace("\\", "/")
        if f.name == "index.html":
            route = "/" if str(f.parent) == str(DOCS) else "/" + str(f.parent.relative_to(DOCS)) + "/"
        elif f.name == "404.html" and f.parent == DOCS:
            route = "/404/"
        else:
            route = rel
        check_page(f, by_path.get(route), route)

    # sitemap sanity
    sm = (DOCS / "sitemap.xml").read_text(encoding="utf-8")
    n_urls = sm.count("<loc>")
    if n_urls != 54:
        warnings.append(f"sitemap has {n_urls} urls (expected 54: 56 minus 404 & thank-you)")
    if (DOCS / "robots.txt").exists() is False:
        errors.append("missing robots.txt")

    # assets exist
    for a in ["assets/css/main.css", "assets/js/main.js", "assets/images/logo.png",
              "assets/images/favicon.png"]:
        if not (DOCS / a).exists():
            errors.append(f"missing asset {a}")

    print("=" * 64)
    print("W COOL AIRCON — STATIC SITE QA REPORT")
    print("=" * 64)
    print(f"Pages checked        : {stats['pages']}")
    print(f"Pages with 1× H1     : {stats['h1']}")
    print(f"Pages with JSON-LD   : {stats['schema']}")
    print(f"Links checked        : {stats['links']}")
    print(f"Internal links OK    : {stats['internal_ok']}")
    print(f"Errors               : {len(errors)}")
    print(f"Warnings             : {len(warnings)}")
    print("-" * 64)
    for e in errors:
        print(f"[ERROR] {e}")
    blog_warn = [w for w in warnings if "pending blog article" in w]
    other_warn = [w for w in warnings if "pending blog article" not in w]
    for w in other_warn:
        print(f"[WARN ] {w}")
    if blog_warn:
        print(f"[WARN ] {len(blog_warn)} links point to the 22 blog articles "
              f"(content supplied in a separate workbook — intentionally not built)")
    print("-" * 64)
    print("RESULT:", "FAIL" if errors else "PASS")
    return 1 if errors else 0


if __name__ == "__main__":
    sys.exit(main())
