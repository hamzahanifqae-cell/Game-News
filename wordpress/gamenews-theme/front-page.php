<?php
/**
 * Homepage: same sections and selection rules as src/pages/index.astro.
 * Page-level markup carries the page scope (data-astro-cid-lcdefpme); cards and the GTA spotlight
 * keep their own markup, as on the Astro site.
 */
get_header();

$home_stories = ['fable-watchlist', 'phantom-blade-zero-watchlist', 'the-wolf-among-us-2-watchlist'];
$stories = gn_all_articles();
$by_slug = fn($p) => $p->post_name;

// Upcoming section: chosen stories first, open slots filled with other unreleased news.
$picked = array_values(array_filter($stories, fn($p) => in_array($p->post_name, $home_stories, true) && !gn_is_released($p->ID)));
usort($picked, fn($a, $b) => array_search($a->post_name, $home_stories, true) <=> array_search($b->post_name, $home_stories, true));
$other = array_values(array_filter($stories, fn($p) => gn_article_type($p->ID) === 'news' && !gn_is_released($p->ID) && !in_array($p->post_name, $home_stories, true)));
$articles = array_slice(array_merge($picked, $other), 0, 3);
$released = array_values(array_filter($stories, fn($p) => gn_is_released($p->ID)));

$featured_games = ['gta-v-enhanced', 'cyberpunk-2077', 'red-dead-redemption-2'];
$all_games = gn_games();
$games = array_values(array_filter($all_games, fn($g) => in_array($g->post_name, $featured_games, true)));
usort($games, fn($a, $b) => array_search($a->post_name, $featured_games, true) <=> array_search($b->post_name, $featured_games, true));
$other_games = array_values(array_filter($all_games, fn($g) => !in_array($g->post_name, $featured_games, true)));
usort($other_games, fn($a, $b) => strcmp(get_the_title($a), get_the_title($b)));

$article_ids = array_map(fn($p) => $p->ID, $articles);
$more = array_values(array_filter($stories, fn($p) => !in_array($p->ID, $article_ids, true) && !gn_is_released($p->ID)));
$lead = $articles[0] ?? null;
$rest = array_values(array_filter($articles, fn($p) => $p->ID !== ($lead->ID ?? 0)));
$secondary = $rest[0] ?? null;
$third = null;
foreach ($rest as $p) {
	if ($p->ID !== ($secondary->ID ?? 0)) {
		$third = $p;
		break;
	}
}
$app_story = null;
foreach ($rest as $p) {
	if ($p->ID !== ($secondary->ID ?? 0) && $p->ID !== ($third->ID ?? 0)) {
		$app_story = $p;
		break;
	}
}
$href = fn($p) => esc_url(gn_path($p));
$t = fn($p) => esc_html(get_the_title($p));
$date_line = function ($p) {
	$updated = gn_updated_date($p);
	return $updated ? 'Updated ' . gn_format_date($updated, true) : gn_format_date(gn_publish_date($p), true);
};

