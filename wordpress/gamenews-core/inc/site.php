<?php
/**
 * Redirects and crawl rules carried over from the Astro site, so existing URLs keep working.
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('template_redirect', function () {
	$path = rtrim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
	$redirects = [
		'/apps'    => '/games', // The app list was merged into /games; app profiles stay at /apps/{slug}.
		'/news'    => '/blog',  // Articles live at /news/{slug}; the index is the release calendar.
		'/updates' => '/blog',  // The Steam headline utility page is not carried over.
	];
	if (isset($redirects[$path])) {
		wp_safe_redirect(home_url($redirects[$path]), 301);
		exit;
	}
	if (str_starts_with($path, '/updates/')) {
		wp_safe_redirect(home_url('/blog'), 301);
		exit;
	}
	if ($path === '/apps/vlc') {
		status_header(410);
		nocache_headers();
		echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Gone</title><meta name="robots" content="noindex"></head><body><h1>This page has been removed.</h1><p>VLC is not part of the GameNews game directory. <a href="/games">Browse popular PC games</a>.</p></body></html>';
		exit;
	}
}, 1);

// Same crawl rules as the Astro site's robots.txt.
add_filter('robots_txt', function (string $output, bool $public) {
	if (!$public) {
		return $output;
	}
	$rules = "Disallow: /?s=\nDisallow: /search\n";
	// Rules must sit in the same block as "User-agent: *", i.e. before the blank line WordPress puts before "Sitemap:".
	return preg_match('/\n\nSitemap:/', $output) ? preg_replace('/\n\nSitemap:/', "\n" . rtrim($rules) . "\n\nSitemap:", $output, 1) : $output . $rules;
}, 10, 2);

// The sitemap Search Console and Bing know is /sitemap-index.xml (Astro). Point it at WordPress's.
add_action('template_redirect', function () {
	$path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
	if (in_array($path, ['/sitemap-index.xml', '/sitemap-0.xml', '/sitemap.xml'], true)) {
		wp_safe_redirect(home_url('/wp-sitemap.xml'), 301);
		exit;
	}
	// Author pages would reveal the login name; GameNews has one editorial author, described on /about.
	if (is_author()) {
		wp_safe_redirect(home_url('/about'), 301);
		exit;
	}
}, 0);

// Keep usernames out of the sitemap, and leave out the empty category/tag lists.
add_filter('wp_sitemaps_add_provider', fn($provider, string $name) => $name === 'users' ? false : $provider, 10, 2);
add_filter('wp_sitemaps_taxonomies', fn() => []);
// The REST API would list user names too; only logged-in editors need it.
add_filter('rest_endpoints', function (array $endpoints) {
	if (!is_user_logged_in()) {
		unset($endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)']);
	}
	return $endpoints;
});

add_action('template_redirect', function () {
	$path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
	// Unknown addresses must return "not found", never the homepage (Google treats that as a soft 404).
	if ($path !== '' && (is_front_page() || is_home()) && !is_search()) {
		global $wp_query;
		$wp_query->set_404();
		status_header(404);
		nocache_headers();
		return;
	}
	// Category, tag and date archives did not exist on the Astro site; the calendar lists every article.
	if (is_category() || is_tag() || is_date()) {
		wp_safe_redirect(home_url('/blog'), 301);
		exit;
	}
}, 2);
