<?php
/**
 * Template Name: Release calendar
 *
 * /blog: the PC release calendar, same sections and ordering rules as src/pages/blog.astro.
 * Every list is built from the articles' game details, so it updates as articles are edited.
 */
get_header();

$articles = gn_all_articles(); // Newest first.
$news = array_values(array_filter($articles, fn($p) => gn_article_type($p->ID) === 'news'));
$upcoming = array_values(array_filter($news, fn($p) => !gn_is_released($p->ID)));
$dated = array_values(array_filter($upcoming, fn($p) => gn_release_date($p->ID)));
usort($dated, fn($a, $b) => gn_release_date($a->ID) <=> gn_release_date($b->ID)); // Stable: ties keep newest-first.

// Rough order for announced windows: a named month or quarter first, then "Late YEAR", then a bare year, then nothing announced.
$window_order = function (string $window): float {
	$text = strtolower($window);
	$year = preg_match('/20\d\d/', $text, $m) ? (int) $m[0] : 9999;
	$months = ['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'];
	$month = -1;
	foreach ($months as $i => $name) {
		if (str_contains($text, $name)) {
			$month = $i;
			break;
		}
	}
	$quarter = preg_match('/q([1-4])/', $text, $q) ? (int) $q[1] : 0;
	$within = $month >= 0 ? $month : ($quarter ? ($quarter - 1) * 3 + 1 : (str_contains($text, 'late') ? 9 : (str_contains($text, 'early') ? 1 : 11.5)));
	return $year * 12 + $within;
};
$undated = array_values(array_filter($upcoming, fn($p) => !gn_release_date($p->ID)));
usort($undated, fn($a, $b) => $window_order((string) gn_meta($a->ID, 'gn_release_window')) <=> $window_order((string) gn_meta($b->ID, 'gn_release_window')));
$released = array_values(array_filter($news, fn($p) => gn_is_released($p->ID)));
$guides = array_values(array_filter($articles, fn($p) => gn_article_type($p->ID) !== 'news'));

$last_checked = null;
foreach ($upcoming as $p) {
	$d = gn_updated_date($p) ?? gn_publish_date($p);
	if (!$last_checked || $d > $last_checked) {
		$last_checked = $d;
	}
}
$changes = [];
foreach ($news as $p) {
	foreach (gn_date_changes($p->ID) as $change) {
		$changes[] = ['post' => $p, 'change' => $change];
	}
}
usort($changes, fn($a, $b) => $b['change']['announced'] <=> $a['change']['announced']);

$game = fn($p) => esc_html(gn_meta($p->ID, 'gn_game_name') ?: get_the_title($p));
$sentence = fn(string $text) => $text ? ucfirst($text) : '';
$platforms = fn($p) => esc_html(implode(' · ', (array) gn_meta($p->ID, 'gn_platforms', [])) ?: 'See article');
$heading = 'PC game release dates, 2026–2027.';

$row = function ($p, string $first) use ($game, $platforms, $sentence) {
	$moved = gn_date_changes($p->ID) ? '<span class="moved">Date changed</span>' : '';
	return sprintf('<tr><td class="date">%s</td><th scope="row" class="game"><a href="%s">%s</a>%s</th><td class="platforms">%s</td><td class="source">%s</td></tr>', $first, esc_url(gn_path($p)), $game($p), $moved, $platforms($p), esc_html($sentence((string) gn_meta($p->ID, 'gn_release_date_note'))));
};

