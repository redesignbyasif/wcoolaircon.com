#!/usr/bin/env python3
"""
W COOL AIRCON — static site generator.

Reads  build/W_COOL_AIRCON_MASTER_PAGES.csv  (source of truth, 56 page records)
and renders the complete static website into docs/ (GitHub Pages ready).

Design/technical rules follow the project Master Prompt; page content, URLs,
SEO metadata, nav placement and schema requirements follow the CSV.

Usage:  python3 build/generate_site.py
"""

from __future__ import annotations

import csv
import html
import json
import re
import shutil
from datetime import date
from pathlib import Path

# --------------------------------------------------------------------------
# Configuration
# --------------------------------------------------------------------------
ROOT = Path(__file__).resolve().parent.parent
DOCS = ROOT / "docs"
CSV_PATH = ROOT / "build" / "W_COOL_AIRCON_MASTER_PAGES.csv"
WP_DATA = ROOT / "wordpress-theme" / "wcool-aircon" / "inc" / "data" / "pages.json"

BASE = "https://wcoolaircon.com"
WA = "https://wa.me/6586278810"
PHONE_TEL = "tel:+6586278810"
PHONE = "+65 8627 8810"
EMAIL = "sales@wcoolaircon.com"
GBP = "https://share.google/oSuFzRfulZj8n785u"
LEGAL_NAME = "W COOL AIRCON ENGINEERING PTE. LTD."
UEN = "202655024M"
ADDRESS = "50 Chin Swee Road, #05-05, Thong Chai Building, Singapore 169874"
TODAY = date.today().isoformat()

TAGLINE = "Professional Aircon Installation, Servicing, Repair & Maintenance Solutions in Singapore."

# --------------------------------------------------------------------------
# Navigation data (per CSV global build rules, row 5)
# --------------------------------------------------------------------------
SERVICES_NAV = [
    ("General Aircon Servicing", "/aircon-servicing-singapore/"),
    ("Aircon Maintenance", "/aircon-maintenance-singapore/"),
    ("Chemical Wash", "/aircon-chemical-wash-singapore/"),
    ("Chemical Overhaul", "/aircon-chemical-overhaul-singapore/"),
    ("Aircon Repair", "/aircon-repair-singapore/"),
    ("Aircon Troubleshooting", "/aircon-troubleshooting-singapore/"),
    ("Water Leakage Repair", "/aircon-water-leakage-repair-singapore/"),
    ("Gas Top-Up", "/aircon-gas-top-up-singapore/"),
    ("Gas Leak Repair", "/aircon-gas-leak-repair-singapore/"),
    ("Aircon Installation", "/aircon-installation-singapore/"),
    ("Aircon Replacement", "/aircon-replacement-singapore/"),
    ("Piping Installation", "/aircon-piping-installation-singapore/"),
    ("Parts Replacement", "/aircon-parts-replacement-singapore/"),
    ("Condenser Cleaning", "/aircon-condenser-cleaning-singapore/"),
]
# Mega-menu columns: all 14 services, unique, grouped by family.
MEGA_COL_1 = [SERVICES_NAV[0], SERVICES_NAV[1], SERVICES_NAV[13]]  # servicing & maintenance
MEGA_COL_2 = [SERVICES_NAV[2], SERVICES_NAV[3], SERVICES_NAV[4], SERVICES_NAV[5],
              SERVICES_NAV[6], SERVICES_NAV[12]]                    # cleaning & repair
MEGA_COL_3 = [SERVICES_NAV[9], SERVICES_NAV[10], SERVICES_NAV[11],
              SERVICES_NAV[7], SERVICES_NAV[8]]                     # installation & gas
BRANDS_NAV = [
    ("Daikin", "/daikin-aircon-servicing/"),
    ("Mitsubishi Electric", "/mitsubishi-electric-aircon-servicing/"),
    ("Mitsubishi Heavy Industries", "/mitsubishi-heavy-industries-aircon-servicing/"),
    ("Panasonic", "/panasonic-aircon-servicing/"),
    ("Toshiba", "/toshiba-aircon-servicing/"),
    ("Midea", "/midea-aircon-servicing/"),
    ("Fujitsu", "/fujitsu-aircon-servicing/"),
]
RESIDENTIAL_NAV = [
    ("HDB Flats", "/hdb-aircon-servicing/"),
    ("Condominiums", "/condo-aircon-servicing/"),
    ("Landed Properties", "/landed-property-aircon-servicing/"),
]
COMMERCIAL_NAV = [
    ("Commercial Overview", "/commercial-aircon-servicing-singapore/"),
    ("Office Aircon", "/office-aircon-servicing/"),
    ("Ducted Systems", "/ducted-aircon-services-singapore/"),
    ("VRV / VRF Systems", "/vrv-vrf-aircon-services-singapore/"),
    ("Ceiling Cassettes", "/cassette-aircon-servicing-singapore/"),
    ("Maintenance Contracts", "/commercial-aircon-maintenance-contract/"),
]
AREAS_NAV = [
    ("Tampines", "/aircon-servicing-tampines/"),
    ("Bedok", "/aircon-servicing-bedok/"),
    ("Jurong", "/aircon-servicing-jurong/"),
    ("Woodlands", "/aircon-servicing-woodlands/"),
    ("Yishun", "/aircon-servicing-yishun/"),
    ("Sengkang & Punggol", "/aircon-servicing-sengkang-punggol/"),
    ("Hougang", "/aircon-servicing-hougang/"),
    ("Ang Mo Kio", "/aircon-servicing-ang-mo-kio/"),
    ("Clementi", "/aircon-servicing-clementi/"),
    ("Toa Payoh & Novena", "/aircon-servicing-toa-payoh-novena/"),
]
PRICING_NAV = [
    ("Servicing Prices & Packages", "/aircon-servicing-price/"),
    ("Installation Cost Guide", "/aircon-installation-cost-singapore/"),
]
RESOURCES_NAV = [
    ("Blog & Guides", "/blog/"),
    ("Price & Packages", "/aircon-servicing-price/"),
    ("Installation Costs", "/aircon-installation-cost-singapore/"),
    ("Promotions", "/promotions/"),
    ("Customer Reviews", "/reviews/"),
    ("Our Work", "/our-work/"),
    ("Book a Service", "/booking/"),
]
COMPANY_NAV = [
    ("About Us", "/about-us/"),
    ("Contact Us", "/contact-us/"),
]
LEGAL_NAV = [
    ("Privacy Policy", "/privacy-policy/"),
    ("Terms & Conditions", "/terms-conditions/"),
    ("HTML Sitemap", "/sitemap/"),
]

SERVICE_TYPE_OPTIONS = [
    "General aircon servicing",
    "Maintenance plan / contract",
    "Chemical wash",
    "Chemical overhaul",
    "Aircon repair / fault fixing",
    "Troubleshooting / diagnosis",
    "Gas top-up or leak check",
    "Water leakage repair",
    "New installation",
    "Replacement / upgrade",
    "Piping works",
    "Parts replacement",
    "Condenser cleaning",
    "Commercial / office aircon",
    "Not sure — please advise",
]

EYEBROW_BY_TYPE = {
    "Homepage": "",
    "Service": "Aircon Services",
    "Residential": "Residential Solutions",
    "Commercial": "Commercial Solutions",
    "Brand": "Brands We Service",
    "Pricing": "Pricing",
    "Location": "Areas We Serve",
    "Hub": "Resources",
    "Company": "Company",
    "Conversion": "Get Started",
    "Trust": "Customer Trust",
    "Promotion": "Promotions",
    "Utility": "Support",
}

# --------------------------------------------------------------------------
# Small helpers
# --------------------------------------------------------------------------
LINK_RE = re.compile(r"\[([^\]]+)\]\(([^)\s]+)\)")
BOLD_RE = re.compile(r"\*\*([^*]+)\*\*")

