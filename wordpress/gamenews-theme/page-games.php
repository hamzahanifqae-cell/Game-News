<?php
/** /games: same markup as src/pages/games.astro. */
get_header();
$games = gn_games();
$heading = 'Popular PC games. Official downloads.';
?>
<section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
<?php gn_breadcrumbs([['label' => 'Popular games']]); ?>
<p class="editorial-kicker text-brand-700">Popular PC games</p><h1 class="mt-4 font-sans text-4xl tracking-tight sm:text-5xl"><?php echo esc_html($heading); ?></h1>
<p class="mt-4 max-w-2xl leading-7 text-ink-muted">Explore popular games, read the details, then download through the official Steam store. Each button clearly identifies where it takes you. Release-date coverage is separate: see the <a class="underline text-brand-700" href="/blog">upcoming games watchlist</a>, the <a class="underline text-brand-700" href="/news/gta-vi-release-watchlist">GTA VI console launch</a>, and the <a class="underline text-brand-700" href="/news/fable-watchlist">new Fable release date</a>. GTA V Enhanced on this page is a different, already released PC game.</p>
<div class="mt-8 border-y border-line py-4 text-sm text-ink-muted">Research-based guidance · No invented performance scores · Official sources only</div>
<h2 class="section-heading mb-7 mt-12">Popular PC picks</h2>
<p class="mb-7 max-w-3xl text-sm leading-6 text-ink-muted">Selected from <a class="underline" href="https://store.steampowered.com/charts/mostplayed/">Steam’s most-played chart</a>, checked 16 October 2026. This reflects player activity, not Google search volume; rankings change.</p>
<div class="grid gap-8 md:grid-cols-3"><?php foreach ($games as $game) { echo gn_app_card($game); } ?></div>
<p class="mt-8 text-xs leading-6 text-ink-muted">GameNews is not affiliated with these publishers and does not host the game files.</p>
</section>
<?php
gn_json_ld([
	'@context' => 'https://schema.org',
	'@type' => 'CollectionPage',
	'name' => $heading,
	'description' => gn_seo_context()['description'],
	'url' => home_url('/games'),
	'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => array_map(fn($g, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => get_the_title($g), 'url' => home_url(gn_path($g))], $games, array_keys($games))],
]);
get_footer();
