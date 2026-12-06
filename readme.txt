=== Juslintek SEO Toolkit ===
Contributors: juslintek
Tags: seo, meta tags, sitemap, schema, open graph
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

SEO toolkit with per-post meta tags, Open Graph, Twitter Cards, JSON-LD structured data, breadcrumbs, and an XML sitemap.

== Description ==

Juslintek SEO Toolkit provides core search optimization features for WordPress sites without unnecessary bloat.

**Features:**

* Per-post and per-page SEO title, meta description, canonical URL, robots (`noindex`/`nofollow`), and social image overrides (registered for the block editor REST API)
* Global defaults under Settings -> Juslintek SEO Toolkit for title separators, front-page metadata, Organization/Person details, and social profiles
* Open Graph and Twitter Card tags in `<head>`, with WordPress `wp_robots` integration and duplicate `rel_canonical` removal
* JSON-LD `@graph` output (`Organization`/`Person`, `WebSite` with `SearchAction`, `Article`/`WebPage`, `BreadcrumbList`, and `FAQPage` extracted from `<details><summary>` blocks)
* `[juslintek_breadcrumbs]` shortcode for accessible breadcrumb trails
* Bounded XML sitemap served at `/sitemap.xml` with `noindex` exclusion
* WP-CLI commands (`wp juslintek-seo audit` and `wp juslintek-seo sitemap`)
* Developer filters: `juslintek_seo_settings`, `juslintek_seo_robots`, `juslintek_seo_schema_graph`, and `juslintek_seo_search_url_template`

== Installation ==

1. Upload the `juslintek-seo-toolkit` folder to `/wp-content/plugins/`, or upload the plugin ZIP through **Plugins -> Add New**.
2. Activate **Juslintek SEO Toolkit** from the **Plugins** screen in WordPress.
3. Configure site-wide defaults under **Settings -> Juslintek SEO Toolkit** and per-post metadata in the **SEO** meta box.

== Frequently Asked Questions ==

= Does this plugin make external HTTP requests? =

No. Juslintek SEO Toolkit does not phone home, load external scripts, or send telemetry. The optional WP-CLI `wp juslintek-seo audit` command fetches only the URL you explicitly pass on the command line.

= How do I display breadcrumbs? =

Place the `[juslintek_breadcrumbs]` shortcode in a post, page, or block template. You can customize the separator with `[juslintek_breadcrumbs separator=">"]`.

= How do I exclude a page or post from the XML sitemap? =

Enable the `noindex` checkbox in the **SEO** meta box when editing that post or page.

= Where do I get support? =

Open an issue on the plugin's GitHub repository: https://github.com/juslintek/juslintek-seo-toolkit.

== Changelog ==

= 1.0.0 =
* Initial public release.

== Upgrade Notice ==

= 1.0.0 =
Initial public release.
