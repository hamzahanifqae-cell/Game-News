<?php
/**
 * Template helpers. Each one outputs the same markup as the Astro component named in its comment,
 * including the data-astro-cid-* attributes the compiled CSS uses for scoped styles.
 */

if (!defined('ABSPATH')) {
	exit;
}

const GN_TYPE_PATHS = ['review' => 'reviews', 'tutorial' => 'tutorials', 'troubleshooting' => 'troubleshooting', 'news' => 'news'];

/** Root-relative URL of an article or app, without trailing slash (as on the Astro site). */
function gn_path($post): string {
	$post = get_post($post);
	return untrailingslashit((string) wp_parse_url(get_permalink($post), PHP_URL_PATH));
}

/** Logo.astro */
function gn_logo(): string {
	return '<span class="inline-flex items-center gap-2.5 "><svg width="34" height="34" viewBox="0 0 34 34" fill="none" aria-hidden="true"><rect width="34" height="34" rx="10" fill="#4b52d8"></rect><text x="15.5" y="24" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-weight="800" font-size="19" fill="white">G</text><circle cx="26" cy="9" r="3.2" fill="#c9f477"></circle></svg><span style="font-family: var(--font-heading)" class="text-[1.6rem] font-bold leading-none tracking-[-.04em] text-ink">GameNews<span class="text-brand-600">.</span></span></span>';
}

/** Which primary nav item is active (Header.astro). */
function gn_nav_state(): array {
	$games = is_page('games') || (is_singular('gn_app') && gn_meta(get_the_ID(), 'gn_app_category', 'games') === 'games');
	$journal = is_page('blog') || is_singular('post') || is_category() || is_archive();
	return ['games' => $games, 'journal' => $journal && !$games];
}

