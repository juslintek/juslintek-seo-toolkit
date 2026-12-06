<?php
/**
 * Plugin Name: Juslintek SEO Toolkit
 * Plugin URI: https://github.com/juslintek/juslintek-seo-toolkit
 * Description: SEO toolkit with meta tags, Open Graph, Twitter Cards, JSON-LD structured data, breadcrumbs, and an XML sitemap.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author: Linas Jusys
 * Author URI: https://github.com/juslintek
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: juslintek-seo-toolkit
 */

defined('ABSPATH') || exit;

define('JUSLINTEK_SEO_VERSION', '1.0.0');
define('JUSLINTEK_SEO_FILE', __FILE__);
define('JUSLINTEK_SEO_DIR', plugin_dir_path(__FILE__));
define('JUSLINTEK_SEO_URL', plugin_dir_url(__FILE__));

require_once __DIR__ . '/autoload.php';

// Front-end <head> output.
add_action('wp_head', [\Juslintek\SEOToolkit\MetaTags::class, 'output'], 1);
add_action('wp_head', [\Juslintek\SEOToolkit\Schema::class, 'output'], 2);

// Juslintek SEO Toolkit is the single source of truth for the canonical URL, so
// drop WordPress core's rel_canonical (otherwise singular/front pages emit two
// <link rel="canonical">). Core registers it in default-filters.php at load,
// before plugins, so this removal takes effect.
remove_action('wp_head', 'rel_canonical');

// Document title rewriting & robots integration.
add_filter('document_title_separator', [\Juslintek\SEOToolkit\MetaTags::class, 'title_separator']);
add_filter('document_title_parts', [\Juslintek\SEOToolkit\MetaTags::class, 'title_parts']);
add_filter('wp_robots', [\Juslintek\SEOToolkit\MetaTags::class, 'filter_robots'], 20);

// Sitemap + breadcrumbs.
add_action('init', [\Juslintek\SEOToolkit\Sitemap::class, 'register']);
add_action('init', [\Juslintek\SEOToolkit\Breadcrumbs::class, 'register']);

// Post meta + meta box.
add_action('init', [\Juslintek\SEOToolkit\MetaBox::class, 'register_meta']);
add_action('add_meta_boxes', [\Juslintek\SEOToolkit\MetaBox::class, 'register']);
add_action('admin_enqueue_scripts', [\Juslintek\SEOToolkit\MetaBox::class, 'enqueue_styles']);
add_action('save_post', [\Juslintek\SEOToolkit\MetaBox::class, 'save']);

// Settings page.
add_action('admin_menu', [\Juslintek\SEOToolkit\Settings::class, 'register_menu']);
add_action('admin_init', [\Juslintek\SEOToolkit\Settings::class, 'register_settings']);

// WP-CLI.
add_action('plugins_loaded', function () {
    if (defined('WP_CLI') && WP_CLI) {
        \WP_CLI::add_command('juslintek-seo', \Juslintek\SEOToolkit\CLI\SEOCommand::class);
    }
});
