<?php
/**
 * Template Name: PC requirements
 *
 * /pc-requirements: same page as src/pages/pc-requirements.astro. Specs come from the Steam
 * snapshot in the GameNews Core plugin (Steam's own wording); release dates and links come from
 * the matching article.
 */
get_header();

$specs = gn_pc_requirements();
$rows = $specs['rows'];
$with = $specs['with'];
$without = $specs['without'];
$checked = $specs['checked'];

$release_label = function (WP_Post $p): string {
	$date = gn_release_date($p->ID);
	if (gn_is_released($p->ID) && $date) {
		return 'Out ' . gn_format_date($date, true);
	}
	return $date ? gn_format_date($date, true) : (string) gn_meta($p->ID, 'gn_release_window', 'To be announced');
};
// Steam separates alternatives with " | " or " / "; show them as "or" for reading.
$readable = fn($v) => $v ? preg_replace('/\s*\|\s*/', ' or ', $v) : '';
$gb = function ($v): float {
	return preg_match('/(\d+(?:\.\d+)?)\s*GB/i', (string) $v, $m) ? (float) $m[1] : NAN;
};
$min = fn($r, $k) => $r['spec']['minimum'][$k] ?? '';

$storage_sorted = array_values(array_filter($with, fn($r) => !is_nan($gb($min($r, 'storage')))));
usort($storage_sorted, fn($a, $b) => $gb($min($b, 'storage')) <=> $gb($min($a, 'storage')));
$largest = $storage_sorted[0] ?? null;
$smallest = $storage_sorted ? $storage_sorted[count($storage_sorted) - 1] : null;
$sixteen = array_values(array_filter($with, fn($r) => $gb($min($r, 'memory')) >= 16));
// Only where Steam says an SSD is required at minimum, not merely recommended.
$ssd = array_values(array_filter($with, fn($r) => preg_match('/ssd[^.;|]*required|required[^.;|]*ssd/i', $min($r, 'notes') . ' ' . $min($r, 'storage'))));
$win11 = array_values(array_filter($with, fn($r) => preg_match('/windows 11/i', $min($r, 'os')) && !preg_match('/windows 10/i', $min($r, 'os'))));
$names = fn(array $list) => esc_html(implode(', ', array_map(fn($r) => $r['spec']['name'], $list)));
$strip_space = fn($v) => preg_replace('/ available space/i', '', (string) $v);
$heading = 'Upcoming PC game system requirements, compared.';

