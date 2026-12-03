<?php
/**
 * "Game details" box on the article editor and "App details" box on games/apps, so editors can
 * fill in the release calendar data without touching code.
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('add_meta_boxes', function () {
	add_meta_box('gn-game-details', 'Game details (release calendar, trailer, Steam)', 'gn_render_article_box', 'post', 'normal', 'high');
	add_meta_box('gn-app-details', 'App details', 'gn_render_app_box', 'gn_app', 'normal', 'high');
});

function gn_field_row(string $label, string $input, string $help = ''): void {
	echo '<p style="margin:0 0 14px"><label style="display:block;font-weight:600;margin-bottom:4px">' . esc_html($label) . '</label>' . $input;
	if ($help) {
		echo '<span style="display:block;color:#646970;font-size:12px;margin-top:3px">' . esc_html($help) . '</span>';
	}
	echo '</p>';
}

function gn_text(string $name, $value, string $placeholder = '', string $type = 'text'): string {
	return sprintf('<input type="%s" name="%s" value="%s" placeholder="%s" class="widefat">', esc_attr($type), esc_attr($name), esc_attr((string) $value), esc_attr($placeholder));
}

function gn_render_article_box(WP_Post $post): void {
	wp_nonce_field('gn_save_details', 'gn_details_nonce');
	$m = fn($key, $default = '') => gn_meta($post->ID, $key, $default);
	$type = $m('gn_type', 'news');

	$types = '';
	foreach (['news' => 'News / upcoming game', 'review' => 'Review', 'tutorial' => 'Tutorial', 'troubleshooting' => 'Troubleshooting'] as $value => $label) {
		$types .= sprintf('<option value="%s"%s>%s</option>', esc_attr($value), selected($type, $value, false), esc_html($label));
	}
	gn_field_row('Article type', '<select name="gn_type" class="widefat">' . $types . '</select>');
	gn_field_row('Game name', gn_text('gn_game_name', $m('gn_game_name'), 'GTA VI'), 'Shown in the release calendar and sidebars.');
	gn_field_row('Release date', gn_text('gn_release_date', $m('gn_release_date'), '', 'date'), 'Only an official day. Leave empty if only a window is announced.');
	gn_field_row('Release window', gn_text('gn_release_window', $m('gn_release_window'), 'Late 2027'), 'When there is no day yet: "April 2027", "Late 2027", "To be announced".');
	gn_field_row('Date note', gn_text('gn_release_date_note', $m('gn_release_date_note'), 'confirmed on Steam, checked 18 November 2026'));
	gn_field_row('Already released', sprintf('<label><input type="checkbox" name="gn_released" value="1"%s> The game is out</label>', checked((bool) $m('gn_released', false), true, false)), 'Also automatic once the release date has passed.');
	gn_field_row('Platforms', sprintf('<textarea name="gn_platforms" rows="3" class="widefat" placeholder="PC (Steam, Epic)">%s</textarea>', esc_textarea(implode("\n", (array) $m('gn_platforms', [])))), 'One per line. Only platforms the article confirms.');

	$changes = array_map(fn($c) => implode(' | ', [$c['announced'] ?? '', $c['change'] ?? '', $c['sourceName'] ?? '', $c['sourceUrl'] ?? '']), (array) $m('gn_date_changes', []));
	gn_field_row('Official date changes', sprintf('<textarea name="gn_date_changes" rows="4" class="widefat code" placeholder="2025-11-06 | Delayed from May 26, 2026 to November 19, 2026 | Rockstar Newswire | https://...">%s</textarea>', esc_textarea(implode("\n", $changes))), 'One per line: date | what changed | source name | source URL. Only changes with a dated official source.');

	$trailer = (array) $m('gn_trailer', []);
	gn_field_row('Official trailer', gn_text('gn_trailer_id', $trailer['youtubeId'] ?? '', 'YouTube video ID, 11 characters') . '<br>' . gn_text('gn_trailer_title', $trailer['title'] ?? '', 'Trailer title') . '<br>' . gn_text('gn_trailer_channel', $trailer['channel'] ?? '', 'Publisher channel name'), 'Only a video on the publisher\'s own YouTube channel.');
	gn_field_row('Steam app IDs', gn_text('gn_steam_app_ids', implode(', ', (array) $m('gn_steam_app_ids', [])), '3240220'), 'Up to 3, comma-separated. Shows Steam\'s official store widget.');
	gn_field_row('"Updated" date', gn_text('gn_updated_date', $m('gn_updated_date'), '', 'date'), 'Set this when you change the facts in the article.');
	gn_field_row('Cover image credit', gn_text('gn_cover_credit', $m('gn_cover_credit')));
	gn_field_row('Cover image source URL', gn_text('gn_cover_source', $m('gn_cover_source'), 'https://', 'url'));
	gn_field_row('Related game/app (slug)', gn_text('gn_related_app', $m('gn_related_app'), 'cyberpunk-2077'));
}

function gn_render_app_box(WP_Post $post): void {
	wp_nonce_field('gn_save_details', 'gn_details_nonce');
	$m = fn($key, $default = '') => gn_meta($post->ID, $key, $default);
	gn_field_row('Category', gn_text('gn_app_category', $m('gn_app_category', 'games'), 'games'));
	gn_field_row('Developer / publisher', gn_text('gn_app_developer', $m('gn_app_developer')));
	gn_field_row('Official link', gn_text('gn_app_official_link', $m('gn_app_official_link'), 'https://store.steampowered.com/app/...', 'url'));
	gn_field_row('Platforms', gn_text('gn_app_platforms', implode(', ', (array) $m('gn_app_platforms', [])), 'windows, macos'), 'Comma-separated: android, ios, windows, macos, linux, web.');
	gn_field_row('Current version', gn_text('gn_app_current_version', $m('gn_app_current_version')));
	gn_field_row('Last updated', gn_text('gn_app_last_updated', $m('gn_app_last_updated'), '', 'date'));
	gn_field_row('File size', gn_text('gn_app_file_size', $m('gn_app_file_size')));
	gn_field_row('Cover image credit', gn_text('gn_cover_credit', $m('gn_cover_credit')));
	gn_field_row('Cover image source URL', gn_text('gn_cover_source', $m('gn_cover_source'), 'https://', 'url'));
}

add_action('save_post', function (int $post_id, WP_Post $post) {
	if (!isset($_POST['gn_details_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['gn_details_nonce'])), 'gn_save_details')) {
		return;
	}
	if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
		return;
	}
	$in = fn($key) => isset($_POST[$key]) ? trim(sanitize_text_field(wp_unslash($_POST[$key]))) : '';
	$date = fn($key) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $in($key)) ? $in($key) : '';
	$set = function ($key, $value) use ($post_id) {
		if ($value === '' || $value === [] || $value === null) {
			delete_post_meta($post_id, $key);
		} else {
			update_post_meta($post_id, $key, $value);
		}
	};

	if ($post->post_type === 'post') {
		$set('gn_type', in_array($in('gn_type'), ['news', 'review', 'tutorial', 'troubleshooting'], true) ? $in('gn_type') : 'news');
		foreach (['gn_game_name', 'gn_release_window', 'gn_release_date_note', 'gn_cover_credit', 'gn_related_app'] as $key) {
			$set($key, $in($key));
		}
		$set('gn_release_date', $date('gn_release_date'));
		$set('gn_updated_date', $date('gn_updated_date'));
		$set('gn_cover_source', esc_url_raw($in('gn_cover_source')));
		$set('gn_released', !empty($_POST['gn_released']) ? true : '');
		$lines = fn($key) => array_values(array_filter(array_map('trim', explode("\n", sanitize_textarea_field(wp_unslash($_POST[$key] ?? '')))), 'strlen'));
		$set('gn_platforms', $lines('gn_platforms'));
		$changes = [];
		foreach ($lines('gn_date_changes') as $line) {
			$parts = array_map('trim', explode('|', $line));
			if (count($parts) >= 4 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $parts[0])) {
				$changes[] = ['announced' => $parts[0], 'change' => $parts[1], 'sourceName' => $parts[2], 'sourceUrl' => esc_url_raw($parts[3])];
			}
		}
		$set('gn_date_changes', $changes);
		$id = $in('gn_trailer_id');
		$set('gn_trailer', preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? ['youtubeId' => $id, 'title' => $in('gn_trailer_title'), 'channel' => $in('gn_trailer_channel')] : '');
		$ids = array_slice(array_values(array_filter(array_map('intval', preg_split('/[\s,]+/', $in('gn_steam_app_ids'))))), 0, 3);
		$set('gn_steam_app_ids', $ids);
	}

	if ($post->post_type === 'gn_app') {
		foreach (['gn_app_category', 'gn_app_developer', 'gn_app_current_version', 'gn_app_file_size', 'gn_cover_credit'] as $key) {
			$set($key, $in($key));
		}
		$set('gn_app_official_link', esc_url_raw($in('gn_app_official_link')));
		$set('gn_cover_source', esc_url_raw($in('gn_cover_source')));
		$set('gn_app_last_updated', $date('gn_app_last_updated'));
		$platforms = array_values(array_intersect(array_map('trim', explode(',', strtolower($in('gn_app_platforms')))), ['android', 'ios', 'windows', 'macos', 'linux', 'web']));
		$set('gn_app_platforms', $platforms);
	}
}, 10, 2);
