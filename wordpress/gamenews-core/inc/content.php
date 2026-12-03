<?php
/**
 * Content model. Articles are WordPress posts (served at /news/{slug}); games and apps are the
 * "gn_app" post type (served at /apps/{slug}). The fields below mirror the frontmatter of the
 * Astro site, so imported articles keep every detail.
 */

if (!defined('ABSPATH')) {
	exit;
}

/** Article fields: key => [type, description]. */
function gn_article_fields(): array {
	return [
		'gn_type'              => ['string', 'Article type: news, review, tutorial or troubleshooting.'],
		'gn_game_name'         => ['string', 'Game name for the release calendar, e.g. "GTA VI".'],
		'gn_platforms'         => ['array', 'Platforms the article confirms, e.g. "PC (Steam)".'],
		'gn_release_date'      => ['string', 'Official release day, YYYY-MM-DD. Leave empty when only a window is known.'],
		'gn_release_date_note' => ['string', 'Short source note shown next to the date, e.g. "confirmed on Steam, checked 18 November 2026".'],
		'gn_release_window'    => ['string', 'Announced window when there is no day yet, e.g. "April 2027", "Late 2027".'],
		'gn_released'          => ['boolean', 'The game is already out (also automatic once the release date has passed).'],
		'gn_date_changes'      => ['array', 'Official date changes, oldest first: announced (YYYY-MM-DD), change, sourceName, sourceUrl.'],
		'gn_trailer'           => ['object', 'Official trailer on the publisher\'s YouTube channel: youtubeId, title, channel.'],
		'gn_steam_app_ids'     => ['array', 'Up to 3 official Steam app IDs for the store widget.'],
		'gn_updated_date'      => ['string', 'Editorial "Updated" date, YYYY-MM-DD. Set it when the article content changes.'],
		'gn_cover_credit'      => ['string', 'Credit line under the cover image.'],
		'gn_cover_source'      => ['string', 'Source URL of the cover image.'],
		'gn_related_app'       => ['string', 'Slug of a related game/app page.'],
		'gn_seo_title'         => ['string', 'Search title (used when no SEO plugin sets one).'],
		'gn_seo_description'   => ['string', 'Search description (used when no SEO plugin sets one).'],
	];
}

/** App fields. */
function gn_app_fields(): array {
	return [
		'gn_app_category'        => ['string', 'Category slug, e.g. "games".'],
		'gn_app_developer'       => ['string', 'Developer or publisher.'],
		'gn_app_official_link'   => ['string', 'Official store or download page.'],
		'gn_app_platforms'       => ['array', 'android, ios, windows, macos, linux, web.'],
		'gn_app_current_version' => ['string', 'Current version.'],
		'gn_app_last_updated'    => ['string', 'Last updated, YYYY-MM-DD.'],
		'gn_app_file_size'       => ['string', 'Download size.'],
		'gn_cover_credit'        => ['string', 'Credit line under the cover image.'],
		'gn_cover_source'        => ['string', 'Source URL of the cover image.'],
		'gn_seo_title'           => ['string', 'Search title (used when no SEO plugin sets one).'],
		'gn_seo_description'     => ['string', 'Search description (used when no SEO plugin sets one).'],
	];
}

function gn_register_content_types(): void {
	register_post_type('gn_app', [
		'labels' => [
			'name'          => 'Games & apps',
			'singular_name' => 'Game or app',
			'add_new_item'  => 'Add game or app',
			'edit_item'     => 'Edit game or app',
			'menu_name'     => 'Games & apps',
		],
		'public'       => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-games',
		'supports'     => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields'],
		'has_archive'  => false,
		'rewrite'      => ['slug' => 'apps', 'with_front' => false],
	]);

	$register = function (string $object, array $fields): void {
		foreach ($fields as $key => [$type, $description]) {
			$args = [
				'single'       => true,
				'type'         => $type,
				'description'  => $description,
				'show_in_rest' => true,
				'auth_callback' => fn() => current_user_can('edit_posts'),
			];
			if ($type === 'array') {
				$args['default'] = [];
				$args['show_in_rest'] = ['schema' => ['type' => 'array', 'items' => ['type' => $key === 'gn_date_changes' ? 'object' : ($key === 'gn_steam_app_ids' ? 'integer' : 'string'), 'additionalProperties' => true]]];
			}
			if ($type === 'object') {
				$args['show_in_rest'] = ['schema' => ['type' => 'object', 'additionalProperties' => true]];
			}
			register_post_meta($object, $key, $args);
		}
	};
	$register('post', gn_article_fields());
	$register('gn_app', gn_app_fields());
}
add_action('init', 'gn_register_content_types');

/* ---------- Reading helpers used by the theme ---------- */

function gn_meta(int $post_id, string $key, $default = '') {
	$value = get_post_meta($post_id, $key, true);
	return ($value === '' || $value === null || $value === []) ? $default : $value;
}

/** Release day as a DateTimeImmutable in UTC, or null. */
function gn_release_date(int $post_id): ?DateTimeImmutable {
	$value = gn_meta($post_id, 'gn_release_date');
	if (!$value || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
		return null;
	}
	return new DateTimeImmutable($value . 'T00:00:00Z');
}

/** Out already: set by an editor, or the official release day has passed. */
function gn_is_released(int $post_id): bool {
	if (gn_meta($post_id, 'gn_released', false)) {
		return true;
	}
	$date = gn_release_date($post_id);
	return $date !== null && $date->getTimestamp() <= time();
}

