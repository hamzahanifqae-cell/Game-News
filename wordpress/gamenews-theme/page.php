<?php
/** Text pages (About, Contact, Privacy, Terms): same markup as their Astro pages. */
get_header();
the_post();
$note = get_post_meta(get_the_ID(), 'gn_page_note', true);
?>
<article class="mx-auto max-w-2xl px-4 py-12 sm:px-6 sm:py-16"><h1 class="font-sans text-3xl font-bold tracking-tight text-ink sm:text-4xl"><?php the_title(); ?></h1><?php if ($note) : ?><p class="mt-2 text-sm text-ink-muted"><?php echo esc_html($note); ?></p><?php endif; ?><div class="prose-article mt-6"><?php the_content(); ?></div></article>
<?php
get_footer();
