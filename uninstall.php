<?php
/**
 * Uninstall Juslintek SEO Toolkit.
 *
 * Removes all plugin options and post meta.
 */

defined( 'ABSPATH' ) || exit;
defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('juslintek_seo_settings');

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
