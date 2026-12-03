<?php
/** Fallback list (search results, archives): article cards in the site's grid. */
get_header();
?>
<div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
	<h1 class="font-sans text-3xl font-bold tracking-tight text-ink sm:text-4xl"><?php echo is_search() ? esc_html(sprintf('Search results for “%s”', get_search_query())) : esc_html(wp_strip_all_tags(get_the_archive_title())); ?></h1>
	<?php if (have_posts()) : ?>
	<div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3"><?php while (have_posts()) { the_post(); echo get_post_type() === 'post' ? gn_article_card(get_post()) : sprintf('<article class="story-card"><h3 class="font-serif text-2xl font-medium leading-[1.2] tracking-tight text-ink"><a href="%s" class="hover:text-brand-700">%s</a></h3><p class="mt-3 text-[15px] leading-relaxed text-ink-muted">%s</p></article>', esc_url(gn_path(get_post())), esc_html(get_the_title()), esc_html(get_the_excerpt())); } ?></div>
	<div class="mt-10"><?php the_posts_pagination(); ?></div>
	<?php else : ?>
	<p class="mt-6 text-ink-muted">No matches. Try a different name or fewer words.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