ICONS = {
    "whatsapp": '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.65-2.04-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.6-.92-2.2-.24-.58-.48-.5-.67-.5h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.87 1.22 3.07.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.09 1.75-.72 2-1.4.25-.7.25-1.28.17-1.4-.07-.13-.27-.2-.57-.35zM12.04 21.5h-.01a9.4 9.4 0 0 1-4.79-1.31l-.34-.2-3.56.93.95-3.47-.22-.36a9.42 9.42 0 0 1-1.44-5.01c0-5.2 4.24-9.43 9.45-9.43 2.52 0 4.9.98 6.68 2.76a9.36 9.36 0 0 1 2.76 6.68c0 5.2-4.24 9.43-9.44 9.43zM20.5 3.49A11.8 11.8 0 0 0 12.04 0C5.5 0 .18 5.31.18 11.84c0 2.09.55 4.13 1.59 5.93L.08 24l6.37-1.67a11.85 11.85 0 0 0 5.59 1.42h.01c6.54 0 11.86-5.31 11.86-11.84 0-3.17-1.24-6.15-3.41-8.42z"/></svg>',
    "phone": '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
    "mail": '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>',
    "clock": '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>',
    "chat": '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
    "building": '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M8 10h.01M16 10h.01M8 14h.01M16 14h.01M12 6h.01M12 10h.01M12 14h.01"/></svg>',
    "receipt": '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 2v20l2-1.5L8 22l2-1.5L12 22l2-1.5L16 22l2-1.5L20 22V2l-2 1.5L16 2l-2 1.5L12 2l-2 1.5L8 2 6 3.5z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>',
    "pin": '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>',
    "check": '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
    "arrow": '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>',
    "caret": '<svg class="caret" width="11" height="7" viewBox="0 0 12 8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 1.5 6 6.5 11 1.5"/></svg>',
    "search": '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>',
}


def portable_urls(html_doc: str, depth: int) -> str:
    """Rewrite root-relative URLs to depth-relative ones.

    The site must work at ANY base path: GitHub Pages project URL
    (/wcoolaircon.com/...), the custom domain root (https://wcoolaircon.com)
    and a local server. Absolute URLs (canonical, OG, JSON-LD, wa.me, tel:)
    are untouched; root files like sitemap.xml keep absolute production URLs.
    """
    prefix = "../" * depth

    def attr_repl(m: re.Match) -> str:
        target = prefix + m.group(2)
        if target == "":
            target = "./"
        return f'{m.group(1)}="{target}"'

    html_doc = re.sub(r'(href|src|srcset|data-success-url)="/(?!/)([^"]*)"', attr_repl, html_doc)
    # continuation URLs inside srcset lists: ', /assets/… 640w'
    html_doc = re.sub(r'(?<=, )/(?!/)', prefix, html_doc)
    return html_doc


def esc(s: str) -> str:
    return html.escape(s or "", quote=False)


def esc_a(s: str) -> str:
    return html.escape(s or "", quote=True)


def apply_bold(text: str) -> str:
    return BOLD_RE.sub(r"<strong>\1</strong>", text)


def inline(text: str) -> str:
    """Render inline markdown: links + bold. Internal domain → root-relative."""
    stash: list[str] = []

    def _link(m: re.Match) -> str:
        label, href = m.group(1), m.group(2)
        if href.startswith(BASE):
            href = href[len(BASE):] or "/"
        label_e = apply_bold(esc(label))
        stash.append(f'<a href="{esc_a(href)}">{label_e}</a>')
        return f"\x00{len(stash) - 1}\x00"

    text = LINK_RE.sub(_link, text)
    text = esc(text)
    text = apply_bold(text)
    for i, ph in enumerate(stash):
        text = text.replace(f"\x00{i}\x00", ph)
    return text


def strip_md(text: str) -> str:
    """Plain text for schema answers / summaries."""
    text = LINK_RE.sub(r"\1", text)
    text = BOLD_RE.sub(r"\1", text)
    return html.unescape(re.sub(r"<[^>]+>", "", text)).strip()


# --------------------------------------------------------------------------
# Content parsing
# --------------------------------------------------------------------------
def parse_table(rows: list[str]):
    def cells(line: str) -> list[str]:
        parts = line.strip().strip("|").split("|")
        return [c.strip() for c in parts]

    header = cells(rows[0])
    body = []
    for r in rows[1:]:
        if re.fullmatch(r"[\s:|-]+", r.strip().strip("|")):
            continue
        body.append(cells(r))
    if not header:
        return None
    return {"header": header, "rows": body}


def parse_blocks(content: str):
    lines = content.split("\n")
    blocks = []
    i = 0
    while i < len(lines):
        s = lines[i].strip()
        if not s:
            i += 1
            continue
        if s.startswith("## "):
            blocks.append(("h2", s[3:].strip()))
            i += 1
            continue
        if s.startswith("|"):
            rows = []
            while i < len(lines) and lines[i].strip().startswith("|"):
                rows.append(lines[i].strip())
                i += 1
            t = parse_table(rows)
            if t:
                blocks.append(("table", t))
            continue
        if s.startswith("- "):
            items = []
            while i < len(lines) and lines[i].strip().startswith("- "):
                items.append(lines[i].strip()[2:].strip())
                i += 1
            blocks.append(("ul", items))
            continue
        if re.match(r"^\d+\.\s", s):
            items = []
            while i < len(lines) and re.match(r"^\d+\.\s", lines[i].strip()):
                items.append(re.sub(r"^\d+\.\s+", "", lines[i].strip()))
                i += 1
            blocks.append(("ol", items))
            continue
        para = [s]
        i += 1
        while i < len(lines):
            t = lines[i].strip()
            if (not t or t.startswith("## ") or t.startswith("|")
                    or t.startswith("- ") or re.match(r"^\d+\.\s", t)):
                break
            para.append(t)
            i += 1
        blocks.append(("para", " ".join(para)))
    return blocks


def parse_faq_para(text: str):
    """Split a FAQ paragraph into Q/A items + trailing non-FAQ text."""
    spans = list(BOLD_RE.finditer(text))
    question_idx = [k for k, m in enumerate(spans) if m.group(1).strip().endswith("?")]
    if not question_idx:
        return [], [text]

    items = []
    trailing = []
    pre = text[: spans[question_idx[0]].start()].strip()
    if pre:
        trailing.append(pre)

    last_q = question_idx[-1]
    # trailing segment: from a non-question bold after the last question
    tail_start = len(text)
    for k in range(last_q + 1, len(spans)):
        if not spans[k].group(1).strip().endswith("?"):
            tail_start = spans[k].start()
            break

    for n, qi in enumerate(question_idx):
        q = spans[qi].group(1).strip()
        ans_end = spans[question_idx[n + 1]].start() if n + 1 < len(question_idx) else tail_start
        ans_raw = text[spans[qi].end():ans_end].strip()
        # drop a non-question bold inside the answer window's tail (kept inline otherwise)
        items.append({"q": q, "a_raw": ans_raw})

    if tail_start < len(text):
        trailing.append(text[tail_start:].strip())
    return items, [t for t in trailing if t]


def render_faq(items) -> tuple[str, list]:
    out = ['<div class="faq">']
    schema_items = []
    for it in items:
        q_html = inline(it["q"])
        a_html = inline(it["a_raw"]) if it["a_raw"] else ""
        out.append(f'<div class="faq-item"><h3>{q_html}</h3><p>{a_html}</p></div>')
        schema_items.append({"q": strip_md(it["q"]), "a": strip_md(it["a_raw"])})
    out.append("</div>")
    return "".join(out), schema_items