$slots = [];
ob_start();
?>
<div class="magazine mx-auto max-w-6xl px-4 sm:px-6">
<nav class="topic-strip" aria-label="Explore topics"><span class="explore-label">EXPLORE</span><a href="/news/gta-vi-release-watchlist">GTA VI</a><a href="/games">PC gaming</a><a href="/blog">Upcoming games</a><a href="/about">How we write</a><a href="/blog" class="all-topics">All stories <span aria-hidden="true">↗</span></a></nav>
{{gta}}
<section class="popular-downloads" aria-label="Popular games"><div class="section-top"><div><p class="section-eyebrow">READY TO PLAY</p><h2>Popular games. Official downloads.</h2></div><a href="/games" class="text-link">All popular games ↗</a></div><div class="grid gap-5 md:grid-cols-3">{{games}}</div>
<?php if ($other_games) : ?><nav class="crawl-links" aria-label="More popular PC games"><?php foreach ($other_games as $g) : ?><a href="<?php echo esc_url(gn_path($g)); ?>"><?php echo esc_html(get_the_title($g)); ?></a><?php endforeach; ?></nav><?php endif; ?>
</section>
<div class="section-top mt-12"><div><p class="section-eyebrow">ON THE HORIZON</p><h2>Upcoming games worth watching.</h2></div><a href="/blog" class="text-link">All upcoming blogs ↗</a></div>
<section class="feature-grid" aria-label="Featured stories">
<?php if ($lead) : $lr = gn_is_released($lead->ID); ?>
<article class="feature-lead no-art"><div class="lead-content"><span class="feature-label lime"><?php echo $lr ? 'NOW RELEASED' : 'ON THE WATCHLIST'; ?></span><p class="feature-category"><?php echo $lr ? 'GAME NEWS / EDITORIAL' : 'UPCOMING / EDITORIAL'; ?></p><h2><a href="<?php echo $href($lead); ?>"><?php echo $t($lead); ?></a></h2><p class="lead-description"><?php echo esc_html(get_the_excerpt($lead)); ?></p><div class="feature-bottom"><span>Editorial feature · <?php echo esc_html($date_line($lead)); ?></span><a href="<?php echo $href($lead); ?>" class="round-link" aria-label="Read <?php echo esc_attr(get_the_title($lead)); ?>">↗</a></div></div></article>
<?php else : ?>
<article class="feature-lead"><div class="lead-content"><span class="feature-label lime">COMING SOON</span><h2>Something good is taking shape.</h2><p>Our first original guides are on their way.</p><a href="/about" class="magazine-button">Meet GameNews ↗</a></div></article>
<?php endif; ?>
<div class="feature-side">
<?php if ($secondary) : ?><article class="side-feature no-art"><div class="side-content"><span class="feature-label"><?php echo gn_is_released($secondary->ID) ? 'NOW RELEASED' : 'NEXT ON THE RADAR'; ?></span><h2><a href="<?php echo $href($secondary); ?>"><?php echo $t($secondary); ?></a></h2><a class="text-link" href="<?php echo $href($secondary); ?>">Read the feature <span aria-hidden="true">↗</span></a></div></article><?php endif; ?>
<?php if ($third) : ?><article class="side-comparison text-only"><div><span class="section-eyebrow"><?php echo gn_is_released($third->ID) ? 'NOW RELEASED' : 'COMING INTO FOCUS'; ?></span><h2><a href="<?php echo $href($third); ?>"><?php echo $t($third); ?></a></h2><a href="<?php echo $href($third); ?>" class="text-link">Explore the story ↗</a></div></article><?php endif; ?>
</div>
</section>
<?php if ($more) : ?><nav class="crawl-links" aria-label="More upcoming game articles"><?php foreach ($more as $p) : ?><a href="<?php echo $href($p); ?>"><?php echo esc_html(get_post_meta($p->ID, 'gn_seo_title', true) ?: get_the_title($p)); ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php if ($released) : ?><section class="released-stories" aria-labelledby="released-title"><div class="section-top"><div><p class="section-eyebrow">OUT NOW</p><h2 id="released-title">Recently released games.</h2></div><a href="/blog#recently-released" class="text-link">All released games ↗</a></div><div class="grid gap-8 sm:grid-cols-2">{{released}}</div></section><?php endif; ?>
<div class="reading-note"><span class="reading-note-icon" aria-hidden="true">✦</span><strong>A little context goes a long way.</strong><p>Original features. Clearly dated sources. Links to official store pages.</p><a href="/about">How we write ↗</a></div>
<section class="discovery-section"><div class="section-top"><div><p class="section-eyebrow">PICK A DIRECTION</p><h2>What brings you here?</h2></div><span class="section-aside">A good place to start.</span></div><div class="discovery-grid"><a href="/games" class="discovery-card violet"><span class="discovery-icon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M10 11h12c5 0 7 13 3 14-2 1-4-3-5-3h-8c-1 0-3 4-5 3-4-1-2-14 3-14Z" stroke="currentColor" stroke-width="1.8"></path><path d="M9 16h6m-3-3v6m9-4h.1m3 3h.1" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"></path></svg></span><span class="discovery-number">01</span><h3>Find your next game</h3><p>Explore the shortlist. Check the details. Pick your next adventure.</p><span class="discovery-arrow" aria-hidden="true">↗</span></a><a href="/blog" class="discovery-card orange"><span class="discovery-icon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M7 5h18v23H7zM12 11h8m-8 5h8m-8 5h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path></svg></span><span class="discovery-number">02</span><h3>See what’s coming</h3><p>Upcoming games, release dates, and the questions worth asking.</p><span class="discovery-arrow" aria-hidden="true">↗</span></a><a href="/news/gta-vi-release-watchlist" class="discovery-card teal"><span class="discovery-icon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="m19 4-10 14h7l-2 10 10-15h-7l2-9Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"></path></svg></span><span class="discovery-number">03</span><h3>Read the GTA VI brief</h3><p>Dated Rockstar sources for the November 19 console launch and the platforms listed.</p><span class="discovery-arrow" aria-hidden="true">↗</span></a></div></section>
<?php if ($app_story) : ?><section class="app-spotlight text-only"><div class="app-copy"><span class="feature-label soft">A LITTLE LESS FRUSTRATION</span><h2><?php echo $t($app_story); ?></h2><p><?php echo esc_html(get_the_excerpt($app_story)); ?></p><a href="<?php echo $href($app_story); ?>" class="magazine-button">Get the practical steps <span aria-hidden="true">↗</span></a><span class="research-note">Research-based guidance. No invented test results.</span></div></section><?php endif; ?>
<section class="journal-invitation"><div><p class="section-eyebrow">THERE’S MORE TO EXPLORE</p><h2>Follow your curiosity.</h2><p>Open official store pages, PC requirements and download links for games you can install now.</p></div><a href="/games" class="magazine-button">Browse games you can play now ↗</a></section>
</div>
<?php
$page = gn_cid(trim(ob_get_clean()), 'lcdefpme');
$page = str_replace(
	['{{gta}}', '{{games}}', '{{released}}'],
	[
		file_get_contents(get_theme_file_path('parts/gta-spotlight.html')),
		implode('', array_map('gn_app_card', $games)),
		implode('', array_map('gn_article_card', $released)),
	],
	$page
);
echo $page;

gn_json_ld([
	'@context' => 'https://schema.org',
	'@graph' => [
		['@type' => 'WebSite', '@id' => home_url('/#website'), 'url' => home_url('/'), 'name' => 'GameNews', 'description' => gn_seo_context()['description'], 'inLanguage' => 'en', 'publisher' => ['@id' => home_url('/#organization')]],
		['@type' => 'Organization', '@id' => home_url('/#organization'), 'name' => 'GameNews', 'url' => home_url('/'), 'founder' => ['@type' => 'Person', 'name' => gn_setting('owner')], 'logo' => ['@type' => 'ImageObject', 'url' => get_theme_file_uri('assets/favicon.svg')]],
		['@type' => 'WebPage', '@id' => home_url('/#webpage'), 'url' => home_url('/'), 'name' => gn_seo_context()['title'], 'description' => gn_seo_context()['description'], 'isPartOf' => ['@id' => home_url('/#website')], 'about' => ['@type' => 'VideoGame', 'name' => 'Grand Theft Auto VI'], 'inLanguage' => 'en'],
	],
]);
get_footer();
