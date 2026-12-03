<?php
/**
 * Article page: same layout as ArticleDetail.astro. Phones and tablets get one column; from 1024px
 * the article sits next to the sidebar; from 1280px a sticky contents list is added on the left.
 */

get_header();
the_post();
$post = get_post();
$id = $post->ID;
$type = gn_article_type($id);
$released = gn_is_released($id);
$updated = gn_updated_date($post);
$published = gn_publish_date($post);
$trailer = gn_trailer($id);

ob_start();
the_content();
$body = ob_get_clean();
$sections = gn_content_sections($body);
$has_timeline = (bool) array_filter($sections, fn($s) => preg_match('/^timeline$/i', $s['text']));

$section = $type === 'news'
	? ['label' => $released ? 'Game news' : 'Upcoming games', 'href' => '/blog']
	: ['label' => ucfirst(GN_TYPE_PATHS[$type]), 'href' => '/' . GN_TYPE_PATHS[$type]];
$related_app = gn_meta($id, 'gn_related_app') ? get_page_by_path(gn_meta($id, 'gn_related_app'), OBJECT, 'gn_app') : null;
$related = array_slice(array_values(array_filter(gn_all_articles(), fn($p) => $p->ID !== $id)), 0, 3);
$seo = gn_seo_context();
?>
<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-14 lg:grid lg:max-w-6xl lg:grid-cols-[minmax(0,1fr)_280px] lg:gap-10 xl:max-w-[80rem] xl:grid-cols-[190px_minmax(0,1fr)_280px]">
<div class="hidden xl:block"><?php echo gn_toc_rail($sections); ?></div>
<div class="min-w-0">
<?php gn_breadcrumbs([$section, ['label' => get_the_title()]]); ?>
<article>
	<div class="flex items-center gap-2"><?php echo gn_type_badge($type, $released); ?><a href="/blog" class="text-xs font-medium text-ink-muted hover:text-brand-700">Games</a></div>
	<h1 class="mt-3 font-sans text-3xl font-bold leading-[1.12] tracking-tight text-ink sm:text-5xl"><?php the_title(); ?></h1>
	<div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-muted">
		<span>By <a href="/about" class="font-medium text-ink hover:text-brand-700">GameNews</a></span>
		<time datetime="<?php echo esc_attr($published->format('Y-m-d\TH:i:s.v\Z')); ?>"><?php echo esc_html(gn_format_date($published)); ?></time>
		<?php if ($updated) : ?><span>· Updated <?php echo esc_html(gn_format_date($updated)); ?></span><?php endif; ?>
	</div>
	<?php
	if ($trailer) {
		echo gn_trailer_embed($trailer);
	}
	if (has_post_thumbnail()) :
		$credit = gn_meta($id, 'gn_cover_credit');
		$source = gn_meta($id, 'gn_cover_source');
		?>
	<figure class="mt-7"><?php echo gn_cover_img($post, 'gn-cover', 'aspect-[16/10] w-full rounded-sm bg-surface object-contain', ['sizes' => '(min-width: 768px) 720px, 100vw', 'loading' => 'eager']); ?>
		<?php if ($credit) : ?><figcaption class="mt-2 text-xs leading-5 text-ink-muted"><?php echo esc_html($credit); ?><?php if ($source) : ?> · <a href="<?php echo esc_url($source); ?>" target="_blank" rel="noopener noreferrer" class="underline">Image source</a><?php endif; ?></figcaption><?php endif; ?>
	</figure>
	<?php endif; ?>
	<?php if ($related_app) : ?>
	<div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-y border-line py-5"><div><p class="text-xs font-medium uppercase tracking-wide text-ink-muted">App info</p><p class="font-semibold text-ink"><?php echo esc_html(get_the_title($related_app)); ?></p></div><a href="<?php echo esc_url(gn_path($related_app)); ?>" class="btn-secondary shrink-0">View app info</a></div>
	<?php endif; ?>
	<div class="mt-8">
		<?php echo gn_toc_inline($sections); ?>
		<div class="prose-article" id="article-body"><article><?php echo $body; // Rendered post content. ?></article></div>
	</div>
	<?php
	if ($type === 'news' && !$has_timeline) {
		echo gn_date_history($post);
	}
	$steam = array_filter(array_map('intval', (array) gn_meta($id, 'gn_steam_app_ids', [])));
	if ($steam) {
		echo gn_steam_widgets($steam);
	}
	// Live Steam store check, for the watched games that have one (SteamWatch.astro).
	$watch_part = get_theme_file_path('parts/steam-watch-' . implode('-', $steam) . '.html');
	if ($steam && file_exists($watch_part)) {
		echo file_get_contents($watch_part); // Static markup carried over from the Astro build; the script refreshes it from Steam.
		add_action('wp_footer', fn() => printf('<script type="module" src="%s"></script>', esc_url(gn_asset('assets/js/SteamWatch.astro_astro_type_script_index_0_lang.CUTsb8X7.js'))), 21);
	}
	echo gn_native_ad();
	?>
	<div class="mt-10 flex items-center gap-3 border-t border-line pt-6"><div><p class="font-semibold text-ink">GameNews</p><p class="text-sm text-ink-muted">AI-assisted editorial research for GameNews. These guides are based on linked publisher documentation and clearly separate published facts from our analysis. No hands-on testing is claimed.</p></div></div>
</article>
<?php if ($related) : ?>
<div class="mt-14 border-t border-line pt-10"><h2 class="mb-5 section-heading text-ink">Related reading</h2><div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3"><?php foreach ($related as $r) { echo gn_article_card($r); } ?></div></div>
<?php endif; ?>
</div>
<?php echo gn_article_sidebar($id); ?>
</div>
<?php
gn_json_ld(array_filter([
	'@context' => 'https://schema.org',
	'@type' => $type === 'news' ? 'NewsArticle' : 'Article',
	'headline' => get_the_title(),
	'description' => get_the_excerpt(),
	'datePublished' => $published->format('Y-m-d\TH:i:s.v\Z'),
	'dateModified' => $updated ? $updated->format('Y-m-d\TH:i:s.v\Z') : null,
	'image' => $seo['image'] ? [$seo['image']['url']] : null,
	'author' => ['@type' => 'Organization', 'name' => 'GameNews', 'url' => home_url('/about')],
	'mainEntityOfPage' => home_url(gn_path($post)),
	'inLanguage' => 'en',
	'publisher' => ['@type' => 'Organization', 'name' => 'GameNews', 'url' => home_url('/')],
]));
get_footer();