def render_blocks(blocks) -> tuple[str, list, int]:
    """Return (html, faq_schema_items, h2_count)."""
    out = []
    faq_schema: list = []
    h2_count = 0
    in_faq = False
    for kind, val in blocks:
        if kind == "h2":
            h2_count += 1
            in_faq = "faq" in val.lower()
            out.append(f"<h2>{inline(val)}</h2>")
            continue
        if kind == "para":
            if in_faq:
                items, trailing = parse_faq_para(val)
                if items:
                    html_faq, schema_items = render_faq(items)
                    out.append(html_faq)
                    faq_schema.extend(schema_items)
                for t in trailing:
                    out.append(f"<p>{inline(t)}</p>")
            else:
                out.append(f"<p>{inline(val)}</p>")
            continue
        if kind == "ul":
            lis = "".join(f"<li>{inline(i)}</li>" for i in val)
            out.append(f"<ul>{lis}</ul>")
            continue
        if kind == "ol":
            lis = "".join(f"<li>{inline(i)}</li>" for i in val)
            out.append(f"<ol>{lis}</ol>")
            continue
        if kind == "table":
            head = "".join(f"<th scope='col'>{inline(c)}</th>" for c in val["header"])
            body = "".join(
                "<tr>" + "".join(f"<td>{inline(c)}</td>" for c in row) + "</tr>"
                for row in val["rows"]
            )
            out.append(
                f'<div class="table-wrap" role="region" aria-label="Data table" tabindex="0">'
                f"<table><thead><tr>{head}</tr></thead><tbody>{body}</tbody></table></div>"
            )
            continue
    return "".join(out), faq_schema, h2_count


def insert_figure(body_html: str, h2_count: int, figure_html: str, before_h2_index: int = 3) -> str:
    """Insert a figure before the N-th <h2> of the rendered body (visual rhythm)."""
    if h2_count < before_h2_index:
        return body_html
    parts = re.split(r"(?=<h2>)", body_html)
    if len(parts) <= before_h2_index:
        return body_html
    parts.insert(before_h2_index, figure_html)
    return "".join(parts)


# --------------------------------------------------------------------------
# Page assets / images
# --------------------------------------------------------------------------
IMG_ALTS_CSV: dict[str, str] = {}


def page_image(page) -> tuple[str, str] | None:
    """Return (filename, alt) for the page's hero/figure image, or None."""
    pid, ptype = page["Page_ID"], page["Page_Type"]
    if ptype == "Homepage":
        return "hero-technician.jpg", IMG_ALTS_CSV.get(pid, "W COOL AIRCON technician servicing a wall-mounted aircon unit in Singapore")
    if ptype == "Service":
        if pid in ("WC-SVC-03", "WC-SVC-04", "WC-SVC-15"):
            return "chemical-wash.jpg", IMG_ALTS_CSV.get(pid, "Aircon chemical wash cleaning a dirty evaporator coil in a Singapore home")
        if pid in ("WC-SVC-08", "WC-SVC-09", "WC-SVC-13", "WC-SVC-14"):
            return "installation.jpg", IMG_ALTS_CSV.get(pid, "Aircon installation with neat copper piping in a Singapore home")
        return "hero-technician.jpg", IMG_ALTS_CSV.get(pid, "W COOL AIRCON technician servicing a wall-mounted aircon unit in Singapore")
    if ptype in ("Residential", "Location"):
        return "residential-hdb.jpg", IMG_ALTS_CSV.get(pid, "Singapore HDB estate where W COOL AIRCON provides aircon servicing")
    if ptype == "Commercial":
        return "commercial-office.jpg", IMG_ALTS_CSV.get(pid, "Office ceiling cassette aircon serviced by W COOL AIRCON in Singapore")
    if pid == "WC-PRC-02":
        return "installation.jpg", IMG_ALTS_CSV.get(pid, "Aircon installation in progress in a Singapore home")
    if ptype == "Pricing":
        return "hero-technician.jpg", IMG_ALTS_CSV.get(pid, "W COOL AIRCON technician servicing an aircon unit in Singapore")
    if pid in ("WC-INFO-01", "WC-INFO-02", "WC-INFO-03", "WC-INFO-04",
               "WC-INFO-05", "WC-INFO-06"):
        return "technician-phone.jpg", IMG_ALTS_CSV.get(pid, "W COOL AIRCON technician confirming an aircon service appointment in Singapore")
    if pid == "WC-SVC-00":
        return "hero-technician.jpg", IMG_ALTS_CSV.get(pid, "W COOL AIRCON aircon services in Singapore")
    if pid == "WC-BLOG-00":
        return "installation.jpg", IMG_ALTS_CSV.get(pid, "Aircon installation guide illustration for W COOL AIRCON Singapore")
    return None


def picture_html(fname: str, alt: str, *, lazy: bool = True, cls: str = "",
                 caption: str | None = None) -> str:
    src = f"/assets/images/{fname}"
    webp = src.rsplit(".", 1)[0] + ".webp"
    cls_attr = f' class="{cls}"' if cls else ""
    loading = ' loading="lazy" decoding="async"' if lazy else ' fetchpriority="high" decoding="async"'
    img = (f'<picture><source type="image/webp" srcset="{webp}" sizes="(max-width:960px) 100vw, 560px">'
           f'<img src="{src}"{cls_attr} alt="{esc_a(alt)}" width="1376" height="768"{loading}></picture>')
    if caption:
        return f"<figure>{img}<figcaption>{esc(caption)}</figcaption></figure>"
    return f"<figure>{img}</figure>"


# --------------------------------------------------------------------------
# CTA mapping
# --------------------------------------------------------------------------
def cta_href(label: str, kind: str, page) -> str:
    l = (label or "").lower()
    if "whatsapp" in l:
        return WA
    if l.startswith("call") or "call us" in l:
        return PHONE_TEL
    overrides = {
        ("WC-INFO-01", "primary"): "/contact-us/",
        ("WC-INFO-01", "secondary"): "/reviews/",
        ("WC-INFO-02", "secondary"): "#enquiry",
        ("WC-INFO-03", "primary"): "#enquiry",
        ("WC-INFO-04", "primary"): "/our-work/",
        ("WC-INFO-04", "secondary"): "/reviews/",
        ("WC-INFO-05", "primary"): "/booking/",
        ("WC-INFO-05", "secondary"): "/services/",
        ("WC-INFO-06", "primary"): "/aircon-servicing-price/",
        ("WC-INFO-06", "secondary"): "/aircon-servicing-price/",
        ("WC-SVC-04", "secondary"): "/aircon-chemical-wash-singapore/",
        ("WC-SVC-06", "secondary"): "/aircon-troubleshooting-singapore/",
        ("WC-SVC-10", "secondary"): "/aircon-gas-leak-repair-singapore/",
        ("WC-SVC-11", "secondary"): "/aircon-gas-top-up-singapore/",
        ("WC-SVC-12", "secondary"): "/aircon-troubleshooting-singapore/",
        ("WC-RES-01", "secondary"): "/aircon-installation-singapore/",
        ("WC-RES-02", "secondary"): "/condo-aircon-servicing/",
        ("WC-RES-03", "secondary"): "/commercial-aircon-maintenance-contract/",
        ("WC-COM-01", "secondary"): "/commercial-aircon-maintenance-contract/",
        ("WC-COM-03", "secondary"): "/landed-property-aircon-servicing/",
        ("WC-COM-05", "secondary"): "/aircon-servicing-price/",
        ("WC-COM-06", "secondary"): "/commercial-aircon-servicing-singapore/",
        ("WC-BLOG-00", "primary"): "/blog/",
        ("WC-BLOG-00", "secondary"): "/aircon-troubleshooting-singapore/",
        ("SUP-01", "primary"): "/contact-us/",
        ("SUP-02", "primary"): "/contact-us/",
        ("SUP-03", "primary"): "/services/",
        ("SUP-04", "primary"): "/",
        ("SUP-04", "secondary"): "/booking/",
        ("SUP-05", "primary"): WA,
        ("SUP-05", "secondary"): "/services/",
        ("WC-PRC-02", "secondary"): "/aircon-installation-singapore/",
    }
    key = (page["Page_ID"], kind)
    if key in overrides:
        return overrides[key]
    if kind == "secondary":
        if any(k in l for k in ("rate card", "pricing", "price", "what's included",
                                "pricing factors")):
            return "/aircon-servicing-price/"
        if "installation cost" in l or "installation guide" in l:
            return "/aircon-installation-cost-singapore/"
        if "installation page" in l:
            return "/aircon-installation-singapore/"
        if "review" in l:
            return "/reviews/"
        if "contract" in l:
            return "/commercial-aircon-servicing-singapore/"
        if "diagnostic" in l or "troubleshoot" in l:
            return "/aircon-troubleshooting-singapore/"
        if "guide" in l or "read" in l or "understand" in l:
            return "/blog/"
        if "services" in l:
            return "/services/"
    return "/booking/"