ob_start();
?>
<div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:grid lg:grid-cols-[minmax(0,1fr)_160px] lg:gap-10">
<section class="min-w-0">
{{breadcrumbs}}
<p class="editorial-kicker text-brand-700">Will my PC run it?</p>
<h1 class="mt-4 text-4xl font-bold tracking-tight sm:text-5xl"><?php echo esc_html($heading); ?></h1>
<p class="mt-4 max-w-2xl leading-7 text-ink-muted">The minimum and recommended specs that each publisher lists on Steam, side by side, in release order. The wording is Steam's own; we only put it in one table. A minimum spec is what the publisher says the game needs to start and run, not a frame-rate promise. Specs checked on Steam on <strong class="text-ink"><?php echo esc_html(gn_format_date($checked)); ?></strong>.</p>
<p class="mt-3 max-w-2xl text-sm leading-6 text-ink-muted">Release dates for every game: <a class="underline text-brand-700" href="/blog">PC release calendar</a>.</p>
<h2 class="mt-10 text-2xl font-semibold tracking-tight text-ink">At a glance</h2>
<ul class="mt-4 max-w-2xl list-disc space-y-2 pl-5 leading-7">
<li><strong><?php echo count($with); ?> of <?php echo count($rows); ?></strong> games we cover have published PC specs on Steam. The other <?php echo count($without); ?> don't list a processor, memory or graphics card yet.</li>
<?php if ($largest && $smallest) : ?><li><strong>Storage:</strong> from <?php echo esc_html($strip_space($min($smallest, 'storage'))); ?> (<?php echo esc_html($smallest['spec']['name']); ?>) to <?php echo esc_html($strip_space($min($largest, 'storage'))); ?> (<?php echo esc_html($largest['spec']['name']); ?>).</li><?php endif; ?>
<?php if ($sixteen) : ?><li><strong>16 GB of RAM even at minimum:</strong> <?php echo $names($sixteen); ?>.</li><?php endif; ?>
<?php if ($ssd) : ?><li><strong>SSD required:</strong> <?php echo $names($ssd); ?>.</li><?php endif; ?>
<?php if ($win11) : ?><li><strong>Windows 11 only:</strong> <?php echo $names($win11); ?>.</li><?php endif; ?>
</ul>
<h2 id="compare" class="mt-12 text-2xl font-semibold tracking-tight text-ink">Minimum and recommended specs</h2>
<table class="specs mt-5"><thead><tr><th scope="col">Game</th><th scope="col">Minimum</th><th scope="col">Recommended</th></tr></thead><tbody>
<?php foreach ($with as $r) : $spec = $r['spec']; ?>
<tr><th scope="row" class="game"><a href="<?php echo esc_url(gn_path($r['post'])); ?>"><?php echo esc_html($spec['name']); ?></a><span class="release"><?php echo esc_html($release_label($r['post'])); ?></span><?php if (!empty($spec['minimum']['storage'])) : ?><span class="meta"><?php echo esc_html($strip_space($spec['minimum']['storage'])); ?> storage</span><?php endif; ?><?php if (!empty($spec['minimum']['os'])) : ?><span class="meta"><?php echo esc_html($readable($spec['minimum']['os'])); ?></span><?php endif; ?></th>
<?php foreach ([$spec['minimum'] ?? null, $spec['recommended'] ?? null] as $i => $tier) : ?>
<td class="tier"><span class="tier-label"><?php echo $i === 0 ? 'Minimum' : 'Recommended'; ?></span><?php if ($tier) : ?><dl><?php foreach (['graphics' => 'Graphics', 'processor' => 'Processor', 'memory' => 'Memory', 'notes' => 'Notes'] as $key => $label) : if (empty($tier[$key])) { continue; } ?><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($key === 'memory' ? $tier[$key] : $readable($tier[$key])); ?></dd><?php endforeach; ?></dl><?php else : ?><p class="none">Not listed on Steam</p><?php endif; ?></td>
<?php endforeach; ?>
</tr>
<?php endforeach; ?>
</tbody></table>
<?php if ($without) : ?>
<section class="mt-12" aria-labelledby="not-published"><h2 id="not-published" class="text-2xl font-semibold tracking-tight text-ink">Specs not published yet</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">For these games Steam lists "TBD", only an operating system, or only "requires a 64-bit processor and operating system". We add them to the table as soon as the publisher posts real numbers.</p><ul class="mt-5 grid gap-x-8 gap-y-2 sm:grid-cols-2 leading-7"><?php foreach ($without as $r) : ?><li><a class="font-semibold text-brand-700 underline" href="<?php echo esc_url(gn_path($r['post'])); ?>"><?php echo esc_html($r['spec']['name']); ?></a> <span class="text-sm text-ink-muted">— <?php echo esc_html($release_label($r['post'])); ?></span></li><?php endforeach; ?></ul></section>
<?php endif; ?>
<section class="mt-12 max-w-2xl" aria-labelledby="method"><h2 id="method" class="text-xl font-semibold tracking-tight text-ink">How this table is made</h2><p class="mt-3 leading-7 text-ink-muted">We read each game's official Steam store listing and copy its minimum and recommended specs without changing them. We don't rank graphics cards or guess frame rates. If a publisher updates its listing, the next check updates this page. Each game's article has the full spec table, the release date and the sources.</p></section>
</section>
{{sidebar}}
</div>
<?php
$page = gn_cid(trim(ob_get_clean()), 'npyhfipr');
ob_start();
gn_breadcrumbs([['label' => 'Upcoming games', 'href' => '/blog'], ['label' => 'PC requirements']]);
echo str_replace(['{{breadcrumbs}}', '{{sidebar}}'], [ob_get_clean(), gn_ad_sidebar()], $page);

gn_json_ld([
	'@context' => 'https://schema.org',
	'@type' => 'CollectionPage',
	'name' => $heading,
	'description' => gn_seo_context()['description'],
	'url' => home_url('/pc-requirements'),
	'dateModified' => $checked->format('Y-m-d\TH:i:s.v\Z'),
	'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => array_map(fn($r, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $r['spec']['name'], 'url' => home_url(gn_path($r['post']))], $with, array_keys($with))],
]);
get_footer();
