<?php
/**
 * Standalone self-check for Juslintek SEO Toolkit.
 *
 * Verifies:
 *  - Plugin bootstrap, constants, autoloader, and WP-CLI registration.
 *  - Sitemap::bypass_core_redirect(), bounded queries (numberposts=1000, fields=ids),
 *    and _juslintek_seo_noindex exclusion.
 *  - Settings sanitization (sanitize_textarea_field for home_description) and UI copy.
 *  - MetaBox strict_types=1 resilience (auth_callback, enqueue_styles, save with string/null IDs).
 *  - MetaTags strict_types=1 hook resilience (title_separator, title_parts, filter_robots).
 *  - Schema::output() is_admin() guard and juslintek_seo_* filter hooks.
 *  - Breadcrumbs primary shortcode + deprecated gratis_breadcrumbs compat alias.
 *  - CLI SEOCommand wp_safe_remote_get, esc_url_raw, mb_strlen, and wp_count_posts ?? 0 guard.
 *  - uninstall.php cleanup of juslintek_seo_* and legacy gratis_seo_* options/postmeta.
 *  - Zero gseo/gratis leaks outside intentional backward-compat aliases & uninstall cleanup.
 *
 * Run: php tests/seo-selfcheck.php
 */

declare(strict_types=1);

if (!defined('ABSPATH') && PHP_SAPI !== 'cli') {
    exit;
}

// phpcs:disable WordPress.Security.EscapeOutput
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
// phpcs:disable WordPress.WP.AlternativeFunctions
// phpcs:disable WordPress.Classes.ClassDeclaration
// phpcs:disable Generic.Files.OneObjectStructurePerFile
// phpcs:disable Universal.Files.SeparateFunctionsFromOO.Mixed

defined('ABSPATH') || define('ABSPATH', __DIR__ . '/');
defined('WP_UNINSTALL_PLUGIN') || define('WP_UNINSTALL_PLUGIN', true);
defined('WP_CLI') || define('WP_CLI', true);

$GLOBALS['_jseo_test'] = [
    'home_base'       => 'https://example.com',
    'options'         => ['juslintek_seo_settings' => ['enable_sitemap' => 1]],
    'registered'      => [],
    'inline_styles'   => [],
    'caps'            => [],
    'revisions'       => [99 => true],
    'meta_writes'     => [],
    'post_meta'       => [],
    'posts_by_type'   => [],
    'post_objects'    => [],
    'get_posts_calls' => [],
    'filters'         => [],
    'actions'         => [],
    'shortcodes'      => [],
    'cli_commands'    => [],
    'cli_logs'        => [],
    'cli_errors'      => [],
    'safe_gets'       => [],
    'http_body'       => '',
    'count_posts'     => [],
    'deleted_options' => [],
    'deleted_meta'    => [],
    'wpdb_deletes'    => [],
    'is_admin'        => false,
    'is_front_page'   => false,
    'is_singular'     => false,
    'queried_id'      => 0,
];

class WP_Post {
    public int $ID = 0;
    public string $post_type = 'post';
    public string $post_excerpt = '';
    public string $post_content = '';
    public string $post_title = '';
}

class WP_Term {
    public string $name = '';
}

class WP_Post_Type {
    public array|bool $rewrite = [];
}

class WP_CLI {
    public static function add_command(string $name, string $class_name): void {
        $GLOBALS['_jseo_test']['cli_commands'][$name] = $class_name;
    }
    public static function log(string $msg): void {
        $GLOBALS['_jseo_test']['cli_logs'][] = $msg;
    }
    public static function success(string $msg): void {
        $GLOBALS['_jseo_test']['cli_logs'][] = 'SUCCESS:' . $msg;
    }
    public static function error(string $msg): void {
        $GLOBALS['_jseo_test']['cli_errors'][] = $msg;
        throw new \RuntimeException($msg);
    }
}

class JSEO_Mock_Wpdb {
    public string $postmeta = 'wp_postmeta';
    public function delete(string $table, array $where, array $format = []): int {
        $GLOBALS['_jseo_test']['wpdb_deletes'][] = [$table, $where, $format];
        return 1;
    }
}