# --------------------------------------------------------------------------
# Schema (JSON-LD)
# --------------------------------------------------------------------------
def build_schema(page, path: str, faq_items: list, lead: str) -> str:
    schema_col = page.get("Schema", "")
    graph = []

    def org_node():
        return {
            "@type": "Organization",
            "@id": f"{BASE}#organization",
            "name": LEGAL_NAME,
            "alternateName": "W COOL AIRCON",
            "url": BASE + "/",
            "logo": {"@type": "ImageObject", "url": f"{BASE}/assets/images/logo.png",
                     "width": 1050, "height": 373},
            "image": f"{BASE}/assets/images/og-cover.jpg",
            "telephone": PHONE,
            "email": EMAIL,
            "taxID": f"UEN {UEN}",
            "address": address_node(),
            "contactPoint": {
                "@type": "ContactPoint",
                "telephone": PHONE,
                "email": EMAIL,
                "contactType": "customer service",
                "areaServed": "SG",
                "availableLanguage": ["English"],
            },
            "sameAs": [GBP],
        }

    def address_node():
        return {
            "@type": "PostalAddress",
            "streetAddress": "50 Chin Swee Road, #05-05, Thong Chai Building",
            "addressLocality": "Singapore",
            "postalCode": "169874",
            "addressCountry": "SG",
        }

    def website_node():
        return {
            "@type": "WebSite",
            "@id": f"{BASE}#website",
            "url": BASE + "/",
            "name": "W COOL AIRCON",
            "publisher": {"@id": f"{BASE}#organization"},
        }

    def localbusiness_node(area: str | None = None):
        node = {
            "@type": "LocalBusiness",
            "@id": f"{BASE}#localbusiness",
            "name": LEGAL_NAME,
            "alternateName": "W COOL AIRCON",
            "image": f"{BASE}/assets/images/og-cover.jpg",
            "url": BASE + "/",
            "telephone": PHONE,
            "email": EMAIL,
            "address": address_node(),
            "priceRange": "$$",
            "currenciesAccepted": "SGD",
            "paymentAccepted": "Cash, Card, PayNow, Bank Transfer",
            "openingHours": "Mo-Su 00:00-23:59",
            "areaServed": area or "Singapore",
            "parentOrganization": {"@id": f"{BASE}#organization"},
        }
        return node

    def breadcrumb_node():
        crumbs = visible_breadcrumb(path)
        return {
            "@type": "BreadcrumbList",
            "itemListElement": [
                {"@type": "ListItem", "position": i + 1, "name": strip_md(t),
                 "item": (BASE + u) if u else BASE + "/"}
                for i, (t, u) in enumerate(crumbs)
            ],
        }

    def service_node():
        return {
            "@type": "Service",
            "name": page["H1"],
            "description": page["Meta_Description"],
            "url": page["Full_URL"],
            "serviceType": page["Primary_Keyword"] or page["Page_Name"],
            "provider": {"@id": f"{BASE}#organization"},
            "areaServed": {"@type": "Country", "name": "Singapore"},
            "urlTemplate": page["Full_URL"],
        }

    def faq_node():
        return {
            "@type": "FAQPage",
            "mainEntity": [
                {"@type": "Question", "name": it["q"],
                 "acceptedAnswer": {"@type": "Answer", "text": it["a"]}}
                for it in faq_items
            ],
        }

    def simple_page_node(t: str):
        return {"@type": t, "name": page["H1"], "url": page["Full_URL"],
                "isPartOf": {"@id": f"{BASE}#website"}}

    if "Organization" in schema_col:
        graph.append(org_node())
    if "WebSite" in schema_col:
        graph.append(website_node())
    if "LocalBusiness" in schema_col:
        area = None
        if page["Page_Type"] == "Location":
            area = page["Page_Name"].replace("Aircon Servicing ", "").strip() + ", Singapore"
        graph.append(localbusiness_node(area))
    if "Service" in schema_col:
        graph.append(service_node())
    if "FAQPage" in schema_col and faq_items:
        graph.append(faq_node())
    if "BreadcrumbList" in schema_col and path != "/":
        graph.append(breadcrumb_node())
    if "CollectionPage" in schema_col:
        graph.append(simple_page_node("CollectionPage"))
    if "AboutPage" in schema_col:
        graph.append(simple_page_node("AboutPage"))
    if "ContactPage" in schema_col:
        graph.append(simple_page_node("ContactPage"))
    if "Blog" in schema_col:
        # BlogPosting entries are deferred until the 22 articles exist.
        graph.append({"@type": "Blog", "name": "W COOL AIRCON Guides & Resources",
                      "url": f"{BASE}/blog/", "publisher": {"@id": f"{BASE}#organization"}})
    if not graph:
        return ""
    return json.dumps({"@context": "https://schema.org", "@graph": graph},
                      ensure_ascii=False, indent=None)


# --------------------------------------------------------------------------
# Breadcrumbs / navigation rendering
# --------------------------------------------------------------------------
CRUMB_TITLES = {
    "/": "Home",
    "/services/": "Services",
    "/aircon-servicing-price/": "Pricing",
}


def visible_breadcrumb(path: str) -> list[tuple[str, str]]:
    if path == "/":
        return [("Home", "")]
    segs = [s for s in path.strip("/").split("/") if s]
    crumbs = [("Home", "/")]
    # parent for service & brand pages
    if path.startswith(("/aircon-", "/daikin-", "/mitsubishi-", "/panasonic-",
                        "/toshiba-", "/midea-", "/fujitsu-")) and path not in (
            "/aircon-servicing-price/", "/aircon-installation-cost-singapore/"):
        if path not in ("/aircon-servicing-singapore/",):  # all service pages get Services parent
            pass
    title_map = {p["Target_URL"]: p["Page_Name"] for p in PAGES}
    # add Services parent for Service & Brand types
    page = PAGE_BY_PATH.get(path)
    if page and page["Page_Type"] in ("Service", "Brand"):
        crumbs.append(("Services", "/services/"))
    for i, seg in enumerate(segs):
        u = "/" + "/".join(segs[: i + 1]) + "/"
        name = title_map.get(u, seg.replace("-", " ").title())
        if u == "/services/" and any(c[1] == "/services/" for c in crumbs):
            continue
        crumbs.append((name, u))
    # replace last with page name (nicer)
    if page:
        crumbs[-1] = (page["Page_Name"], path)
    return crumbs


def breadcrumb_html(path: str) -> str:
    crumbs = visible_breadcrumb(path)
    items = []
    for i, (t, u) in enumerate(crumbs):
        last = i == len(crumbs) - 1
        if last or not u:
            items.append(f'<li><span aria-current="page">{esc(t)}</span></li>')
        else:
            items.append(f'<li><a href="{esc_a(u)}">{esc(t)}</a></li>')
    sep = '<li aria-hidden="true"><span class="sep">/</span></li>'
    joined = sep.join(items)
    return (f'<nav aria-label="Breadcrumb"><ol class="breadcrumb">{joined}</ol></nav>')


def is_current(target: str, path: str) -> bool:
    return target == path


