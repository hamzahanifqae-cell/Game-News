<?php
/**
 * Official Steam announcements for a few followed games, used by the header search. Mirrors
 * src/lib/news.ts on the Astro site: only steam_community_announcements, only https links on
 * Steam's own hosts, cached for 15 minutes, with a saved snapshot as fallback.
 *
 * GET /wp-json/gamenews/v1/news
 */

if (!defined('ABSPATH')) {
	exit;
}

function gn_news_games(): array {
	return [
		['appId' => 2769570, 'name' => 'Fable'],
		['appId' => 4115450, 'name' => 'Phantom Blade Zero'],
		['appId' => 1884870, 'name' => 'The Wolf Among Us 2'],
		['appId' => 730, 'name' => 'Counter-Strike 2'],
		['appId' => 570, 'name' => 'Dota 2'],
		['appId' => 578080, 'name' => 'PUBG: BATTLEGROUNDS'],
	];
}

function gn_is_official_news_url(string $url): bool {
	$parts = wp_parse_url($url);
	return ($parts['scheme'] ?? '') === 'https'
		&& in_array($parts['host'] ?? '', ['steamcommunity.com', 'store.steampowered.com', 'steamstore-a.akamaihd.net'], true)
		&& empty($parts['user']) && empty($parts['pass']);
}

function gn_fetch_news_feed(): array {
	$cached = get_transient('gn_steam_news');
	if (is_array($cached)) {
		return $cached;
	}
	$snapshot = json_decode((string) file_get_contents(GN_CORE_DIR . '/data/news-snapshot.json'), true) ?: ['items' => []];
	$previous = get_option('gn_steam_news_last', $snapshot);
	$items = [];
	$ok = 0;
	foreach (gn_news_games() as $game) {
		$url = add_query_arg(['appid' => $game['appId'], 'count' => 4, 'maxlength' => 0, 'feeds' => 'steam_community_announcements', 'format' => 'json'], 'https://api.steampowered.com/ISteamNews/GetNewsForApp/v2/');
		$response = wp_remote_get($url, ['timeout' => 8]);
		$raw = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response), true);
		if (!is_array($raw['appnews']['newsitems'] ?? null)) {
			foreach ($previous['items'] as $item) {
				if (($item['game'] ?? '') === $game['name']) {
					$items[] = $item;
				}
			}
			continue;
		}
		$ok++;
		foreach ($raw['appnews']['newsitems'] as $item) {
			if (($item['feedname'] ?? '') !== 'steam_community_announcements' || !preg_match('/^\d{1,24}$/', (string) ($item['gid'] ?? '')) || !is_string($item['title'] ?? null) || !trim($item['title'])) {
				continue;
			}
			$date = (int) ($item['date'] ?? 0);
			if ($date <= 0 || $date > time() || !is_string($item['url'] ?? null) || !gn_is_official_news_url($item['url'])) {
				continue;
			}
			$items[] = ['id' => $game['appId'] . ':' . $item['gid'], 'game' => $game['name'], 'title' => mb_substr(trim($item['title']), 0, 240), 'url' => $item['url'], 'publishedAt' => gmdate('c', $date)];
		}
	}
	$unique = [];
	foreach ($items as $item) {
		$unique[$item['id']] = $item;
	}
	usort($unique, fn($a, $b) => strtotime($b['publishedAt']) <=> strtotime($a['publishedAt']));
	$feed = ['items' => array_slice(array_values($unique), 0, 18), 'checkedAt' => gmdate('c'), 'stale' => $ok === 0, 'partial' => $ok !== count(gn_news_games())];
	if ($ok > 0) {
		update_option('gn_steam_news_last', $feed, false);
	}
	set_transient('gn_steam_news', $feed, $ok === count(gn_news_games()) ? 15 * MINUTE_IN_SECONDS : MINUTE_IN_SECONDS);
	return $feed;
}

add_action('rest_api_init', function () {
	register_rest_route('gamenews/v1', '/news', [
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$response = rest_ensure_response(gn_fetch_news_feed());
			$response->header('Cache-Control', 'public, max-age=300');
			return $response;
		},
	]);
});
