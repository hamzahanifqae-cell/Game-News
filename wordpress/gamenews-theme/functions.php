<?php
/**
 * GameNews theme. Markup and CSS are carried over from the gamenews.online Astro build
 * (assets/css/site.css is the compiled stylesheet), so pages look the same after the move.
 * Content fields come from the GameNews Core plugin, which must stay active.
 */

if (!defined('ABSPATH')) {
	exit;
}

define('GN_THEME_VERSION', '0.1.0');

require_once __DIR__ . '/inc/ads.php';
require_once __DIR__ . '/inc/template-tags.php';
require_once __DIR__ . '/inc/seo.php';

add_action('after_setup_theme', function () {
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
	add_image_size('gn-card', 640, 400, false);
	add_image_size('gn-feature', 1100, 760, true);
	add_image_size('gn-cover', 1100, 680, false);
});

/** Theme asset URL with the file's modification time as version, so updates are picked up. */
function gn_asset(string $path): string {
	$file = get_theme_file_path($path);
	return get_theme_file_uri($path) . (file_exists($file) ? '?v=' . filemtime($file) : '');
}

add_action('wp_enqueue_scripts', function () {
	// WordPress's own front-end styles would override the site's typography.
	foreach (['wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles'] as $handle) {
		wp_dequeue_style($handle);
	}
	wp_enqueue_style('gamenews', gn_asset('assets/css/site.css'), [], null);
	wp_enqueue_style('gamenews-wp', gn_asset('assets/css/wordpress.css'), ['gamenews'], null);
}, 20);

// Module scripts (the site's scripts are ES modules).
add_action('wp_footer', function () {
	$scripts = ['inline-home-1.js', 'inline-home-2.js', 'inline-home-3.js', 'ConsentBanner.astro_astro_type_script_index_0_lang.BhoYvMZE.js'];
	if (is_singular('post')) {
		$scripts[] = 'inline-article-1.js';
		$scripts[] = 'inline-article-2.js';
	}
	foreach ($scripts as $script) {
		printf("<script type=\"module\" src=\"%s\"></script>\n", esc_url(gn_asset('assets/js/' . $script)));
	}
}, 20);

// Head: fonts, ad-server connections, consent state. Must run before any ad tag.
add_action('wp_head', function () {
	foreach (['source-sans-3-latin-400-normal.DQi5PRDE.woff2', 'manrope-latin-800-normal.BfWYOv1c.woff2'] as $font) {
		printf("<link rel=\"preload\" href=\"%s\" as=\"font\" type=\"font/woff2\" crossorigin>\n", esc_url(get_theme_file_uri('assets/fonts/' . $font)));
	}
	printf("<link rel=\"icon\" type=\"image/svg+xml\" href=\"%s\">\n", esc_url(get_theme_file_uri('assets/favicon.svg')));
	echo "<link rel=\"preconnect\" href=\"https://bauval.org\">\n<link rel=\"preconnect\" href=\"https://abscloud.org\">\n<link rel=\"dns-prefetch\" href=\"https://bauval.org\">\n<link rel=\"dns-prefetch\" href=\"https://abscloud.org\">\n";
	?>
<script>
    window.gnAdsAllowed = (function () {
      try {
        var match = document.cookie.match(/(?:^|;\s*)cc_cookie=([^;]*)/);
        if (!match) return true;
        var saved = JSON.parse(decodeURIComponent(match[1]));
        return Array.isArray(saved.categories) ? saved.categories.indexOf('advertising') !== -1 : true;
      } catch (error) {
        return true;
      }
    })();
    // No ads will load, so hide the empty "Advertisement" spaces too.
    if (window.gnAdsAllowed === false) document.documentElement.classList.add('gn-no-ads');
</script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag() {
      window.dataLayer.push(arguments);
    }
    window.gtag = window.gtag || gtag;
    // Google's documented Consent Mode v2 default: deny everything except
    // security_storage until the consent banner says otherwise.
    gtag('consent', 'default', {
      ad_storage: 'denied',
      ad_user_data: 'denied',
      ad_personalization: 'denied',
      analytics_storage: 'denied',
      security_storage: 'granted',
      wait_for_update: 2000,
    });
</script>
<script type="application/json" id="consent-gate-config"><?php echo wp_json_encode(['cmpProvider' => 'none', 'ga4MeasurementId' => gn_setting('ga4')]); ?></script>
	<?php
}, 1);

// Social Bar and Popunder: right after <body>, as async downloads.
add_action('wp_body_open', function () {
	echo '<script>' . gn_ad_async_script(GN_ADSTERRA_SOCIAL_BAR_SRC) . '</script>';
	echo '<script>' . gn_ad_async_script(GN_ADSTERRA_POPUNDER_SRC) . '</script>';
});

// Remove WordPress extras the Astro site never had.
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
// Keep text exactly as written: no automatic curly quotes, dashes or "x" to "×" (the Astro site had none).
add_filter('run_wptexturize', '__return_false');

/** Site settings with the Astro site's values as defaults. Editable under Settings → GameNews later. */
function gn_setting(string $key): string {
	$defaults = [
		'tagline'   => 'Dated game news, upcoming PC games, and official store links.',
		'owner'     => 'Hamza Hanif',
		'ga4'       => 'G-W23D7NPV9L',
	];
	$saved = get_option('gn_settings', []);
	return (string) ($saved[$key] ?? $defaults[$key] ?? '');
}