def nav_link(href: str, label: str, path: str, cls: str = "") -> str:
    cur = ' aria-current="page"' if is_current(href, path) else ""
    c = f' class="{cls}"' if cls else ""
    return f'<a href="{esc_a(href)}"{c}{cur}>{esc(label)}</a>'


def header_html(path: str) -> str:
    mega_cols = [MEGA_COL_1, MEGA_COL_2, MEGA_COL_3]

    def col(items):
        return "".join(nav_link(u, l, path) for l, u in items)

    brands = "".join(nav_link(u, l, path) for l, u in BRANDS_NAV)
    services_active = path in {u for _, u in SERVICES_NAV + BRANDS_NAV + [("/services/", "/services/")]} or path == "/services/"
    solutions_active = path in {u for _, u in RESIDENTIAL_NAV + COMMERCIAL_NAV}
    areas_active = path in {u for _, u in AREAS_NAV}
    pricing_active = path in {u for _, u in PRICING_NAV}

    def parent_btn(label, expanded_id, active):
        cls = "nav-parent" + (" is-active" if active else "")
        return (f'<button type="button" class="{cls}" aria-expanded="false" '
                f'aria-controls="{expanded_id}">{esc(label)} {ICONS["caret"]}</button>')

    def li_open(open_cls: bool) -> str:
        return '<li class="has-dropdown">' if open_cls else "<li>"

    return f"""<header class="site-header" id="top">
<div class="container header-inner">
  <a class="brand" href="/" aria-label="W COOL AIRCON — home">
    <picture>
      <source type="image/webp" srcset="/assets/images/logo-338.webp 338w, /assets/images/logo-640.webp 640w" sizes="170px">
      <img src="/assets/images/logo-338.png" srcset="/assets/images/logo-338.png 338w, /assets/images/logo-640.png 640w" sizes="170px" width="338" height="120" alt="W COOL AIRCON Engineering Pte. Ltd. — aircon repair, service and engineering in Singapore">
    </picture>
  </a>
  <ul class="main-nav" id="primary-nav">
    <li class="has-dropdown">
      {parent_btn("Services", "mega-services", services_active)}
      <div class="mega" id="mega-services">
        <div class="mega-col"><span class="dropdown-label">Servicing &amp; Maintenance</span>{col(MEGA_COL_1)}</div>
        <div class="mega-col"><span class="dropdown-label">Cleaning &amp; Repair</span>{col(MEGA_COL_2)}</div>
        <div class="mega-col"><span class="dropdown-label">Installation &amp; Gas</span>{col(MEGA_COL_3)}</div>
        <div class="mega-col"><div class="mega-brands"><span class="dropdown-label">Brands we service</span>{brands}</div></div>
        <div class="mega-foot">
          {nav_link("/services/", "All services overview", path, "btn btn-ghost btn-sm")}
          <span class="note">All major brands · All system types · Island-wide Singapore</span>
        </div>
      </div>
    </li>
    <li class="has-dropdown">
      {parent_btn("Solutions", "drop-solutions", solutions_active)}
      <div class="dropdown" id="drop-solutions">
        <span class="dropdown-label">Residential</span>{col(RESIDENTIAL_NAV)}
        <span class="dropdown-label">Commercial</span>{col(COMMERCIAL_NAV)}
      </div>
    </li>
    <li class="has-dropdown">
      {parent_btn("Pricing", "drop-pricing", pricing_active)}
      <div class="dropdown" id="drop-pricing">{col(PRICING_NAV)}</div>
    </li>
    <li>{nav_link("/blog/", "Blog", path)}</li>
    <li class="has-dropdown">
      {parent_btn("Areas We Serve", "drop-areas", areas_active)}
      <div class="dropdown dropdown-wide" id="drop-areas">
        <span class="dropdown-label">Singapore-wide coverage — key areas</span>
        <div class="areas-grid">{col(AREAS_NAV)}</div>
      </div>
    </li>
    <li>{nav_link("/about-us/", "About", path)}</li>
    <li>{nav_link("/contact-us/", "Contact", path)}</li>
  </ul>
  <div class="header-actions">
    <a class="header-phone" href="{PHONE_TEL}" aria-label="Call {PHONE}">{ICONS["phone"]}<span>{PHONE}</span></a>
    <a class="btn btn-wa btn-sm" href="{WA}" target="_blank" rel="noopener">{ICONS["whatsapp"]}<span>WhatsApp</span></a>
    <a class="btn btn-primary btn-sm" href="/booking/">Book Now</a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Toggle navigation menu"><span class="bar"></span></button>
  </div>
</div>
</header>"""


def footer_html(path: str) -> str:
    def links(items):
        return "".join(f"<li>{nav_link(u, l, path)}</li>" for l, u in items)

    services_li = f'<li>{nav_link("/services/", "All Services", path)}</li>' + links(SERVICES_NAV)
    return f"""<footer class="site-footer">
<div class="container">
  <div class="footer-main">
    <div class="footer-brand">
      <a class="f-logo" href="/" aria-label="W COOL AIRCON — home">
        <img src="/assets/images/logo-640.png" width="186" height="66" alt="W COOL AIRCON Engineering Pte. Ltd. logo" loading="lazy">
      </a>
      <p class="f-tag">{esc(TAGLINE)} Honest diagnosis, written quotes and GST-inclusive pricing across Singapore.</p>
      <span class="f-uen">{ICONS["building"]} Registered in Singapore · UEN {UEN}</span>
    </div>
    <div class="footer-col">
      <h4>{nav_link("/services/", "Services", path)}</h4>
      <ul>{services_li}</ul>
    </div>
    <div class="footer-col">
      <h4>Solutions</h4>
      <span class="sub-label">Residential</span>
      <ul>{links(RESIDENTIAL_NAV)}</ul>
      <span class="sub-label">Commercial</span>
      <ul>{links(COMMERCIAL_NAV)}</ul>
    </div>
    <div class="footer-col">
      <h4>Resources</h4>
      <ul>{links(RESOURCES_NAV)}</ul>
    </div>
    <div class="footer-col">
      <h4>Areas We Serve</h4>
      <ul>{links(AREAS_NAV)}</ul>
    </div>
    <div class="footer-col">
      <h4>Company</h4>
      <ul>{links(COMPANY_NAV)}</ul>
    </div>
    <div class="footer-col">
      <h4>Legal</h4>
      <ul>{links(LEGAL_NAV)}</ul>
    </div>
  </div>
  <div class="footer-nap">
    <div>
      <h4>Registered business</h4>
      <address>
        <span class="nap-name">{LEGAL_NAME}</span><br>
        UEN {UEN} · ACRA business registration<br>
        {esc(ADDRESS)}
      </address>
    </div>
    <div>
      <h4>Contact</h4>
      <address>
        Phone &amp; WhatsApp: <a href="{PHONE_TEL}">{PHONE}</a><br>
        Email: <a href="mailto:{EMAIL}">{EMAIL}</a><br>
        <a href="{GBP}" target="_blank" rel="noopener">Google Business Profile</a>
      </address>
    </div>
    <div>
      <h4>Operating hours</h4>
      <address>
        Open 24 hours, 7 days a week<br>
        Enquiries answered within 1 hour (maximum)<br>
        Island-wide Singapore coverage
      </address>
    </div>
  </div>
  <div class="footer-bottom">
    <span>© <span data-year>{date.today().year}</span> {LEGAL_NAME}. All rights reserved.</span>
    <span class="fb-links">
      {nav_link("/privacy-policy/", "Privacy Policy", path)}
      {nav_link("/terms-conditions/", "Terms & Conditions", path)}
      {nav_link("/sitemap/", "Sitemap", path)}
    </span>
    <span class="gst-note">All prices quoted on this website are inclusive of 9% GST. Business registration verified with ACRA (UEN {UEN}) — registration only; no technical certifications, HVAC licences or professional accreditations are claimed or displayed.</span>
  </div>
</div>
</footer>
<div class="mobile-cta" aria-label="Quick contact">
  <a class="btn btn-wa" href="{WA}" target="_blank" rel="noopener">{ICONS["whatsapp"]} WhatsApp</a>
  <a class="btn btn-primary" href="/booking/">Book Now</a>
</div>"""