ob_start();
?>
<div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:grid lg:grid-cols-[minmax(0,1fr)_160px] lg:gap-10">
<section class="min-w-0">
{{breadcrumbs}}
<p class="editorial-kicker text-brand-700">Release calendar</p>
<h1 class="mt-4 text-4xl font-bold tracking-tight sm:text-5xl"><?php echo esc_html($heading); ?></h1>
<p class="mt-4 max-w-2xl leading-7 text-ink-muted">Every upcoming game we cover, in release order. A date is listed only when the official Steam page or the publisher gives a calendar day; otherwise you see the announced window. Platforms are the ones we could confirm from official sources. Each row links to the full article with sources.<?php if ($last_checked) : ?> Latest check: <strong class="text-ink"><?php echo esc_html(gn_format_date($last_checked)); ?></strong>.<?php endif; ?></p>
<p class="mt-3 max-w-2xl text-sm leading-6 text-ink-muted">Will your PC run them? <a class="underline text-brand-700" href="/pc-requirements">Compare the PC requirements</a>. Games you can install now are on <a class="underline text-brand-700" href="/games">popular PC games</a>.</p>
<h2 id="dated" class="mt-10 text-2xl font-semibold tracking-tight text-ink">Confirmed release dates</h2>
<table class="calendar mt-5"><thead><tr><th scope="col">Date</th><th scope="col">Game</th><th scope="col">Platforms</th><th scope="col">Source</th></tr></thead><tbody>
<?php foreach ($dated as $p) { $d = gn_release_date($p->ID); echo $row($p, sprintf('<time datetime="%s">%s</time>', esc_attr($d->format('Y-m-d')), esc_html(gn_format_date($d)))); } ?>
</tbody></table>
<?php if ($undated) : ?>
<h2 id="window" class="mt-12 text-2xl font-semibold tracking-tight text-ink">Announced window, no day yet</h2>
<table class="calendar mt-5"><thead><tr><th scope="col">Window</th><th scope="col">Game</th><th scope="col">Platforms</th><th scope="col">Source</th></tr></thead><tbody>
<?php foreach ($undated as $p) { echo $row($p, esc_html(gn_meta($p->ID, 'gn_release_window', 'To be announced'))); } ?>
</tbody></table>
<?php endif; ?>
<?php if ($changes) : ?>
<section class="mt-12" aria-labelledby="changes"><h2 id="changes" class="text-2xl font-semibold tracking-tight text-ink">Date changes</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">Delays and earlier launches, each with the official announcement it came from.</p><ul class="mt-5 space-y-3 leading-7">
<?php foreach ($changes as $c) : ?><li><strong class="text-ink"><?php echo esc_html(gn_format_date($c['change']['announced'])); ?></strong> — <a class="font-semibold text-brand-700 underline" href="<?php echo esc_url(gn_path($c['post'])); ?>"><?php echo $game($c['post']); ?></a>: <?php echo esc_html($c['change']['change']); ?> (<a class="underline" href="<?php echo esc_url($c['change']['sourceUrl']); ?>" rel="noopener"><?php echo esc_html($c['change']['sourceName']); ?></a>).</li><?php endforeach; ?>
</ul></section>
<?php endif; ?>
<?php if ($released) : ?><section class="mt-14" aria-labelledby="recently-released"><h2 id="recently-released" class="text-2xl font-semibold tracking-tight text-ink">Recently released</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">These games have left the calendar. Each article was updated with the official release details.</p><div class="mt-6 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">{{released}}</div></section><?php endif; ?>
<?php if ($guides) : ?><section class="mt-14" aria-labelledby="guides"><h2 id="guides" class="text-2xl font-semibold tracking-tight text-ink">Guides and checklists</h2><div class="mt-6 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">{{guides}}</div></section><?php endif; ?>
</section>
{{sidebar}}
</div>
<?php
$page = gn_cid(trim(ob_get_clean()), 'nzwlcmrj');
ob_start();
gn_breadcrumbs([['label' => 'Upcoming games']]);
$breadcrumbs = ob_get_clean();
echo str_replace(
	['{{breadcrumbs}}', '{{released}}', '{{guides}}', '{{sidebar}}'],
	[$breadcrumbs, implode('', array_map(fn($p) => gn_article_card($p, false), $released)), implode('', array_map('gn_article_card', $guides)), gn_ad_sidebar()],
	$page
);

$listed = array_merge($dated, $undated);
gn_json_ld(array_filter([
	'@context' => 'https://schema.org',
	'@type' => 'CollectionPage',
	'name' => $heading,
	'description' => gn_seo_context()['description'],
	'url' => home_url('/blog'),
	'dateModified' => $last_checked ? $last_checked->format('Y-m-d\TH:i:s.v\Z') : null,
	'mainEntity' => ['@type' => 'ItemList', 'itemListOrder' => 'https://schema.org/ItemListOrderAscending', 'itemListElement' => array_map(fn($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => gn_meta($p->ID, 'gn_game_name') ?: get_the_title($p), 'url' => home_url(gn_path($p))], $listed, array_keys($listed))],
]));
get_footer();
