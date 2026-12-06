<?php declare(strict_types=1);

namespace Juslintek\SEOToolkit;

defined('ABSPATH') || exit;

/**
 * Lightweight XML sitemap served at /sitemap.xml. Lists the homepage, published
 * pages, posts and public custom post types. Gated by the enable_sitemap
 * setting.
 */
final class Sitemap {

    public static function register(): void {
        add_filter('pre_handle_404', [__CLASS__, 'bypass_core_redirect'], 1);
        add_action('template_redirect', [__CLASS__, 'serve'], 1);
    }

    /**
     * Prevent WordPress 6.4-6.6 core WP_Sitemaps::redirect_sitemapxml() from
     * hijacking /sitemap.xml on pre_handle_404 before template_redirect fires.
     */
    public static function bypass_core_redirect(mixed $bypass): mixed {
        if ($bypass || !Settings::get_bool('enable_sitemap', true)) {
            return $bypass;
        }
        return self::is_sitemap_request() ? true : $bypass;
    }

    private static function is_sitemap_request(): bool {
        $request = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']))
            : '';
        $path   = (string) wp_parse_url($request, PHP_URL_PATH);
        $target = (string) wp_parse_url(home_url('/sitemap.xml'), PHP_URL_PATH);
        return '' !== $target && $target === $path;
    }

    /**
     * Fetch bounded published post IDs for the sitemap without hydrating full objects.
     *
     * @return list<int>
     */
    public static function query_ids(string $post_type, int $limit): array {
        // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts -- bounded sitemap cap.
        $items = get_posts([
            'post_type'              => $post_type,
            'post_status'            => 'publish',
            'numberposts'            => $limit,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ]);

        if (!is_array($items)) {
            return [];
        }

        $ids = [];
        foreach ($items as $item) {
            $id = $item instanceof \WP_Post ? $item->ID : (is_numeric($item) ? (int) $item : 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * Build the full XML sitemap document.
     */
    public static function build_xml(): string {
        $out  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        // Homepage.
        $out .= self::url(home_url('/'), gmdate('c'), 'daily', '1.0');

        // Pages, posts, and public custom post types (all bounded to avoid OOM).
        $out .= self::append_urls('page', 1000, 'weekly', '0.8', (int) get_option('page_on_front'));
        $out .= self::append_urls('post', 1000, 'monthly', '0.6');

        $cpts = get_post_types(['public' => true, '_builtin' => false]);
        if (is_array($cpts)) {
            foreach ($cpts as $cpt) {
                $out .= self::append_urls((string) $cpt, 500, 'monthly', '0.5');
            }
        }

        $out .= '</urlset>';
        return $out;
    }

    public static function serve(): void {
        if (!Settings::get_bool('enable_sitemap', true)) {
            return;
        }

        if (!self::is_sitemap_request()) {
            return;
        }

        status_header(200);
        header('Content-Type: application/xml; charset=UTF-8');
        header('X-Robots-Tag: noindex, follow');

        // Whole document is built from esc_url() locs and literal markup.
        echo self::build_xml(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    private static function append_urls(string $post_type, int $limit, string $freq, string $priority, int $exclude_id = 0): string {
        $out = '';
        foreach (self::query_ids($post_type, $limit) as $post_id) {
            if (($exclude_id > 0 && $exclude_id === $post_id) || get_post_meta($post_id, MetaBox::KEY_NOINDEX, true)) {
                continue;
            }
            $out .= self::url((string) get_permalink($post_id), (string) get_the_modified_date('c', $post_id), $freq, $priority);
        }
        return $out;
    }

    private static function url(string $loc, string $lastmod, string $freq, string $priority): string {
        return '<url><loc>' . esc_url($loc) . '</loc><lastmod>' . esc_html($lastmod)
            . '</lastmod><changefreq>' . esc_html($freq) . '</changefreq><priority>'
            . esc_html($priority) . '</priority></url>' . "\n";
    }
}
