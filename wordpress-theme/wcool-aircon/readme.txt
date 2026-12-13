=== W COOL Aircon ===
Contributors: wcoolaircon
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Custom hand-coded theme for W COOL AIRCON ENGINEERING PTE. LTD. (UEN 202655024M).

== Description ==

Pixel-faithful WordPress version of the W COOL AIRCON static website.

* Fully custom-coded — no Elementor, no page builders, no mandatory blocks
* Native WordPress pages + native menu (Primary Navigation)
* Rank Math Pro compatible: the theme outputs NO SEO metadata of its own
* Strict 4-field enquiry form (name, phone, service type, description) with a
  nonce-protected REST endpoint — submissions stored under "Enquiries" and
  emailed to the site admin
* Design system shared byte-for-byte with the static site (assets/css/main.css)

== Installation ==

1. Upload the theme folder (or the wcool-aircon-theme.zip via Appearance → Themes → Add New → Upload).
2. Activate the theme.
3. Go to Appearance → W COOL Setup and click "Run setup" (or run `wp wcool-setup`).
   The script is idempotent: it imports all pages, assigns templates, configures
   Reading (static front page + /blog/ posts page) and builds the Primary menu.
4. Install Rank Math Pro and map per-page SEO fields (see README.md).
5. Import the 22 blog articles from the separate workbook.

== Changelog ==

= 1.0.0 =
* Initial release: full page template set, setup importer, REST enquiry forms.
