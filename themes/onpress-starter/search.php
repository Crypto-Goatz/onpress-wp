<?php
/**
 * Template: Search Results
 */
get_header();
?>

<main class="onp-main" id="main">
	<div class="onp-wrap">
		<div class="onp-page-header">
			<h1 class="onp-page-header__title">Search: &ldquo;<?php echo esc_html(get_search_query()); ?>&rdquo;</h1>
			<p class="onp-page-header__desc"><?php printf(_n('%d result found', '%d results found', (int) $wp_query->found_posts, 'onpress-starter'), (int) $wp_query->found_posts); ?></p>
		</div>

		<?php if (have_posts()): ?>
		<div class="onp-cards">
			<?php while (have_posts()): the_post(); ?>
			<article class="onp-card">
				<?php if (has_post_thumbnail()): ?>
				<a href="<?php the_permalink(); ?>" class="onp-card__image">
					<?php the_post_thumbnail('onp-card'); ?>
				</a>
				<?php endif; ?>
				<div class="onp-card__body">
					<div class="onp-card__meta">
						<?php echo get_post_type_object(get_post_type())->labels->singular_name; ?>
						&middot; <time datetime="<?php echo get_the_date('c'); ?>"><?php echo get_the_date(); ?></time>
					</div>
					<h2 class="onp-card__title">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>
					<p class="onp-card__excerpt"><?php echo get_the_excerpt(); ?></p>
				</div>
			</article>
			<?php endwhile; ?>
		</div>

		<div class="onp-pagination">
			<?php the_posts_pagination(['prev_text' => '&larr;', 'next_text' => '&rarr;']); ?>
		</div>
		<?php else: ?>
		<div class="onp-content onp-content--narrow" style="text-align:center;padding:4rem 0">
			<h2>No results</h2>
			<p style="color:var(--onp-text-muted)">Try a different search term.</p>
			<?php get_search_form(); ?>
		</div>
		<?php endif; ?>
	</div>
</main>

<?php get_footer(); ?>
