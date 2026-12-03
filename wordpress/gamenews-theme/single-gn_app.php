<?php
/** Game/app profile at /apps/{slug}: same markup as src/pages/apps/[slug].astro. */
get_header();
the_post();
$app = get_post();
$id = $app->ID;
$is_game = gn_meta($id, 'gn_app_category', 'games') === 'games';
$link = (string) gn_meta($id, 'gn_app_official_link');
$platforms = (array) gn_meta($id, 'gn_app_platforms', []);
$labels = array_map(fn($p) => GN_PLATFORM_LABELS[$p] ?? $p, $platforms);
$rows = array_filter([
	'Developer' => gn_meta($id, 'gn_app_developer'),
	'Current version' => gn_meta($id, 'gn_app_current_version'),
	'Last updated' => gn_meta($id, 'gn_app_last_updated') ? gn_format_date(gn_meta($id, 'gn_app_last_updated')) : '',
	'File size' => gn_meta($id, 'gn_app_file_size'),
	'Platforms' => implode(', ', $labels),
]);
$related = array_values(array_filter(gn_all_articles(), fn($p) => gn_meta($p->ID, 'gn_related_app') === $app->post_name));
?>
<article class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-14">
<?php gn_breadcrumbs([['label' => 'Popular Games', 'href' => '/games'], ['label' => get_the_title()]]); ?>
<a href="/games" class="text-xs font-medium text-ink-muted hover:text-brand-700">Games</a>
<h1 class="mt-2 font-sans text-3xl font-bold tracking-tight text-ink sm:text-4xl"><?php the_title(); ?></h1>
<p class="mt-3 text-ink-muted"><?php echo esc_html(get_the_excerpt()); ?></p>
<?php if ($is_game) : ?><div class="mt-6"><a href="<?php echo esc_url($link); ?>" target="_blank" rel="noopener noreferrer" class="btn-primary">Open the official Steam page for <?php the_title(); ?> <span aria-hidden="true">↗</span><span class="sr-only"> (opens the official store in a new tab)</span></a><p class="mt-2 text-xs text-ink-muted">Opens the official Steam page. Installation is handled by Steam; GameNews does not host game files.</p></div><?php endif; ?>
<?php if (has_post_thumbnail()) : ?><figure class="mt-7"><?php echo gn_cover_img($app, 'gn-cover', 'aspect-[16/10] w-full rounded-sm bg-surface object-contain'); ?></figure><?php endif; ?>
<?php if ($is_game) : ?>
<div class="prose-article mt-8"><h2>Platforms and editions</h2><p>Steam’s app details, checked 23 November 2026, list these PC platforms for <?php the_title(); ?>: <?php echo esc_html($labels ? implode(', ', $labels) : 'see the Steam page'); ?>.</p><p>Editions, bundles, and add-ons are purchase options on that Steam page. Compare the exact product title before you pay. This profile does not quote a price, and a console edition is not the same as this PC listing.</p><h2>How to check system requirements</h2><ol><li>Open the official Steam page linked above.</li><li>Find the system requirements for the edition you intend to install.</li><li>Compare your operating system, processor, memory, graphics, and free storage with the minimum and recommended columns.</li><li>Treat a minimum listing as the publisher’s floor, not a promise of a particular frame rate.</li></ol></div>
<?php endif; ?>
<div class="mt-8"><div class="rounded-xl border border-line bg-white p-5 sm:p-6"><h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-ink-muted">Specifications</h2>
<?php if ($rows) : ?><dl class="grid grid-cols-1 gap-3 sm:grid-cols-2"><?php foreach ($rows as $label => $value) : ?><div class="flex flex-col gap-0.5 border-b border-line pb-2 sm:border-0 sm:pb-0"><dt class="text-xs font-medium text-ink-muted"><?php echo esc_html($label); ?></dt><dd class="text-sm font-medium text-ink"><?php echo esc_html($value); ?></dd></div><?php endforeach; ?></dl>
<?php else : ?><p class="text-sm text-ink-muted">No specifications published for this app yet.</p><?php endif; ?>
<?php if ($link) : ?><a href="<?php echo esc_url($link); ?>" rel="nofollow noopener noreferrer" target="_blank" class="btn-primary mt-5 w-full sm:w-auto"><?php echo $is_game ? 'Check system requirements on Steam' : 'Visit official page'; ?><span class="sr-only">(opens in a new tab)</span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"></path></svg></a>
<?php else : ?><a href="/in-progress" class="btn-secondary mt-5">Official link coming soon</a><?php endif; ?>
<p class="mt-2 text-xs text-ink-muted">Links to the official app store or developer site. Specifications are as reported there and may change without notice.</p></div></div>
<div class="prose-article mt-8"><article><?php the_content(); ?></article></div>
<?php if ($related) : ?><div class="mt-12 border-t border-line pt-10"><h2 class="mb-5 text-xl font-semibold text-ink">Related articles</h2><div class="grid gap-6 sm:grid-cols-2"><?php foreach ($related as $r) { echo gn_article_card($r); } ?></div></div><?php endif; ?>
</article>
<?php
gn_json_ld(array_filter([
	'@context' => 'https://schema.org',
	'@type' => $is_game ? 'VideoGame' : 'SoftwareApplication',
	'name' => get_the_title(),
	'description' => get_the_excerpt(),
	'author' => gn_meta($id, 'gn_app_developer') ? ['@type' => 'Organization', 'name' => gn_meta($id, 'gn_app_developer')] : null,
	'gamePlatform' => $is_game ? 'PC' : null,
	'applicationCategory' => $is_game ? 'Game' : 'Utilities',
	'operatingSystem' => $is_game ? null : implode(', ', $platforms),
	'url' => home_url(gn_path($app)),
	'sameAs' => $link,
]));
get_footer();