# --------------------------------------------------------------------------
# Hero / CTA / form blocks
# --------------------------------------------------------------------------
def hero_html(page, path: str, lead: str) -> str:
    ptype = page["Page_Type"]
    pid = page["Page_ID"]
    eyebrow = EYEBROW_BY_TYPE.get(ptype, "")
    h1 = esc(page["H1"])
    crumb = breadcrumb_html(path)
    img = page_image(page)

    cta_p = page["Primary_CTA"]
    cta_s = page["Secondary_CTA"]
    btns = hero_buttons(cta_p, cta_s, page)

    pill = f'<span class="pill"><span class="dot"></span>{esc(eyebrow)}</span>' if eyebrow else ""

    if pid == "WC-HOME-01":
        return f"""<section class="hero hero-dark">
  <div class="container hero-inner">
    <div>
      {crumb}
      <span class="pill"><span class="dot"></span>Air Conditioning Services · Singapore</span>
      <h1>{h1}</h1>
      <p class="hero-lead">{esc(lead)}</p>
      <div class="hero-cta">{btns}</div>
    </div>
    <div class="hero-figure">
      {picture_html("hero-technician.jpg", "W COOL AIRCON technician servicing a wall-mounted aircon unit in a Singapore home (illustrative)", lazy=False)}
    </div>
  </div>
</section>"""

    split_types = ("Service", "Residential", "Commercial", "Brand", "Pricing")
    if ptype in split_types and img:
        alt = img[1] + " (illustrative)"
        return f"""<section class="hero hero-light split">
  <div class="container hero-inner">
    <div>
      {crumb}
      {pill}
      <h1>{h1}</h1>
      <p class="hero-lead">{esc(lead)}</p>
      <div class="hero-cta">{btns}</div>
    </div>
    <div class="hero-figure">{picture_html(img[0], alt, lazy=False)}</div>
  </div>
</section>"""

    # centered light hero
    return f"""<section class="hero hero-light hero-center">
  <div class="container hero-inner">
    <div>
      {crumb}
      {pill}
      <h1>{h1}</h1>
      <p class="hero-lead">{esc(lead)}</p>
      <div class="hero-cta">{btns}</div>
    </div>
  </div>
</section>"""


def hero_buttons(cta_p: str, cta_s: str, page) -> str:
    href_p = cta_href(cta_p, "primary", page)
    target = ' target="_blank" rel="noopener"' if href_p.startswith("http") else ""
    out = [f'<a class="btn btn-cyan btn-lg" href="{esc_a(href_p)}"{target}>{ICONS["whatsapp"] if href_p == WA else ""}{esc(cta_p)}</a>']
    if cta_s and cta_s not in ("—", "-"):
        href_s = cta_href(cta_s, "secondary", page)
        t2 = ' target="_blank" rel="noopener"' if href_s.startswith("http") else ""
        # light heroes need a dark ghost button instead of the outline-light variant
        sec_cls = "btn-ghost btn-lg" if page["Page_Type"] != "Homepage" else "btn-outline-light btn-lg"
        out.append(f'<a class="{sec_cls}" href="{esc_a(href_s)}"{t2}>{esc(cta_s)}</a>')
    return "".join(out)


def trust_strip_html() -> str:
    items = [
        ("building", "ACRA-registered company", f"Singapore entity · UEN {UEN}"),
        ("receipt", "GST-inclusive pricing", "The price you see includes 9% GST"),
        ("clock", "24/7 operations", "Open 7 days a week, island-wide"),
        ("chat", "Reply within 1 hour", "Enquiries answered fast, every day"),
    ]
    lis = "".join(
        f'<div class="trust-item"><span class="t-icon">{ICONS[i]}</span>'
        f'<div><div class="t-title">{esc(t)}</div><div class="t-sub">{esc(s)}</div></div></div>'
        for i, t, s in items
    )
    return f'<section class="trust-strip" aria-label="Why customers trust us"><div class="container"><div class="trust-grid">{lis}</div></div></section>'


def cta_band_html(page) -> str:
    cta_p, cta_s = page["Primary_CTA"], page["Secondary_CTA"]
    href_p = cta_href(cta_p, "primary", page)
    tp = ' target="_blank" rel="noopener"' if href_p.startswith("http") else ""
    btns = [f'<a class="btn btn-cyan btn-lg" href="{esc_a(href_p)}"{tp}>{ICONS["whatsapp"] if href_p == WA else ""}{esc(cta_p)}</a>']
    if cta_s and cta_s not in ("—", "-"):
        href_s = cta_href(cta_s, "secondary", page)
        ts = ' target="_blank" rel="noopener"' if href_s.startswith("http") else ""
        btns.append(f'<a class="btn btn-outline-light btn-lg" href="{esc_a(href_s)}"{ts}>{esc(cta_s)}</a>')
    return f"""<div class="cta-band-wrap"><div class="container">
  <section class="cta-band" aria-labelledby="cta-heading">
    <h2 id="cta-heading">Book with W COOL AIRCON — replies within 1 hour, 7 days a week</h2>
    <p>Tell us the symptom and your address. We confirm scope and a written, GST-inclusive price before any work starts.</p>
    <div class="hero-cta">{''.join(btns)}</div>
    <div class="cta-note">
      <span>{ICONS["check"]} No obligation quote</span>
      <span>{ICONS["check"]} Written scope before work</span>
      <span>{ICONS["check"]} All brands · All system types</span>
    </div>
  </section>
</div></div>"""


def lead_form_html(page) -> str:
    is_booking = page["Page_ID"] == "WC-INFO-03"
    event = "booking_submit" if is_booking else "quote_request"
    heading = "Request a booking" if is_booking else "Send an enquiry"
    sub = ("Four fields — that is all we need to prepare an accurate, written quote."
           if is_booking else
           "Four fields. We reply within 1 hour with next steps or a written price.")
    options = "".join(
        f'<option value="{esc_a(o)}">{esc(o)}</option>' for o in SERVICE_TYPE_OPTIONS
    )
    cards = f"""<div class="form-side">
  <div class="contact-card"><span class="c-icon">{ICONS["whatsapp"]}</span><div><h3>WhatsApp</h3><p>Fastest channel — send unit photos for pre-diagnosis.<br><a href="{WA}" target="_blank" rel="noopener">{PHONE}</a></p></div></div>
  <div class="contact-card"><span class="c-icon">{ICONS["phone"]}</span><div><h3>Call us</h3><p>Open 24 hours, 7 days a week.<br><a href="{PHONE_TEL}">{PHONE}</a></p></div></div>
  <div class="contact-card"><span class="c-icon">{ICONS["mail"]}</span><div><h3>Email</h3><p><a href="mailto:{EMAIL}">{EMAIL}</a></p></div></div>
  <div class="contact-card"><span class="c-icon">{ICONS["pin"]}</span><div><h3>Registered office</h3><p>{esc(ADDRESS)}</p></div></div>
</div>"""
    return f"""<section class="section section-alt" id="enquiry">
  <div class="container">
    <div class="split-2">
      <div>
        <span class="section-eyebrow">Get started</span>
        <h2>{esc(heading)}</h2>
        <p>{esc(sub)} Prefer chat? Use the WhatsApp button — it opens the same team.</p>
        {cards}
      </div>
      <form class="form-card" data-lead-form data-endpoint="" data-event="{event}" data-success-url="/thank-you/" novalidate aria-label="{esc(heading)} form">
        <div class="form-grid">
          <div class="form-field">
            <label for="f-name">Name <span class="req" aria-hidden="true">*</span></label>
            <input id="f-name" name="name" type="text" autocomplete="name" required placeholder="Your full name" maxlength="120">
            <span class="field-error" aria-live="polite"></span>
          </div>
          <div class="form-field">
            <label for="f-phone">Phone Number <span class="req" aria-hidden="true">*</span></label>
            <input id="f-phone" name="phone" type="tel" autocomplete="tel" required placeholder="e.g. 8123 4567" maxlength="20" inputmode="tel">
            <span class="field-error" aria-live="polite"></span>
          </div>
          <div class="form-field full">
            <label for="f-service">Service Type <span class="req" aria-hidden="true">*</span></label>
            <select id="f-service" name="service_type" required>
              <option value="">Select the service you need…</option>
              {options}
            </select>
            <span class="field-error" aria-live="polite"></span>
          </div>
          <div class="form-field full">
            <label for="f-desc">Description</label>
            <textarea id="f-desc" name="description" placeholder="Tell us the symptom, number of units, property type and preferred timing. Photos help — send them on WhatsApp." maxlength="2000"></textarea>
            <span class="field-error" aria-live="polite"></span>
          </div>
          <div class="form-notice" role="status"></div>
          <div class="form-actions">
            <button class="btn btn-primary btn-lg" type="submit">Send enquiry</button>
            <span class="form-hint">No spam. Your details are only used to answer this enquiry.</span>
          </div>
        </div>
      </form>
    </div>
  </div>
</section>"""