function plugin_dir_path(string $file): string {
    return rtrim(dirname($file), '/\\') . '/';
}
function plugin_dir_url(string $file): string {
    unset($file);
    return 'https://example.com/wp-content/plugins/juslintek-seo-toolkit/';
}
function add_action(string $tag, $callback, int $priority = 10): bool {
    $GLOBALS['_jseo_test']['actions'][$tag][] = [$priority, $callback];
    return true;
}
function remove_action(string $tag, $callback, int $priority = 10): bool {
    unset($tag, $callback, $priority);
    return true;
}
function add_filter(string $tag, $callback, int $priority = 10): bool {
    $GLOBALS['_jseo_test']['filters'][$tag][] = [$priority, $callback];
    return true;
}
function has_filter(string $tag, $callback = false): bool {
    unset($tag, $callback);
    return true;
}
function apply_filters(string $tag, $value) {
    if (isset($GLOBALS['_jseo_test']['filter_overrides'][$tag])) {
        return ($GLOBALS['_jseo_test']['filter_overrides'][$tag])($value);
    }
    return $value;
}
function add_shortcode(string $tag, $callback): void {
    $GLOBALS['_jseo_test']['shortcodes'][$tag] = $callback;
}
function shortcode_atts(array $pairs, array $atts, string $shortcode = ''): array {
    unset($shortcode);
    $out = [];
    foreach ($pairs as $name => $default) {
        $out[$name] = array_key_exists($name, $atts) ? $atts[$name] : $default;
    }
    return $out;
}
function __(string $text, string $domain = 'default'): string {
    unset($domain);
    return $text;
}
function esc_html__(string $text, string $domain = 'default'): string {
    unset($domain);
    return $text;
}
function esc_attr__(string $text, string $domain = 'default'): string {
    unset($domain);
    return $text;
}
function esc_html(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
function esc_attr(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
function esc_textarea(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
function esc_url(string $url): string {
    return filter_var($url, FILTER_SANITIZE_URL) ?: '';
}
function esc_url_raw(string $url): string {
    $url = trim($url);
    if ('' === $url || !preg_match('/^https?:\/\//i', $url)) {
        return '';
    }
    return $url;
}
function get_option(string $name, $fallback = false) {
    return $GLOBALS['_jseo_test']['options'][$name] ?? $fallback;
}
function delete_option(string $name): bool {
    $GLOBALS['_jseo_test']['deleted_options'][] = $name;
    return true;
}
function home_url(string $path = ''): string {
    $base = rtrim($GLOBALS['_jseo_test']['home_base'], '/');
    return '' === $path || '/' === $path ? $base . '/' : $base . '/' . ltrim($path, '/');
}
function wp_parse_url(string $url, int $component = -1) {
    return parse_url($url, $component);
}
function wp_unslash($value) {
    return $value;
}
function sanitize_key(string $key): string {
    return preg_replace('/[^a-z0-9_\-]/', '', strtolower($key)) ?? '';
}
function sanitize_text_field($str): string {
    $text = is_scalar($str) ? (string) $str : '';
    $text = strip_tags($text);
    $text = preg_replace('/[\r\n\t ]+/', ' ', $text) ?? '';
    return trim($text);
}
function sanitize_textarea_field($str): string {
    $text = is_scalar($str) ? (string) $str : '';
    $text = strip_tags($text);
    $lines = explode("\n", str_replace("\r\n", "\n", $text));
    return trim(implode("\n", array_map(static fn(string $l): string => trim(preg_replace('/[ \t]+/', ' ', $l) ?? ''), $lines)));
}
function wp_strip_all_tags(string $text): string {
    return strip_tags($text);
}
function wp_trim_words(string $text, int $num_words = 55): string {
    $words = preg_split('/\s+/', trim($text)) ?: [];
    return implode(' ', array_slice($words, 0, $num_words));
}
function register_post_meta(string $post_type, string $meta_key, array $args): bool {
    unset($post_type);
    $GLOBALS['_jseo_test']['registered'][$meta_key] = $args;
    return true;
}
function current_user_can(string $cap, ...$args): bool {
    $key = $cap . (isset($args[0]) ? ':' . $args[0] : '');
    return !empty($GLOBALS['_jseo_test']['caps'][$key]);
}
function wp_add_inline_style(string $handle, string $css): bool {
    $GLOBALS['_jseo_test']['inline_styles'][] = [$handle, $css];
    return true;
}
function wp_is_post_revision(int $post_id): bool {
    return !empty($GLOBALS['_jseo_test']['revisions'][$post_id]);
}
function wp_verify_nonce(string $nonce, string $action): bool {
    return 'valid' === $nonce && 'juslintek_seo_save_meta' === $action;
}
function get_post_meta(int $post_id, string $key = '', bool $single = false) {
    $val = $GLOBALS['_jseo_test']['post_meta'][$post_id][$key] ?? null;
    return $single ? ($val ?? '') : ($val !== null ? [$val] : []);
}
function update_post_meta(int $post_id, string $key, $value): bool {
    $GLOBALS['_jseo_test']['meta_writes'][] = [$post_id, $key, $value];
    $GLOBALS['_jseo_test']['post_meta'][$post_id][$key] = $value;
    return true;
}
function delete_post_meta(int $post_id, string $key): bool {
    $GLOBALS['_jseo_test']['meta_writes'][] = [$post_id, $key, null];
    unset($GLOBALS['_jseo_test']['post_meta'][$post_id][$key]);
    return true;
}
function delete_post_meta_by_key(string $key): bool {
    $GLOBALS['_jseo_test']['deleted_meta'][] = $key;
    return true;
}
function is_admin(): bool {
    return !empty($GLOBALS['_jseo_test']['is_admin']);
}
function is_front_page(): bool {
    return !empty($GLOBALS['_jseo_test']['is_front_page']);
}
function is_home(): bool {
    return false;
}
function is_singular($post_types = ''): bool {
    unset($post_types);
    return !empty($GLOBALS['_jseo_test']['is_singular']);
}
function is_category(): bool {
    return false;
}
function is_tag(): bool {
    return false;
}
function is_tax(): bool {
    return false;
}
function is_author(): bool {
    return false;
}
function is_search(): bool {
    return false;
}
function is_404(): bool {
    return false;
}
function is_post_type_archive(): bool {
    return false;
}
function is_year(): bool {
    return false;
}
function is_month(): bool {
    return false;
}
function is_day(): bool {
    return false;
}
function get_queried_object_id(): int {
    return (int) $GLOBALS['_jseo_test']['queried_id'];
}
function get_queried_object() {
    return null;
}
function get_post($post = null) {
    $id = $post instanceof WP_Post ? $post->ID : (int) ($post ?? $GLOBALS['_jseo_test']['queried_id']);
    return $GLOBALS['_jseo_test']['post_objects'][$id] ?? null;
}
function get_posts(array $args): array {
    $GLOBALS['_jseo_test']['get_posts_calls'][] = $args;
    $type = (string) ($args['post_type'] ?? 'post');
    return $GLOBALS['_jseo_test']['posts_by_type'][$type] ?? [];
}
function get_post_types(array $args = [], string $output = 'names'): array {
    unset($args, $output);
    return [];
}
function get_permalink($post = 0): string {
    $id = $post instanceof WP_Post ? $post->ID : (int) $post;
    return home_url('/item-' . $id . '/');
}
function get_the_modified_date(string $format = '', $post = null): string {
    unset($format, $post);
    return '2026-01-01T00:00:00+00:00';
}
function get_the_date(string $format = '', $post = null): string {
    unset($format, $post);
    return '2026-01-01T00:00:00+00:00';
}
function get_the_title($post = 0): string {
    $id = $post instanceof WP_Post ? $post->ID : (int) $post;
    return 'Item ' . $id;
}
function get_the_category(int $post_id = 0): array {
    unset($post_id);
    return [];
}
function get_post_ancestors($post): array {
    unset($post);
    return [];
}
function get_bloginfo(string $show = ''): string {
    return 'description' === $show ? 'Site description' : 'Test Site';
}
function get_locale(): string {
    return 'en_US';
}
function wp_json_encode($data, int $flags = 0): string {
    return (string) json_encode($data, $flags);
}
function wp_get_document_title(): string {
    return 'Test Title';
}
function settings_fields(string $group): void {
    echo '<!-- fields:' . $group . ' -->';
}
function submit_button(): void {
    echo '<button type="submit">Save</button>';
}
function selected($selected, $current = true, bool $display = true): string {
    $res = ((string) $selected === (string) $current) ? ' selected="selected"' : '';
    if ($display) {
        echo $res;
    }
    return $res;
}
function checked($checked, $current = true, bool $display = true): string {
    $res = ((string) $checked === (string) $current) ? ' checked="checked"' : '';
    if ($display) {
        echo $res;
    }
    return $res;
}
function add_options_page(string $page_title, string $menu_title, string $capability, string $menu_slug, $callback): void {
    unset($page_title, $menu_title, $capability, $menu_slug, $callback);
}
function register_setting(string $option_group, string $option_name, array $args = []): void {
    unset($option_group, $option_name, $args);
}
function wp_safe_remote_get(string $url, array $args = []): array {
    $GLOBALS['_jseo_test']['safe_gets'][] = [$url, $args];
    return ['body' => $GLOBALS['_jseo_test']['http_body']];
}
function wp_remote_get(string $url, array $args = []): array {
    unset($url, $args);
    throw new \RuntimeException('wp_remote_get must not be called; expected wp_safe_remote_get');
}
function is_wp_error($thing): bool {
    unset($thing);
    return false;
}
function wp_remote_retrieve_body($response): string {
    return is_array($response) ? (string) ($response['body'] ?? '') : '';
}
function wp_count_posts(string $type = 'post') {
    return $GLOBALS['_jseo_test']['count_posts'][$type] ?? new \stdClass();
}

require __DIR__ . '/../juslintek-seo-toolkit.php';

use Juslintek\SEOToolkit\Breadcrumbs;
use Juslintek\SEOToolkit\CLI\SEOCommand;
use Juslintek\SEOToolkit\MetaBox;
use Juslintek\SEOToolkit\MetaTags;
use Juslintek\SEOToolkit\Schema;
use Juslintek\SEOToolkit\Settings;
use Juslintek\SEOToolkit\Sitemap;

$failures = 0;
$check = static function (string $name, bool $cond) use (&$failures): void {
    echo ($cond ? '  PASS  ' : '  FAIL  ') . $name . "\n";
    if (!$cond) {
        ++$failures;
    }
};

// --- 1. Bootstrap, constants, autoloader, WP-CLI --------------------------
$check('JUSLINTEK_SEO_VERSION constant defined', defined('JUSLINTEK_SEO_VERSION') && JUSLINTEK_SEO_VERSION === '1.0.0');
$check('main file renamed and legacy gratis-seo.php removed', is_file(__DIR__ . '/../juslintek-seo-toolkit.php') && !file_exists(__DIR__ . '/../gratis-seo.php'));
foreach ($GLOBALS['_jseo_test']['actions']['plugins_loaded'] ?? [] as $entry) {
    ($entry[1])();
}
$check('WP-CLI command registered as juslintek-seo', ($GLOBALS['_jseo_test']['cli_commands']['juslintek-seo'] ?? '') === SEOCommand::class);

// --- 2. Sitemap::bypass_core_redirect & bounded build_xml ------------------
$GLOBALS['_jseo_test']['home_base'] = 'https://example.com';
$_SERVER['REQUEST_URI'] = '/sitemap.xml';
$check('root /sitemap.xml bypasses core 404 redirect', true === Sitemap::bypass_core_redirect(false));

$_SERVER['REQUEST_URI'] = '/sitemap.xml?cache=1';
$check('root /sitemap.xml with query string bypasses', true === Sitemap::bypass_core_redirect(false));

$_SERVER['REQUEST_URI'] = '/not-sitemap.xml';
$check('unrelated path does not bypass', false === Sitemap::bypass_core_redirect(false));

$GLOBALS['_jseo_test']['home_base'] = 'https://example.com/blog';
$_SERVER['REQUEST_URI'] = '/blog/sitemap.xml';
$check('subdirectory /blog/sitemap.xml bypasses', true === Sitemap::bypass_core_redirect(false));

$_SERVER['REQUEST_URI'] = '/sitemap.xml';
$check('subdirectory install does not hijack root /sitemap.xml', false === Sitemap::bypass_core_redirect(false));

$GLOBALS['_jseo_test']['options']['juslintek_seo_settings'] = ['enable_sitemap' => 0];
$_SERVER['REQUEST_URI'] = '/blog/sitemap.xml';
$check('enable_sitemap=false falls back to core WP sitemaps', false === Sitemap::bypass_core_redirect(false));

$GLOBALS['_jseo_test']['home_base'] = 'https://example.com';
$GLOBALS['_jseo_test']['options']['juslintek_seo_settings'] = ['enable_sitemap' => 1];
$GLOBALS['_jseo_test']['options']['page_on_front'] = 10;
$GLOBALS['_jseo_test']['posts_by_type'] = [
    'page' => [10, 11, 12],
    'post' => [21, 22],
];
$GLOBALS['_jseo_test']['post_meta'] = [
    12 => [MetaBox::KEY_NOINDEX => 1],
    22 => [MetaBox::KEY_NOINDEX => 1],
];
$GLOBALS['_jseo_test']['get_posts_calls'] = [];
$xml = Sitemap::build_xml();
$page_query = $GLOBALS['_jseo_test']['get_posts_calls'][0] ?? [];
$post_query = $GLOBALS['_jseo_test']['get_posts_calls'][1] ?? [];
$check('Sitemap page query uses bounded numberposts=1000 and fields=ids', ($page_query['numberposts'] ?? null) === 1000 && ($page_query['fields'] ?? null) === 'ids');
$check('Sitemap post query uses bounded numberposts=1000 and fields=ids', ($post_query['numberposts'] ?? null) === 1000 && ($post_query['fields'] ?? null) === 'ids');
$check('Sitemap excludes page_on_front and _juslintek_seo_noindex items', str_contains($xml, '/item-11/') && str_contains($xml, '/item-21/') && !str_contains($xml, '/item-10/') && !str_contains($xml, '/item-12/') && !str_contains($xml, '/item-22/'));

// --- 3. Settings sanitization & UI rendering -------------------------------
$check('Settings::OPTION is juslintek_seo_settings', Settings::OPTION === 'juslintek_seo_settings');
$sanitized = Settings::sanitize([
    'home_description' => "First line\nSecond line\n<script>alert(1)</script>",
    'twitter_site'     => '@juslintek',
]);
$check('Settings::sanitize preserves newlines in home_description via sanitize_textarea_field', $sanitized['home_description'] === "First line\nSecond line\nalert(1)");
$GLOBALS['_jseo_test']['caps']['manage_options'] = true;
ob_start();
Settings::render_page();
$settings_html = (string) ob_get_clean();
$check('Settings::render_page uses @juslintek, [juslintek_breadcrumbs], juslintek_seo_org_type', str_contains($settings_html, '@juslintek') && str_contains($settings_html, '[juslintek_breadcrumbs]') && str_contains($settings_html, 'juslintek_seo_org_type'));
$check('Settings::render_page leaks zero gseo or gratis strings', stripos($settings_html, 'gseo') === false && stripos($settings_html, 'gratis') === false);

// --- 4. MetaBox strict_types resilience & prefixing ------------------------
MetaBox::register_meta();
$auth = $GLOBALS['_jseo_test']['registered'][MetaBox::KEY_TITLE]['auth_callback'] ?? null;
$check('MetaBox::KEY_TITLE starts with _juslintek_seo_', str_starts_with(MetaBox::KEY_TITLE, '_juslintek_seo_'));
$check('MetaBox registered auth_callback', is_callable($auth));

$GLOBALS['_jseo_test']['caps'] = ['edit_post:42' => true];
$check('auth_callback accepts numeric string object_id under strict_types', true === $auth(false, MetaBox::KEY_TITLE, '42'));
$check('auth_callback tolerates null object_id and null meta_key', false === $auth(false, null, null));
$check('auth_callback denies post without edit_post cap', false === $auth(false, MetaBox::KEY_TITLE, '43'));

MetaBox::enqueue_styles(null);
MetaBox::enqueue_styles('options-general.php');
$check('enqueue_styles ignores null and non-editor screens', 0 === count($GLOBALS['_jseo_test']['inline_styles']));
MetaBox::enqueue_styles('post.php');
$check('enqueue_styles attaches juslintek-seo-field CSS on post.php', 1 === count($GLOBALS['_jseo_test']['inline_styles']) && str_contains($GLOBALS['_jseo_test']['inline_styles'][0][1], '.juslintek-seo-field'));

$GLOBALS['_jseo_test']['meta_writes'] = [];
$_POST['juslintek_seo_meta_nonce'] = 'valid';
$_POST['juslintek_seo_title']      = 'Should not save';
$GLOBALS['_jseo_test']['caps'] = ['edit_post:99' => true, 'edit_post:42' => true];
MetaBox::save(99);
MetaBox::save('99');
MetaBox::save(null);
MetaBox::save('');
$check('MetaBox::save skips revisions (int/string) and null/empty IDs', 0 === count($GLOBALS['_jseo_test']['meta_writes']));

$_POST['juslintek_seo_title'] = 'Saved Title';
$_POST['juslintek_seo_desc']  = "Desc line 1\nDesc line 2";
MetaBox::save('42');
$check('MetaBox::save accepts numeric string post_id under strict_types', ($GLOBALS['_jseo_test']['post_meta'][42][MetaBox::KEY_TITLE] ?? '') === 'Saved Title' && ($GLOBALS['_jseo_test']['post_meta'][42][MetaBox::KEY_DESC] ?? '') === "Desc line 1\nDesc line 2");

// --- 5. MetaTags strict_types hook resilience ------------------------------
$GLOBALS['_jseo_test']['options']['juslintek_seo_settings']['title_separator'] = '';
$check('MetaTags::title_separator tolerates null when custom separator empty', MetaTags::title_separator(null) === '');
$check('MetaTags::title_separator tolerates int when custom separator empty', MetaTags::title_separator(123) === '123');
$GLOBALS['_jseo_test']['options']['juslintek_seo_settings']['title_separator'] = '|';
$check('MetaTags::title_separator returns custom separator over null', MetaTags::title_separator(null) === '|');
$check('MetaTags::title_parts tolerates null and string', MetaTags::title_parts(null) === [] && MetaTags::title_parts('bad') === []);
$GLOBALS['_jseo_test']['filter_overrides']['juslintek_seo_robots'] = static fn() => [null, 42, ['nested'], 'noindex'];
$robots_null = MetaTags::filter_robots(null);
$robots_str  = MetaTags::filter_robots('invalid');
$check('MetaTags::filter_robots tolerates null/string inputs and dirty filter items', !empty($robots_null['noindex']) && !empty($robots_str['noindex']) && !isset($robots_null['']));
unset($GLOBALS['_jseo_test']['filter_overrides']['juslintek_seo_robots']);

// --- 6. Schema::output() is_admin() guard ----------------------------------
$GLOBALS['_jseo_test']['is_admin'] = true;
ob_start();
Schema::output();
$admin_schema = (string) ob_get_clean();
$check('Schema::output produces empty string when is_admin() is true', '' === $admin_schema);

$GLOBALS['_jseo_test']['is_admin'] = false;
ob_start();
Schema::output();
$front_schema = (string) ob_get_clean();
$check('Schema::output emits JSON-LD on front end', str_contains($front_schema, 'application/ld+json'));

// --- 7. Breadcrumbs registration & compat alias ----------------------------
Breadcrumbs::register();
$check('Breadcrumbs registers juslintek_breadcrumbs and gratis_breadcrumbs compat alias', isset($GLOBALS['_jseo_test']['shortcodes']['juslintek_breadcrumbs'], $GLOBALS['_jseo_test']['shortcodes']['gratis_breadcrumbs']));
$bc_post = new WP_Post();
$bc_post->ID = 42;
$bc_post->post_type = 'page';
$bc_post->post_title = 'About';
$GLOBALS['_jseo_test']['post_objects'][42] = $bc_post;
$GLOBALS['_jseo_test']['is_singular'] = true;
$GLOBALS['_jseo_test']['queried_id']  = 42;
$bc_html = Breadcrumbs::shortcode('');
$check('Breadcrumbs::shortcode accepts empty string atts and uses juslintek-seo-breadcrumbs classes', str_contains($bc_html, 'class="juslintek-seo-breadcrumbs"') && !str_contains($bc_html, 'gseo'));

// --- 8. CLI SEOCommand wp_safe_remote_get, mb_strlen, ?? 0 -----------------
$cli = new SEOCommand();
$title60_utf8 = str_repeat('ą', 60); // 60 chars, 120 bytes.
$GLOBALS['_jseo_test']['http_body'] = '<html><head><title>' . $title60_utf8 . '</title><meta name="description" content="d"><link rel="canonical" href="https://example.com"><script type="application/ld+json">{}</script><meta property="og:title" content="t"></head><body><h1>H1</h1></body></html>';
$GLOBALS['_jseo_test']['cli_logs'] = [];
$GLOBALS['_jseo_test']['safe_gets'] = [];
$cli->audit(['https://example.com/utf8-ok'], []);
$joined_logs = implode("\n", $GLOBALS['_jseo_test']['cli_logs']);
$check('CLI audit uses wp_safe_remote_get and mb_strlen (60 UTF-8 chars pass)', count($GLOBALS['_jseo_test']['safe_gets']) === 1 && $GLOBALS['_jseo_test']['safe_gets'][0][0] === 'https://example.com/utf8-ok' && !str_contains($joined_logs, 'Title too long'));

$title61_utf8 = str_repeat('ą', 61);
$GLOBALS['_jseo_test']['http_body'] = '<title>' . $title61_utf8 . '</title>';
$GLOBALS['_jseo_test']['cli_logs'] = [];
$cli->audit(['https://example.com/utf8-long'], []);
$check('CLI audit reports 61 multibyte chars accurately', str_contains(implode("\n", $GLOBALS['_jseo_test']['cli_logs']), 'Title too long (61 chars)'));

$invalid_rejected = false;
try {
    $cli->audit(['javascript:alert(1)'], []);
} catch (\RuntimeException $e) {
    $invalid_rejected = str_contains($e->getMessage(), 'Invalid URL');
}
$check('CLI audit rejects non-http URL via esc_url_raw', $invalid_rejected);

$GLOBALS['_jseo_test']['count_posts'] = ['page' => new \stdClass(), 'post' => null];
$GLOBALS['_jseo_test']['cli_logs'] = [];
$cli->sitemap([], []);
$check('CLI sitemap guards missing wp_count_posts()->publish with ?? 0', str_contains(implode("\n", $GLOBALS['_jseo_test']['cli_logs']), 'Pages: 0 | Posts: 0'));

// --- 9. uninstall.php cleanup ----------------------------------------------
$wpdb = new JSEO_Mock_Wpdb(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
$GLOBALS['wpdb'] = $wpdb; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
require __DIR__ . '/../uninstall.php';
$check('uninstall.php deletes both juslintek_seo_settings and legacy gratis_seo_settings', in_array('juslintek_seo_settings', $GLOBALS['_jseo_test']['deleted_options'], true) && in_array('gratis_seo_settings', $GLOBALS['_jseo_test']['deleted_options'], true));
$expected_new_meta = [
    '_juslintek_seo_title',
    '_juslintek_seo_desc',
    '_juslintek_seo_canonical',
    '_juslintek_seo_noindex',
    '_juslintek_seo_nofollow',
    '_juslintek_seo_og_image',
];
$expected_legacy_meta = [
    '_gratis_seo_title',
    '_gratis_seo_desc',
    '_gratis_seo_canonical',
    '_gratis_seo_noindex',
    '_gratis_seo_nofollow',
    '_gratis_seo_og_image',
];
$all_new_deleted = array_diff($expected_new_meta, $GLOBALS['_jseo_test']['deleted_meta']) === [];
$wpdb_deleted_keys = array_map(static fn(array $row): string => (string) ($row[1]['meta_key'] ?? ''), $GLOBALS['_jseo_test']['wpdb_deletes']);
$all_legacy_deleted = array_diff($expected_legacy_meta, $wpdb_deleted_keys) === [];
$check('uninstall.php deletes all 6 _juslintek_seo_* meta keys', $all_new_deleted);
$check('uninstall.php deletes all 6 legacy _gratis_seo_* keys via $wpdb->delete()', $all_legacy_deleted);

// --- 10. Static leak & compliance verification -----------------------------
$root = dirname(__DIR__);
$check_files = [
    'juslintek-seo-toolkit.php',
    'autoload.php',
    'uninstall.php',
    'readme.txt',
    '.github/workflows/ci.yml',
    'src/Breadcrumbs.php',
    'src/MetaBox.php',
    'src/MetaTags.php',
    'src/Schema.php',
    'src/Settings.php',
    'src/Sitemap.php',
    'src/CLI/SEOCommand.php',
];

$gseo_leaks = [];
$gratis_leaks = [];
foreach ($check_files as $rel) {
    $raw = (string) file_get_contents($root . '/' . $rel);
    if (stripos($raw, 'gseo') !== false) {
        $gseo_leaks[] = $rel;
    }
    $filtered = $raw;
    if ('src/Breadcrumbs.php' === $rel) {
        $filtered = str_replace("add_shortcode('gratis_breadcrumbs', [__CLASS__, 'shortcode']);", '', $filtered);
    } elseif ('uninstall.php' === $rel) {
        $filtered = str_replace(
            [
                "'gratis_seo_settings'",
                "'_gratis_seo_title'",
                "'_gratis_seo_desc'",
                "'_gratis_seo_canonical'",
                "'_gratis_seo_noindex'",
                "'_gratis_seo_nofollow'",
                "'_gratis_seo_og_image'",
            ],
            '',
            $filtered
        );
    }
    if (stripos($filtered, 'gratis') !== false) {
        $gratis_leaks[] = $rel;
    }
}
$check('zero gseo leaks in plugin source/docs/CI', $gseo_leaks === []);
$check('zero gratis leaks outside intentional compat alias & uninstall cleanup', $gratis_leaks === []);

$readme = (string) file_get_contents($root . '/readme.txt');
$readme_ok = str_starts_with($readme, '=== Juslintek SEO Toolkit ===')
    && !preg_match('/\bfree\b/i', $readme)
    && !preg_match('/\bpro\b/i', $readme)
    && stripos($readme, 'cloud services') === false;
$check('readme.txt compliant (Juslintek SEO Toolkit, no free/Pro/cloud services copy)', $readme_ok);

$sitemap_src = (string) file_get_contents($root . '/src/Sitemap.php');
$check('Sitemap.php has no unbounded numberposts => -1 and uses fields => ids', !preg_match('/numberposts[\'"]?\s*=>\s*-1/', $sitemap_src) && str_contains($sitemap_src, "'fields'                 => 'ids'"));

$cli_src = (string) file_get_contents($root . '/src/CLI/SEOCommand.php');
$check('SEOCommand.php uses wp_safe_remote_get, esc_url_raw, mb_strlen, and not wp_remote_get', str_contains($cli_src, 'wp_safe_remote_get(') && !str_contains($cli_src, 'wp_remote_get(') && str_contains($cli_src, 'esc_url_raw(') && str_contains($cli_src, 'mb_strlen('));

$ci_src = (string) file_get_contents($root . '/.github/workflows/ci.yml');
$check('ci.yml detects Plugin Name: file dynamically without basename(getcwd())', !str_contains($ci_src, 'basename(getcwd())') && str_contains($ci_src, 'Plugin Name:'));

echo "\n" . ($failures === 0 ? 'ALL CHECKS PASSED' : "{$failures} CHECK(S) FAILED") . "\n";
exit($failures === 0 ? 0 : 1);
