<?php
/**
 * Search and social tags, matching src/components/Seo.astro on the Astro site: "{title} | GameNews"
 * titles, description, canonical URL without trailing slash, Open Graph and Twitter tags.
 *
 * If an SEO plugin (Rank Math or Yoast) is active, this file steps aside and the plugin handles
 * these tags. The robots tag always goes through WordPress, so "Discourage search engines" on the
 * staging site still produces noindex.
 */

if (!defined('ABSPATH')) {
	exit;
}

function gn_seo_plugin_active(): bool {
	return defined('RANK_MATH_VERSION') || defined('WPSEO_VERSION');
}

/** Title, description, canonical path, image and type for the current page. */
function gn_seo_context(): array {
	static $ctx = null;
	if ($ctx !== null) {
		return $ctx;
	}
	$site = get_bloginfo('name');
	$ctx = ['title' => $site, 'description' => gn_setting('tagline'), 'path' => '/', 'type' => 'website', 'image' => null, 'published' => null, 'modified' => null];

	if (is_front_page()) {
		$ctx['title'] = 'GameNews: GTA VI News & Upcoming PC Games';
		$ctx['description'] = 'PC game release dates for 2026–2027, system requirements compared, and GTA VI news. Every date and spec is checked against Steam and the publisher.';
	} elseif (is_page('blog')) {
		$upcoming = array_filter(gn_all_articles(), fn($p) => gn_article_type($p->ID) === 'news' && !gn_is_released($p->ID));
		$ctx['title'] = 'PC Game Release Dates 2026–2027: Calendar';
		$ctx['description'] = 'Release calendar for ' . count($upcoming) . ' upcoming PC games: confirmed dates, platforms, PC stores and every official date change, each checked against Steam and the publisher.';
		$ctx['path'] = '/blog';
	} elseif (is_page('games')) {
		$ctx['title'] = 'Popular PC Games & Official Steam Downloads';
		$ctx['description'] = 'Popular PC games with official Steam download links, including GTA V Enhanced, Cyberpunk 2077, and Red Dead Redemption 2. GameNews does not host game files.';
		$ctx['path'] = '/games';
	} elseif (is_page('pc-requirements') && function_exists('gn_pc_requirements')) {
		$specs = gn_pc_requirements();
		$ctx['title'] = 'Upcoming PC Games System Requirements Compared';
		$ctx['description'] = 'Minimum and recommended PC specs for ' . count($specs['with']) . ' upcoming games side by side: graphics card, processor, RAM and storage, from Steam, checked ' . gn_format_date($specs['checked']) . '.';
		$ctx['path'] = '/pc-requirements';
	} elseif (is_singular()) {
		$post = get_queried_object();
		$ctx['title'] = get_post_meta($post->ID, 'gn_seo_title', true) ?: get_the_title($post);
		$ctx['description'] = get_post_meta($post->ID, 'gn_seo_description', true) ?: get_the_excerpt($post);
		$ctx['path'] = gn_path($post);
		if ($post->post_type === 'post') {
			$ctx['type'] = 'article';
			$ctx['published'] = gn_publish_date($post)->format('Y-m-d\TH:i:s.v\Z');
			$updated = gn_updated_date($post);
			$ctx['modified'] = $updated ? $updated->format('Y-m-d\TH:i:s.v\Z') : null;
			$trailer = gn_trailer($post->ID);
			if (has_post_thumbnail($post)) {
				$img = wp_get_attachment_image_src(get_post_thumbnail_id($post), 'full');
				$ctx['image'] = ['url' => $img[0], 'width' => $img[1], 'height' => $img[2], 'alt' => get_post_meta(get_post_thumbnail_id($post), '_wp_attachment_image_alt', true)];
			} elseif ($trailer) {
				$ctx['image'] = ['url' => "https://i.ytimg.com/vi/{$trailer['youtubeId']}/maxresdefault.jpg", 'width' => 1280, 'height' => 720, 'alt' => "{$trailer['title']} (official trailer from {$trailer['channel']})"];
			}
		} elseif (has_post_thumbnail($post)) {
			$img = wp_get_attachment_image_src(get_post_thumbnail_id($post), 'full');
			$ctx['image'] = ['url' => $img[0], 'width' => $img[1], 'height' => $img[2], 'alt' => get_post_meta(get_post_thumbnail_id($post), '_wp_attachment_image_alt', true)];
		}
	} elseif (is_search()) {
		$ctx['title'] = 'Search';
		$ctx['path'] = '/search';
	} elseif (is_404()) {
		$ctx['title'] = 'Page not found';
	}
	$branded = $ctx['title'] === $site || str_starts_with($ctx['title'], $site . ':') || str_starts_with($ctx['title'], $site . ' |');
	$ctx['full_title'] = $branded ? $ctx['title'] : $ctx['title'] . ' | ' . $site;
	return $ctx;
}

add_filter('pre_get_document_title', function ($title) {
	return gn_seo_plugin_active() ? $title : gn_seo_context()['full_title'];
}, 20);

add_filter('wp_robots', function (array $robots) {
	if (is_search() || is_404()) {
		return ['noindex' => true, 'nofollow' => true];
	}
	if (!empty($robots['noindex'])) {
		return $robots; // Staging site or "Discourage search engines" is on.
	}
	return array_merge($robots, ['index' => true, 'follow' => true, 'max-image-preview' => 'large', 'max-snippet' => '-1', 'max-video-preview' => '-1']);
});

// WordPress's own canonical tag adds a trailing slash; the theme prints the Astro-style one.
add_action('wp', function () {
	if (!gn_seo_plugin_active()) {
		remove_action('wp_head', 'rel_canonical');
	}
});

add_action('wp_head', function () {
	if (gn_seo_plugin_active()) {
		return;
	}
	$c = gn_seo_context();
	$url = home_url($c['path'] === '/' ? '/' : $c['path']);
	$tags = [
		['name', 'description', $c['description']],
	];
	echo '<meta name="description" content="' . esc_attr($c['description']) . "\">\n";
	echo '<link rel="canonical" href="' . esc_url($url) . "\">\n";
	$og = [
		'og:locale' => 'en_US',
		'og:type' => $c['type'],
		'og:title' => $c['full_title'],
		'og:description' => $c['description'],
		'og:url' => $url,
		'og:site_name' => get_bloginfo('name'),
	];
	if ($c['image']) {
		$og['og:image'] = $c['image']['url'];
		if ($c['image']['alt']) {
			$og['og:image:alt'] = $c['image']['alt'];
		}
		$og['og:image:width'] = (string) $c['image']['width'];
		$og['og:image:height'] = (string) $c['image']['height'];
	}
	if ($c['type'] === 'article' && $c['published']) {
		$og['article:published_time'] = $c['published'];
	}
	if ($c['type'] === 'article' && $c['modified']) {
		$og['article:modified_time'] = $c['modified'];
	}
	foreach ($og as $property => $content) {
		echo '<meta property="' . esc_attr($property) . '" content="' . esc_attr($content) . "\">\n";
	}
	$tw = ['twitter:card' => $c['image'] ? 'summary_large_image' : 'summary', 'twitter:title' => $c['full_title'], 'twitter:description' => $c['description']];
	if ($c['image']) {
		$tw['twitter:image'] = $c['image']['url'];
		if ($c['image']['alt']) {
			$tw['twitter:image:alt'] = $c['image']['alt'];
		}
	}
	foreach ($tw as $name => $content) {
		echo '<meta name="' . esc_attr($name) . '" content="' . esc_attr($content) . "\">\n";
	}
}, 2);