function gn_article_type(int $post_id): string {
	$type = gn_meta($post_id, 'gn_type', 'news');
	return in_array($type, ['news', 'review', 'tutorial', 'troubleshooting'], true) ? $type : 'news';
}

/** "November 18, 2026" (or "Nov 18, 2026" with $short), matching formatEditorialDate on the Astro site. */
function gn_format_date($date, bool $short = false): string {
	if (!$date instanceof DateTimeInterface) {
		$date = new DateTimeImmutable(is_numeric($date) ? '@' . $date : (string) $date);
	}
	return $date->setTimezone(new DateTimeZone('UTC'))->format($short ? 'M j, Y' : 'F j, Y');
}

/** Date changes sorted oldest first, each with a DateTimeImmutable "announced". */
function gn_date_changes(int $post_id): array {
	$changes = gn_meta($post_id, 'gn_date_changes', []);
	if (!is_array($changes)) {
		return [];
	}
	$changes = array_values(array_filter($changes, fn($c) => is_array($c) && !empty($c['announced']) && !empty($c['change'])));
	foreach ($changes as &$change) {
		$change['announced'] = new DateTimeImmutable(substr($change['announced'], 0, 10) . 'T00:00:00Z');
	}
	unset($change);
	usort($changes, fn($a, $b) => $a['announced'] <=> $b['announced']);
	return $changes;
}

function gn_trailer(int $post_id): ?array {
	$trailer = gn_meta($post_id, 'gn_trailer', null);
	if (!is_array($trailer) || empty($trailer['youtubeId']) || !preg_match('/^[A-Za-z0-9_-]{11}$/', $trailer['youtubeId'])) {
		return null;
	}
	return ['youtubeId' => $trailer['youtubeId'], 'title' => $trailer['title'] ?? '', 'channel' => $trailer['channel'] ?? ''];
}

/** Game name for lists: the calendar name, or the title up to its last colon. */
function gn_game_name(int $post_id): string {
	$name = gn_meta($post_id, 'gn_game_name');
	if ($name) {
		return $name;
	}
	$title = get_the_title($post_id);
	$cut = strrpos($title, ':');
	return trim($cut === false ? $title : substr($title, 0, $cut));
}

/** All published articles as WP_Post objects, newest first. Cached per request. */
function gn_all_articles(): array {
	static $cache = null;
	if ($cache === null) {
		$cache = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => false]);
		// Newest first; articles from the same day in slug order, as on the Astro site.
		usort($cache, fn($a, $b) => [$b->post_date_gmt, $a->post_name] <=> [$a->post_date_gmt, $b->post_name]);
	}
	return $cache;
}

/** Upcoming news articles with an official day, soonest first. */
function gn_upcoming_dated(int $exclude = 0, int $limit = 0): array {
	$items = array_filter(gn_all_articles(), fn($p) => $p->ID !== $exclude && gn_article_type($p->ID) === 'news' && !gn_is_released($p->ID) && gn_release_date($p->ID));
	usort($items, fn($a, $b) => [gn_release_date($a->ID), $a->post_name] <=> [gn_release_date($b->ID), $b->post_name]);
	return $limit ? array_slice($items, 0, $limit) : array_values($items);
}

/** The editorial "Updated" date, when one is set (WordPress's own modified date changes on every save). */
function gn_updated_date(WP_Post $post): ?DateTimeImmutable {
	$value = gn_meta($post->ID, 'gn_updated_date');
	return ($value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) ? new DateTimeImmutable($value . 'T00:00:00Z') : null;
}

/** First publication date in UTC. */
function gn_publish_date(WP_Post $post): DateTimeImmutable {
	return new DateTimeImmutable($post->post_date_gmt . 'Z');
}

/**
 * PC requirements snapshot (Steam's own wording), keyed by article slug. The file comes from the
 * Astro site's `npm run pc-requirements`; replace data/pc-requirements.json to refresh it.
 * Returns ['checked' => DateTimeImmutable, 'rows' => [...], 'with' => [...], 'without' => [...]],
 * rows in release order (dated first, then undated, ties by slug).
 */
function gn_pc_requirements(): array {
	static $result = null;
	if ($result !== null) {
		return $result;
	}
	$snapshot = json_decode((string) file_get_contents(GN_CORE_DIR . '/data/pc-requirements.json'), true) ?: ['games' => [], 'checkedAt' => gmdate('Y-m-d')];
	$rows = [];
	foreach (gn_all_articles() as $post) {
		if (gn_article_type($post->ID) === 'news' && isset($snapshot['games'][$post->post_name])) {
			$rows[] = ['post' => $post, 'spec' => $snapshot['games'][$post->post_name]];
		}
	}
	$sort = fn($r) => [gn_release_date($r['post']->ID)?->getTimestamp() ?? PHP_INT_MAX, $r['post']->post_name];
	usort($rows, fn($a, $b) => $sort($a) <=> $sort($b));
	$result = [
		'checked' => new DateTimeImmutable($snapshot['checkedAt'] . 'T00:00:00Z'),
		'rows' => $rows,
		'with' => array_values(array_filter($rows, fn($r) => !empty($r['spec']['minimum']))),
		'without' => array_values(array_filter($rows, fn($r) => empty($r['spec']['minimum']))),
	];
	return $result;
}