/** Header search index (HeaderSearch.astro): games, articles, and saved Steam announcements. */
function gn_header_search_data(): void {
	$entries = [];
	$feed = get_option('gn_steam_news_last');
	if (!is_array($feed) && function_exists('gn_fetch_news_feed')) {
		$feed = json_decode((string) @file_get_contents(WP_PLUGIN_DIR . '/gamenews-core/data/news-snapshot.json'), true);
	}
	foreach (($feed['items'] ?? []) as $item) {
		$entries[] = ['title' => $item['title'], 'description' => $item['game'], 'url' => $item['url'], 'type' => 'update'];
	}
	foreach (get_posts(['post_type' => 'gn_app', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']) as $app) {
		$entries[] = ['title' => get_the_title($app), 'description' => get_the_excerpt($app), 'url' => gn_path($app), 'type' => 'game'];
	}
	foreach (function_exists('gn_all_articles') ? gn_all_articles() : [] as $post) {
		$entries[] = ['title' => get_the_title($post), 'description' => get_the_excerpt($post), 'url' => gn_path($post), 'type' => 'news'];
	}
	echo '<script id="header-search-data" type="application/json">' . wp_json_encode(['entries' => $entries, 'production' => true], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
}

/** Breadcrumbs.astro, with its BreadcrumbList JSON-LD. */
function gn_breadcrumbs(array $items): void {
	$crumbs = array_merge([['label' => 'Home', 'href' => '/']], $items);
	echo '<nav aria-label="Breadcrumb" class="mb-6 text-sm text-ink-muted" data-pagefind-ignore><ol class="flex flex-wrap items-center gap-1.5">';
	$last = count($crumbs) - 1;
	$list = [];
	foreach ($crumbs as $i => $item) {
		echo '<li class="flex items-center gap-1.5">';
		if (!empty($item['href'])) {
			printf('<a href="%s" class="hover:text-brand-700">%s</a>', esc_url($item['href']), esc_html($item['label']));
		} else {
			printf('<span aria-current="page" class="text-ink">%s</span>', esc_html($item['label']));
		}
		if ($i < $last) {
			echo '<span aria-hidden="true" class="text-line">/</span>';
		}
		echo '</li>';
		$here = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
		$list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $item['label'], 'item' => home_url(untrailingslashit($item['href'] ?? $here) ?: '/')];
	}
	echo '</ol></nav>';
	gn_json_ld(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list]);
}

function gn_json_ld(array $data): void {
	echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
}

/** TypeBadge.astro */
function gn_type_badge(string $type, bool $released = false, string $class = ''): string {
	$labels = ['news' => 'Upcoming', 'review' => 'Review', 'tutorial' => 'Tutorial', 'troubleshooting' => 'Troubleshooting'];
	$styles = ['news' => 'text-brand-700', 'review' => 'text-brand-700', 'tutorial' => 'text-accent-600', 'troubleshooting' => 'text-ink-muted'];
	$label = $type === 'news' && $released ? 'Game news' : ($labels[$type] ?? 'Upcoming');
	return sprintf('<span class="inline-flex items-center text-[12px] uppercase tracking-[.13em] font-semibold %s %s">%s</span>', esc_attr($styles[$type] ?? ''), esc_attr($class), esc_html($label));
}

/** Featured image tag with the alt text stored on the image. */
function gn_cover_img($post, string $size, string $class, array $extra = []): string {
	$id = get_post_thumbnail_id($post);
	if (!$id) {
		return '';
	}
	return wp_get_attachment_image($id, $size, false, array_merge(['class' => $class, 'loading' => 'lazy', 'decoding' => 'async'], $extra));
}

/** ArticleCard.astro */
function gn_article_card(WP_Post $post, bool $show_image = true): string {
	$type = gn_article_type($post->ID);
	$href = gn_path($post);
	$updated = gn_updated_date($post);
	$published = gn_publish_date($post);
	$shown = $updated ?? $published;
	$label = $updated ? 'Updated ' . gn_format_date($updated) : gn_format_date($published);
	$title_attr = $updated ? ' title="First published ' . esc_attr(gn_format_date($published)) . '"' : '';
	$html = '<article class="story-card group flex flex-col">';
	if ($show_image && has_post_thumbnail($post)) {
		$html .= sprintf('<a href="%s" class="mb-5 block aspect-[16/10] overflow-hidden rounded-sm bg-slate-100" tabindex="-1" aria-hidden="true" data-type="%s">%s</a>', esc_url($href), esc_attr($type), gn_cover_img($post, 'gn-card', 'h-full w-full object-contain bg-surface'));
	}
	$html .= '<div class="flex flex-1 flex-col"><div class="mb-3 flex flex-wrap items-center gap-3">' . gn_type_badge($type, gn_is_released($post->ID)) . '<span class="text-[13px] text-ink-muted">Games</span></div>';
	$html .= sprintf('<h3 class="font-serif text-2xl font-medium leading-[1.2] tracking-tight text-ink"><a href="%s" class="hover:text-brand-700">%s</a></h3>', esc_url($href), esc_html(get_the_title($post)));
	$html .= sprintf('<p class="mt-3 line-clamp-3 flex-1 text-[15px] leading-relaxed text-ink-muted">%s</p>', esc_html(get_the_excerpt($post)));
	$html .= sprintf('<div class="mt-5 flex items-center justify-between"><time datetime="%s"%s class="text-[13px] text-ink-muted">%s</time><span aria-hidden="true" class="text-brand-600">↗</span></div></div></article>', esc_attr($shown->format('c')), $title_attr, esc_html($label));
	return $html;
}

/** H2 sections of the article body that have an id, for the contents lists. */
function gn_content_sections(string $html): array {
	preg_match_all('#<h2[^>]*\sid="([^"]+)"[^>]*>(.*?)</h2>#si', $html, $m, PREG_SET_ORDER);
	return array_map(fn($x) => ['slug' => $x[1], 'text' => trim(wp_strip_all_tags($x[2]))], $m);
}

/** TableOfContents.astro, inline variant (below 1280px). */
function gn_toc_inline(array $sections): string {
	if (count($sections) < 3) {
		return '';
	}
	$items = implode('', array_map(fn($s) => sprintf('<li><a href="#%s" class="text-brand-600 hover:text-brand-700 hover:underline">%s</a></li>', esc_attr($s['slug']), esc_html($s['text'])), $sections));
	return gn_cid('<nav aria-label="Table of contents" class="mb-10 border-y border-line py-5 xl:hidden" data-pagefind-ignore><h2 class="mb-4 editorial-kicker text-ink-muted">In this article</h2><ol class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">' . $items . '</ol></nav>', 'p33bl5ka');
}

/** TableOfContents.astro, rail variant (from 1280px, left column). */
function gn_toc_rail(array $sections): string {
	if (count($sections) < 3) {
		return '';
	}
	$c = 'data-astro-cid-p33bl5ka';
	$items = implode('', array_map(fn($s) => sprintf('<li %3$s><a href="#%1$s" data-toc-link="%1$s" %3$s>%2$s</a></li>', esc_attr($s['slug']), esc_html($s['text']), $c), $sections));
	return "<nav aria-label=\"Table of contents\" class=\"toc-rail\" data-pagefind-ignore $c><h2 class=\"toc-rail-title\" $c>In this article</h2><ol class=\"toc-rail-list\" $c>$items</ol><a href=\"#top\" class=\"toc-rail-top\" $c>↑ Back to top</a></nav>";
}

/** TrailerEmbed.astro */
function gn_trailer_embed(array $t): string {
	$c = 'data-astro-cid-3djbilij';
	$id = $t['youtubeId'];
	$fallback = "https://i.ytimg.com/vi/{$id}/hqdefault.jpg";
	$use_fallback = "if(this.dataset.fallback&&this.currentSrc!==this.dataset.fallback){var s=this.parentNode.querySelector('source');if(s)s.remove();this.src=this.dataset.fallback;}";
	return sprintf(
		'<figure class="trailer mt-7" data-pagefind-ignore %1$s><div class="trailer-frame" %1$s><button type="button" class="trailer-play" data-embed-src="%2$s" data-title="%3$s" aria-label="Play the official trailer: %3$s" %1$s><picture %1$s><source srcset="https://i.ytimg.com/vi_webp/%4$s/maxresdefault.webp" type="image/webp" %1$s><img src="https://i.ytimg.com/vi/%4$s/maxresdefault.jpg" alt="" width="1280" height="720" decoding="async" fetchpriority="high" data-fallback="%5$s" onerror="%6$s" onload="if(this.naturalWidth&lt;=120){%6$s}" %1$s></picture><span class="trailer-badge" aria-hidden="true" %1$s><svg viewBox="0 0 68 48" width="68" height="48" %1$s><path d="M66.5 7.7a8.6 8.6 0 0 0-6-6C55.2.2 34 .2 34 .2s-21.2 0-26.5 1.5a8.6 8.6 0 0 0-6 6C0 13 0 24 0 24s0 11 1.5 16.3a8.6 8.6 0 0 0 6 6C12.8 47.8 34 47.8 34 47.8s21.2 0 26.5-1.5a8.6 8.6 0 0 0 6-6C68 35 68 24 68 24s0-11-1.5-16.3Z" fill="#000" fill-opacity=".8" %1$s></path><path d="m27 34 18-10-18-10v20Z" fill="#fff" %1$s></path></svg></span><span class="trailer-label" %1$s>Watch the official trailer</span></button></div><figcaption class="mt-2 text-xs leading-5 text-ink-muted" %1$s>Official trailer: <span class="text-ink" %1$s>%3$s</span>, from the %7$s YouTube channel. <a href="https://www.youtube.com/watch?v=%4$s" target="_blank" rel="noopener noreferrer" class="underline" %1$s>Watch on YouTube</a></figcaption></figure>',
		$c,
		esc_url("https://www.youtube-nocookie.com/embed/{$id}?autoplay=1&rel=0"),
		esc_attr($t['title']),
		esc_attr($id),
		esc_url($fallback),
		esc_attr($use_fallback),
		esc_html($t['channel'])
	);
}

/** DateHistory.astro */
function gn_date_history(WP_Post $post): string {
	$id = $post->ID;
	$changes = gn_date_changes($id);
	$window = gn_meta($id, 'gn_release_window', 'To be announced');
	$note_text = (string) gn_meta($id, 'gn_release_date_note');
	$date = gn_release_date($id);
	$repeats = !$date && $note_text && str_starts_with(strtolower($note_text), strtolower($window));
	$note = $note_text && !$repeats ? ' (' . $note_text . ')' : '';
	if ($repeats) {
		$current = ['Current window', ucfirst($note_text)];
	} elseif (gn_is_released($id) && $date) {
		$current = ['Released', gn_format_date($date)];
	} elseif ($date) {
		$current = ['Current date', gn_format_date($date)];
	} else {
		$current = ['Current window', $window];
	}
	$html = '<section class="date-history mt-10 rounded-lg border border-line bg-surface p-5 sm:p-6" aria-labelledby="date-history"><h2 id="date-history" class="text-xl font-semibold tracking-tight text-ink">Release date history</h2>';
	$html .= sprintf('<p class="mt-3 leading-7 text-ink"><strong>%s:</strong> %s<span class="text-ink-muted">%s</span></p>', esc_html($current[0]), esc_html($current[1]), esc_html($note));
	if ($changes) {
		$html .= '<ol class="mt-4 space-y-3 border-l-2 border-line pl-4 leading-7">';
		foreach ($changes as $c) {
			$html .= sprintf('<li><time class="font-semibold text-ink" datetime="%s">%s</time><span class="text-ink">: %s.</span> <span class="text-ink-muted">Source: <a class="underline text-brand-700" href="%s" rel="noopener">%s</a>.</span></li>', esc_attr($c['announced']->format('Y-m-d')), esc_html(gn_format_date($c['announced'])), esc_html($c['change']), esc_url($c['sourceUrl']), esc_html($c['sourceName']));
		}
		$html .= '</ol>';
	} else {
		$html .= sprintf('<p class="mt-3 leading-7 text-ink-muted">No official date change since GameNews started covering this game on %s.</p>', esc_html(gn_format_date(gn_publish_date($post))));
	}
	$html .= '<p class="mt-4 text-sm leading-6 text-ink-muted">We re-check the date against Steam and the publisher and record every official change here. All dates: <a class="underline text-brand-700" href="/blog">PC release calendar</a>. Compare specs: <a class="underline text-brand-700" href="/pc-requirements">PC requirements for upcoming games</a>.</p></section>';
	return $html;
}

/** SteamWidget.astro */
function gn_steam_widgets(array $ids): string {
	$c = 'data-astro-cid-fnipxcgp';
	$html = sprintf('<section class="steam-widgets mt-10" aria-labelledby="steam-widgets-heading" data-pagefind-ignore %s><h2 id="steam-widgets-heading" class="mb-3 text-sm font-semibold uppercase tracking-wide text-ink-muted" %s>%s</h2>', $c, $c, count($ids) > 1 ? 'These games on Steam' : 'This game on Steam');
	foreach ($ids as $app) {
		$html .= sprintf('<div class="steam-widget" %s><iframe src="https://store.steampowered.com/widget/%d/" title="Official Steam store widget" width="646" height="190" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" %s></iframe></div>', $c, (int) $app, $c);
	}
	return $html . sprintf('<p class="mt-1 text-xs leading-5 text-ink-muted" %s>Official Steam store widget, served by Steam. Prices and dates follow Steam.</p></section>', $c);
}

/** ArticleSidebar.astro */
function gn_article_sidebar(int $current): string {
	$c = 'data-astro-cid-5bkytie7';
	$html = "<aside class=\"article-sidebar hidden lg:flex\" aria-label=\"More from GameNews\" data-pagefind-ignore $c>";
	$upcoming = gn_upcoming_dated($current, 5);
	if ($upcoming) {
		$html .= "<section class=\"side-box\" aria-labelledby=\"side-upcoming\" $c><h2 id=\"side-upcoming\" class=\"side-title\" $c>Upcoming release dates</h2><ol class=\"side-list\" $c>";
		foreach ($upcoming as $p) {
			$d = gn_release_date($p->ID);
			$html .= sprintf('<li %1$s><a href="%2$s" class="side-link" %1$s><time class="side-date" datetime="%3$s" %1$s>%4$s</time><span class="side-name" %1$s>%5$s</span></a></li>', $c, esc_url(gn_path($p)), esc_attr($d->format('Y-m-d')), esc_html($d->format('j M Y')), esc_html(gn_game_name($p->ID)));
		}
		$html .= "</ol><a href=\"/blog\" class=\"side-more\" $c>All release dates →</a></section>";
	}
	$html .= gn_ad_banner('skyscraper160x300', 'wide');
	$latest = array_slice(array_values(array_filter(gn_all_articles(), fn($p) => $p->ID !== $current)), 0, 5);
	if ($latest) {
		$html .= "<section class=\"side-box\" aria-labelledby=\"side-latest\" $c><h2 id=\"side-latest\" class=\"side-title\" $c>Latest on GameNews</h2><ol class=\"side-list\" $c>";
		foreach ($latest as $p) {
			$html .= sprintf('<li %1$s><a href="%2$s" class="side-link" %1$s><span class="side-name side-name--title" %1$s>%3$s</span><span class="side-date" %1$s>%4$s</span></a></li>', $c, esc_url(gn_path($p)), esc_html(get_the_title($p)), esc_html(gn_format_date(gn_updated_date($p) ?? gn_publish_date($p))));
		}
		$html .= '</ol></section>';
	}
	return $html . "<div class=\"side-sticky-area\" $c><div class=\"side-sticky\" $c>" . gn_ad_banner('skyscraper160x600', 'wide') . '</div></div></aside>';
}

/** Adds an Astro scope attribute (data-astro-cid-…) to every opening tag in a block of markup. */
function gn_cid(string $html, string $cid): string {
	return preg_replace('#<([a-z][a-z0-9]*)(\s[^>]*?)?(/?)>#i', '<$1$2 data-astro-cid-' . $cid . '$3>', $html);
}

const GN_PLATFORM_LABELS = ['android' => 'Android', 'ios' => 'iOS', 'windows' => 'Windows', 'macos' => 'macOS', 'linux' => 'Linux', 'web' => 'Web'];

/** AppCard.astro */
function gn_app_card(WP_Post $app): string {
	$href = gn_path($app);
	$developer = gn_meta($app->ID, 'gn_app_developer');
	$is_game = gn_meta($app->ID, 'gn_app_category', 'games') === 'games';
	$html = '<article class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-white p-4 shadow-sm">';
	if (has_post_thumbnail($app)) {
		$html .= sprintf('<a href="%s" class="block aspect-[16/10] overflow-hidden bg-slate-100" tabindex="-1">%s</a>', esc_url($href), gn_cover_img($app, 'gn-card', 'h-full w-full object-contain bg-surface transition-transform duration-200 group-hover:scale-[1.03]'));
	}
	$html .= '<div class="flex flex-1 flex-col gap-2.5' . (has_post_thumbnail($app) ? ' pt-5' : '') . '"><span class="text-[13px] font-medium text-ink-muted">Games</span>';
	$html .= sprintf('<h3 class="font-sans text-xl font-semibold leading-snug text-ink"><a href="%s" class="transition-colors hover:text-brand-700">%s</a></h3>', esc_url($href), esc_html(get_the_title($app)));
	$html .= sprintf('<p class="line-clamp-2 flex-1 text-15 leading-relaxed text-ink-muted">%s</p>', esc_html(get_the_excerpt($app)));
	if ($developer) {
		$html .= sprintf('<p class="text-[13px] text-ink-muted/80">by %s</p>', esc_html($developer));
	}
	if ($is_game) {
		$html .= sprintf('<a href="%s" target="_blank" rel="noopener noreferrer" class="btn-primary mt-3">Open the official Steam page <span aria-hidden="true">↗</span><span class="sr-only"> (official store, opens in a new tab)</span></a>', esc_url(gn_meta($app->ID, 'gn_app_official_link')));
	}
	return $html . '</div></article>';
}

/** Published games in the "games" category, alphabetical by slug (the Astro collection order). */
function gn_games(): array {
	$games = get_posts(['post_type' => 'gn_app', 'numberposts' => -1, 'orderby' => 'name', 'order' => 'ASC']);
	return array_values(array_filter($games, fn($g) => gn_meta($g->ID, 'gn_app_category', 'games') === 'games'));
}

/** AdSidebar.astro: 160x600 that stays in view, then 160x300. */
function gn_ad_sidebar(): string {
	$c = 'data-astro-cid-rg3hs2eh';
	return "<aside class=\"ad-sidebar hidden lg:flex\" aria-label=\"Advertisements\" data-pagefind-ignore $c><div class=\"ad-sidebar-sticky-area\" $c><div class=\"ad-sidebar-sticky\" $c>" . gn_ad_banner('skyscraper160x600', 'wide') . '</div></div>' . gn_ad_banner('skyscraper160x300', 'wide', 'mt-8') . '</aside>';
}
