<?php
/**
 * Live Steam store check for watched games (SteamWatch on the Astro site, src/lib/steam-listing.ts).
 * Served at the same address the page script calls: /api/steam-listing/{appId}.json
 * Store facts and the latest official posts come from Steam, cached 15 minutes; if Steam does not
 * answer, the saved record is returned and marked stale.
 */

if (!defined('ABSPATH')) {
	exit;
}

function gn_watched_store_apps(): array {
	return [
		4115450 => ['name' => 'Phantom Blade Zero', 'storeUrl' => 'https://store.steampowered.com/app/4115450/Phantom_Blade_Zero/'],
	];
}

function gn_steam_watch(int $app_id): ?array {
	$apps = gn_watched_store_apps();
	if (!isset($apps[$app_id])) {
		return null;
	}
	$cached = get_transient("gn_steam_watch_$app_id");
	if (is_array($cached)) {
		return $cached;
	}
	$app = $apps[$app_id];
	$records = json_decode((string) file_get_contents(GN_CORE_DIR . '/data/steam-listings.json'), true);
	$saved = $records[(string) $app_id];
	$snapshot = json_decode((string) file_get_contents(GN_CORE_DIR . '/data/news-snapshot.json'), true);
	$saved_posts = array_slice(array_values(array_filter($snapshot['items'], fn($i) => $i['game'] === $app['name'] && gn_is_official_news_url($i['url']))), 0, 4);

	$details = null;
	$response = wp_remote_get(add_query_arg(['appids' => $app_id, 'l' => 'english'], 'https://store.steampowered.com/api/appdetails'), ['timeout' => 8]);
	$raw = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response), true);
	$data = $raw[(string) $app_id]['data'] ?? null;
	if (($raw[(string) $app_id]['success'] ?? false) === true && is_array($data) && ($data['steam_appid'] ?? 0) === $app_id && ($data['name'] ?? '') === $app['name'] && is_bool($data['is_free'] ?? null)) {
		$release = $data['release_date'] ?? [];
		if (is_bool($release['coming_soon'] ?? null) && is_string($release['date'] ?? null) && preg_match("/^[A-Za-z0-9][A-Za-z0-9 ,.'-]{0,39}$/", $release['date'])) {
			$platforms = array_values(array_filter(['windows', 'mac', 'linux'], fn($p) => ($data['platforms'][$p] ?? false) === true));
			$details = ['comingSoon' => $release['coming_soon'], 'releaseDate' => $release['date'], 'free' => $data['is_free'], 'platforms' => $platforms];
		}
	}

	$posts = null;
	$response = wp_remote_get(add_query_arg(['appid' => $app_id, 'count' => 4, 'maxlength' => 0, 'feeds' => 'steam_community_announcements', 'format' => 'json'], 'https://api.steampowered.com/ISteamNews/GetNewsForApp/v2/'), ['timeout' => 8]);
	$raw = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response), true);
	if (is_array($raw['appnews']['newsitems'] ?? null)) {
		$posts = [];
		foreach ($raw['appnews']['newsitems'] as $item) {
			$date = (int) ($item['date'] ?? 0);
			if (($item['feedname'] ?? '') === 'steam_community_announcements' && preg_match('/^\d{1,24}$/', (string) ($item['gid'] ?? '')) && is_string($item['title'] ?? null) && trim($item['title']) && $date > 0 && $date <= time() && is_string($item['url'] ?? null) && gn_is_official_news_url($item['url'])) {
				$posts[] = ['id' => $app_id . ':' . $item['gid'], 'game' => $app['name'], 'title' => mb_substr(trim($item['title']), 0, 240), 'url' => $item['url'], 'publishedAt' => gmdate('c', $date)];
			}
		}
		usort($posts, fn($a, $b) => strtotime($b['publishedAt']) <=> strtotime($a['publishedAt']));
		$posts = array_slice($posts, 0, 4);
	}

	$now = gmdate('Y-m-d\TH:i:s.v\Z');
	$watch = [
		'appId' => $app_id,
		'name' => $app['name'],
		'storeUrl' => $app['storeUrl'],
		'comingSoon' => $details['comingSoon'] ?? $saved['comingSoon'],
		'releaseDate' => $details['releaseDate'] ?? $saved['releaseDate'],
		'platforms' => $details['platforms'] ?? array_values(array_intersect($saved['platforms'], ['windows', 'mac', 'linux'])),
		'free' => $details['free'] ?? $saved['free'],
		'checkedAt' => $details ? $now : $saved['checkedAt'],
		'listingStale' => !$details,
		'posts' => $posts ?? $saved_posts,
		'postsCheckedAt' => $posts !== null ? $now : $snapshot['checkedAt'],
		'postsStale' => $posts === null,
	];
	set_transient("gn_steam_watch_$app_id", $watch, ($details && $posts !== null) ? 15 * MINUTE_IN_SECONDS : MINUTE_IN_SECONDS);
	return $watch;
}

add_action('parse_request', function () {
	$path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
	if (!preg_match('#^/api/steam-listing/(\d{1,10})\.json$#', $path, $m)) {
		return;
	}
	$watch = gn_steam_watch((int) $m[1]);
	header('Content-Type: application/json; charset=utf-8');
	header('X-Content-Type-Options: nosniff');
	header('X-Robots-Tag: noindex');
	if (!$watch) {
		status_header(404);
		echo wp_json_encode(['error' => 'Unknown listing']);
		exit;
	}
	$stale = $watch['listingStale'] || $watch['postsStale'];
	header('Cache-Control: ' . ($stale ? 'public, max-age=60' : 'public, max-age=60, s-maxage=900'));
	status_header(200);
	echo wp_json_encode($watch, JSON_UNESCAPED_SLASHES);
	exit;
}, 1);
