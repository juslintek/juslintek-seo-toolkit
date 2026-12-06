<?php
/**
 * Uninstall Juslintek SEO Toolkit.
 *
 * Removes all plugin options and post meta (including legacy pre-rename keys).
 */

defined( 'ABSPATH' ) || exit;
defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('juslintek_seo_settings');
delete_option('gratis_seo_settings');

$juslintek_seo_meta_keys = [
    '_juslintek_seo_title',
    '_juslintek_seo_desc',
    '_juslintek_seo_canonical',
    '_juslintek_seo_noindex',
    '_juslintek_seo_nofollow',
    '_juslintek_seo_og_image',
];

foreach ($juslintek_seo_meta_keys as $juslintek_seo_meta_key) {
    delete_post_meta_by_key($juslintek_seo_meta_key);
}

global $wpdb;
if (isset($wpdb) && is_object($wpdb) && !empty($wpdb->postmeta) && method_exists($wpdb, 'delete')) {
    $juslintek_seo_legacy_meta_keys = [
        '_gratis_seo_title',
        '_gratis_seo_desc',
        '_gratis_seo_canonical',
        '_gratis_seo_noindex',
        '_gratis_seo_nofollow',
        '_gratis_seo_og_image',
    ];

    foreach ($juslintek_seo_legacy_meta_keys as $juslintek_seo_legacy_key) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of legacy post meta keys across SQLite and MariaDB., WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        $wpdb->delete($wpdb->postmeta, ['meta_key' => $juslintek_seo_legacy_key], ['%s']);
    }
}
