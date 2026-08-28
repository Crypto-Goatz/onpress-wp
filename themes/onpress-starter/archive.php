<?php
/**
 * Template: Archive (category, tag, date, author)
 */
get_header();
?>

<main class="onp-main" id="main">
	<div class="onp-wrap">
		<div class="onp-page-header">
			<?php the_archive_title('<h1 class="onp-page-header__title">', '</h1>'); ?>
			<?php the_archive_description('<p class="onp-page-header__desc">', '</p>'); ?>
		</div>

		<?php if (have_posts()): ?>
		<div class="onp-cards">
			<?php while (have_posts()): the_post(); ?>
			<article class="onp-card" id="post-<?php the_ID(); ?>">
				<?php if (has_post_thumbnail()): ?>
				<a href="<?php the_permalink(); ?>" class="onp-card__image">
					<?php the_post_thumbnail('onp-card'); ?>
				</a>
				<?php endif; ?>
				<div class="onp-card__body">
					<div class="onp-card__meta">
						<time datetime="<?php echo get_the_date('c'); ?>"><?php echo get_the_date(); ?></time>
					</div>
					<h2 class="onp-card__title">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>
					<p class="onp-card__excerpt"><?php echo get_the_excerpt(); ?></p>
					<a href="<?php the_permalink(); ?>" class="onp-card__read-more">Read more &rarr;</a>
				</div>
			</article>
			<?php endwhile; ?>
		</div>

		<div class="onp-pagination">
			<?php the_posts_pagination(['prev_text' => '&larr;', 'next_text' => '&rarr;']); ?>
		</div>
		<?php else: ?>
		<div class="onp-content onp-content--narrow" style="text-align:center;padding:4rem 0">
			<h2>Nothing found</h2>
			<p style="color:var(--onp-text-muted)">No posts match this archive.</p>
		</div>
		<?php endif; ?>
	</div>
</main>

<?php get_footer(); ?>