def areas_band_html(path: str) -> str:
    chips = "".join(nav_link(u, l, path, "chip") for l, u in AREAS_NAV)
    return (f'<section class="areas-band" aria-label="Other areas we serve">'
            f'<div class="container"><h2>Other areas we serve</h2>'
            f'<div class="chip-row">{chips}</div></div></section>')


# --------------------------------------------------------------------------
# Full page assembly
# --------------------------------------------------------------------------
PAGES: list[dict] = []
PAGE_BY_PATH: dict[str, dict] = {}


# Mandatory content compliance fixes (Master Prompt Part 3 + CSV row 6:
# "NO licences/certifications claimed — ACRA registration only").
# The CSV source file is NOT modified; fixes are applied at render time and
# reported in QA_REPORT.md.
CONTENT_FIXUPS: dict[str, list[tuple[str, str]]] = {
    "WC-SVC-11": [(
        "It requires licensed technicians (NEA refrigerant handling rules) — ours are no certifications claimed — ACRA registration only.",
        "It requires trained technicians working under NEA refrigerant handling rules — we claim no certifications or licences (ACRA registration only).",
    )],
    "WC-SVC-10": [(
        "No — R32 handling requires licensed technicians (NEA refrigerant handling rules).",
        "No — R32 handling falls under NEA refrigerant handling rules and should be left to trained technicians; we claim no certifications or licences (ACRA registration only).",
    )],
}


def load_pages():
    global PAGES, PAGE_BY_PATH, IMG_ALTS_CSV
    with open(CSV_PATH, newline="", encoding="utf-8") as f:
        rows = list(csv.reader(f))
    header = rows[8]
    PAGES = [dict(zip(header, r)) for r in rows[9:] if r and r[0].strip()]
    PAGE_BY_PATH = {p["Target_URL"]: p for p in PAGES}
    for p in PAGES:
        m = re.search(r"ALT:\s*(.+)$", p.get("Images", ""))
        if m:
            IMG_ALTS_CSV[p["Page_ID"]] = m.group(1).strip()
        for old, new in CONTENT_FIXUPS.get(p["Page_ID"], []):
            if old in p["PAGE_CONTENT_FULL"]:
                p["PAGE_CONTENT_FULL"] = p["PAGE_CONTENT_FULL"].replace(old, new)


def output_path_for(target: str) -> Path:
    if target == "/":
        return DOCS / "index.html"
    rel = target.strip("/")
    return DOCS / rel / "index.html"


def page_html(page, all_pages, depth: int | None = None, portable: bool = True) -> str:
    path = page["Target_URL"]
    if depth is None:
        depth = 0 if path == "/" else path.strip("/").count("/") + 1
    pid = page["Page_ID"]
    ptype = page["Page_Type"]
    title = page["SEO_Title"]
    desc = page["Meta_Description"]
    full = page["Full_URL"]
    proposed = page["Page_Status"] == "Proposed"
    robots = ("noindex,follow" if proposed
              else "index,follow,max-image-preview:large,max-snippet:-1")

    blocks = parse_blocks(page["PAGE_CONTENT_FULL"])
    body, faq_items, h2_count = render_blocks(blocks)

    # mid-page figure for centered-hero pages (visual rhythm, honest caption)
    img = page_image(page)
    split_types = ("Service", "Residential", "Commercial", "Brand", "Pricing")
    if img and (pid == "WC-HOME-01" or ptype in split_types):
        figure = None
    elif img:
        alt = img[1] + " (illustrative)"
        figure = picture_html(
            img[0], alt,
            caption="Illustrative image — representative of W COOL AIRCON service standards.")
    else:
        figure = None
    if figure:
        body = insert_figure(body, h2_count, figure, before_h2_index=3)

    # lead for hero
    if pid == "WC-HOME-01":
        lead = TAGLINE
    else:
        lead = desc

    schema = build_schema(page, path, faq_items, lead)

    # page-specific sections
    after = []
    if pid == "WC-HOME-01":
        after.append(trust_strip_html())
    if pid in ("WC-INFO-02", "WC-INFO-03"):
        after.append(lead_form_html(page))
    if ptype == "Location":
        after.append(areas_band_html(path))
    if ptype not in ("Utility",) and pid not in ("SUP-04", "SUP-05"):
        after.append(cta_band_html(page))

    hero = hero_html(page, path, lead)

    # special status pages
    status_cls = ""
    if pid == "SUP-04":
        hero = f"""<section class="status-hero">
  <div class="container-narrow">
    <div class="code" aria-hidden="true">404</div>
    {breadcrumb_html(path)}
    <h1>{esc(page["H1"])}</h1>
  </div>
</section>"""
    elif pid == "SUP-05":
        hero = f"""<section class="status-hero">
  <div class="container-narrow">
    <div class="thankyou-icon" aria-hidden="true">{ICONS["check"]}</div>
    {breadcrumb_html(path)}
    <h1>{esc(page["H1"])}</h1>
  </div>
</section>"""

    narrow = ptype == "Utility" or pid in ("SUP-04", "SUP-05")
    prose_cls = "prose" + ("" if not narrow else "")
    container_cls = "container-narrow" if narrow else "container"

    main = f"""<main id="main">
  {hero}
  {''.join(after[:1]) if pid == 'WC-HOME-01' else ''}
  <section class="section">
    <div class="{container_cls}">
      <article class="{prose_cls}">
        {body}
      </article>
    </div>
  </section>
  {''.join(after[1:]) if pid == 'WC-HOME-01' else ''.join(after)}
</main>"""
    # fix home ordering: trust strip after hero, then content, then cta
    if pid == "WC-HOME-01":
        main = f"""<main id="main">
  {hero}
  {trust_strip_html()}
  <section class="section">
    <div class="container">
      <article class="prose">{body}</article>
    </div>
  </section>
  {cta_band_html(page)}
</main>"""

    icon = "/assets/images/favicon.png"
    canonical = page["Full_URL"]  # CSV is the source of truth for canonical URLs
    og_image = BASE + "/assets/images/og-cover.jpg"

    head = f"""<!DOCTYPE html>
<html lang="en-SG">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{esc(title)}</title>
  <meta name="description" content="{esc_a(desc)}">
  <link rel="canonical" href="{esc_a(canonical)}">
  <meta name="robots" content="{robots}">
  <meta name="theme-color" content="#123047">
  <meta name="author" content="{esc_a(LEGAL_NAME)}">
  <meta property="og:type" content="{'website' if ptype in ('Homepage','Hub','Utility') else 'article'}">
  <meta property="og:site_name" content="W COOL AIRCON">
  <meta property="og:title" content="{esc_a(title)}">
  <meta property="og:description" content="{esc_a(desc)}">
  <meta property="og:url" content="{esc_a(canonical)}">
  <meta property="og:image" content="{esc_a(og_image)}">
  <meta property="og:locale" content="en_SG">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{esc_a(title)}">
  <meta name="twitter:description" content="{esc_a(desc)}">
  <meta name="twitter:image" content="{esc_a(og_image)}">
  <link rel="icon" type="image/png" href="{icon}">
  <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
  <link rel="preload" as="font" type="font/woff2" href="/assets/fonts/manrope-700.woff2" crossorigin>
  <link rel="preload" as="font" type="font/woff2" href="/assets/fonts/inter-400.woff2" crossorigin>
  <link rel="stylesheet" href="/assets/css/main.css">
  {f'<script type="application/ld+json">{schema}</script>' if schema else ''}
  <script defer src="/assets/js/main.js"></script>
</head>
<body data-page-id="{esc_a(pid)}">
  <a class="skip-link" href="#main">Skip to content</a>
  {header_html(path)}
  {main}
  {footer_html(path)}
</body>
</html>
"""
    _ = status_cls
    return portable_urls(head, depth) if portable else head


# --------------------------------------------------------------------------
# Sitemap / robots / manifest / WP export
# --------------------------------------------------------------------------
def write_sitemap():
    urls = []
    for p in PAGES:
        t = p["Target_URL"]
        if t in ("/404/", "/thank-you/"):
            continue
        urls.append(f"  <url><loc>{BASE}{t}</loc><lastmod>{TODAY}</lastmod></url>")
    xml = ('<?xml version="1.0" encoding="UTF-8"?>\n'
           '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n'
           + "\n".join(urls) + "\n</urlset>\n")
    (DOCS / "sitemap.xml").write_text(xml, encoding="utf-8")


def write_robots():
    (DOCS / "robots.txt").write_text(
        "User-agent: *\nAllow: /\n\n"
        f"Sitemap: {BASE}/sitemap.xml\n", encoding="utf-8")


def write_manifest():
    data = [
        {
            "id": p["Page_ID"], "name": p["Page_Name"], "type": p["Page_Type"],
            "url": p["Target_URL"], "status": p["Page_Status"],
            "priority": p["Publish_Priority"], "phase": p["Phase"],
            "h1": p["H1"], "seo_title": p["SEO_Title"],
            "primary_keyword": p["Primary_Keyword"],
        }
        for p in PAGES
    ]
    (ROOT / "build" / "site-manifest.json").write_text(
        json.dumps(data, indent=2, ensure_ascii=False), encoding="utf-8")


WP_TEMPLATE_BY_TYPE = {
    "Homepage": "front-page",
    "Service": "template-service",
    "Residential": "template-residential",
    "Commercial": "template-commercial",
    "Brand": "template-brand",
    "Pricing": "template-pricing",
    "Location": "template-location",
    "Utility": "template-utility",
}


def wp_template_for(page) -> str:
    pid, ptype = page["Page_ID"], page["Page_Type"]
    special = {
        "WC-INFO-01": "template-about",
        "WC-INFO-02": "template-contact",
        "WC-INFO-03": "template-booking",
        "WC-SVC-00": "template-services-hub",
        "WC-BLOG-00": "template-blog-hub",
        "SUP-05": "template-thankyou",
        "SUP-04": "404",
        "WC-INFO-04": "template-trust",
        "WC-INFO-05": "template-trust",
        "WC-INFO-06": "template-promotion",
    }
    if pid in special:
        return special[pid]
    if ptype in ("Hub",):
        return "template-services-hub" if pid == "WC-SVC-00" else "template-blog-hub"
    if ptype in ("Company", "Conversion", "Trust"):
        return "page"
    return WP_TEMPLATE_BY_TYPE.get(ptype, "page")


def export_wp_data():
    out = []
    for p in PAGES:
        path = p["Target_URL"]
        blocks = parse_blocks(p["PAGE_CONTENT_FULL"])
        body, faq_items, h2_count = render_blocks(blocks)
        img = page_image(p)
        split_types = ("Service", "Residential", "Commercial", "Brand", "Pricing")
        if img and p["Page_Type"] not in split_types and p["Page_ID"] != "WC-HOME-01":
            figure = picture_html(img[0], img[1] + " (illustrative)",
                                  caption="Illustrative image — representative of W COOL AIRCON service standards.")
            body = insert_figure(body, h2_count, figure, before_h2_index=3)
        slug = path.strip("/") or "home"
        tpl = wp_template_for(p)
        # All pages import as "publish" so navigation/CTAs never 404.
        # "Proposed" pages are flagged (needs_approval) and imported noindex
        # via Rank Math robots meta until the client approves them — see
        # inc/setup.php and README (Pending client confirmations).
        out.append({
            "id": p["Page_ID"],
            "slug": slug,
            "url": path,
            "title": p["H1"],
            "template": tpl,
            "create_page": tpl != "404",
            "status": "publish",
            "page_status": p["Page_Status"],
            "needs_approval": p["Page_Status"] == "Proposed",
            "priority": p["Publish_Priority"],
            "lead": TAGLINE if p["Page_ID"] == "WC-HOME-01" else p["Meta_Description"],
            "eyebrow": EYEBROW_BY_TYPE.get(p["Page_Type"], ""),
            "hero_image": img[0] if img and p["Page_ID"] != "WC-HOME-01" else (
                "hero-technician.jpg" if p["Page_ID"] == "WC-HOME-01" else ""),
            "hero_image_alt": (img[1] if img else ""),
            "cta_primary": {"label": p["Primary_CTA"], "href": cta_href(p["Primary_CTA"], "primary", p)},
            "cta_secondary": ({"label": p["Secondary_CTA"], "href": cta_href(p["Secondary_CTA"], "secondary", p)}
                              if p["Secondary_CTA"] not in ("—", "-", "") else None),
            "seo": {"title": p["SEO_Title"], "description": p["Meta_Description"],
                    "focus_keyword": p["Primary_Keyword"]},
            "faq_count": len(faq_items),
            "content": body,
        })
    WP_DATA.parent.mkdir(parents=True, exist_ok=True)
    WP_DATA.write_text(json.dumps(out, ensure_ascii=False, indent=1), encoding="utf-8")


# --------------------------------------------------------------------------
# Main
# --------------------------------------------------------------------------
def main():
    load_pages()
    assert len(PAGES) == 56, f"expected 56 pages, got {len(PAGES)}"

    DOCS.mkdir(exist_ok=True)
    (DOCS / ".nojekyll").write_text("", encoding="utf-8")

    written = []
    for p in PAGES:
        html_doc = page_html(p, PAGES)
        out = output_path_for(p["Target_URL"])
        out.parent.mkdir(parents=True, exist_ok=True)
        out.write_text(html_doc, encoding="utf-8")
        written.append(str(out.relative_to(DOCS)))
        if p["Target_URL"] == "/404/":
            # GitHub Pages serves the ROOT 404.html for unknown URLs at ANY
            # depth — keep it fully root-absolute (production custom domain)
            # while /404/index.html uses portable relative URLs like every page.
            root_404 = page_html(p, PAGES, portable=False)
            (DOCS / "404.html").write_text(root_404, encoding="utf-8")
            written.append("404.html")

    write_sitemap()
    write_robots()
    write_manifest()
    export_wp_data()

    print(f"Generated {len(written)} HTML files → docs/")
    print("sitemap.xml, robots.txt, .nojekyll written")
    print(f"WordPress export → {WP_DATA.relative_to(ROOT)}")


if __name__ == "__main__":
    main()
