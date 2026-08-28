<?php
/**
 * Template: Single Post
 */
get_header();
?>

<main class="onp-main" id="main">
	<div class="onp-wrap">
		<?php while (have_posts()): the_post(); ?>
		<article class="onp-content onp-content--narrow" id="post-<?php the_ID(); ?>">
			<div class="onp-page-header" style="text-align:left">
				<div class="onp-card__meta" style="margin-bottom:0.75rem">
					<time datetime="<?php echo get_the_date('c'); ?>"><?php echo get_the_date(); ?></time>
					<?php if (has_category()): ?> &middot; <?php the_category(', '); ?><?php endif; ?>
				</div>
				<h1 class="onp-page-header__title" style="text-align:left"><?php the_title(); ?></h1>
			</div>

			<?php if (has_post_thumbnail()): ?>
			<div style="margin-bottom:2rem">
				<?php the_post_thumbnail('large', ['style' => 'width:100%;border-radius:var(--onp-radius)']); ?>
			</div>
			<?php endif; ?>

			<div class="entry-content">
				<?php the_content(); ?>
			</div>

			<?php if (has_tag()): ?>
			<div style="margin-top:2rem;padding-top:1.5rem;border-top:1px solid var(--onp-border)">
				<span style="font-size:0.8125rem;font-weight:600;color:var(--onp-text-muted)">Tags: </span>
				<?php the_tags('', ', ', ''); ?>
			</div>
			<?php endif; ?>
		</article>

		<nav style="max-width:720px;margin:2rem auto;display:flex;justify-content:space-between;padding:1.5rem 0;border-top:1px solid var(--onp-border)">
			<div><?php previous_post_link('%link', '&larr; %title'); ?></div>
			<div><?php next_post_link('%link', '%title &rarr;'); ?></div>
		</nav>
		<?php endwhile; ?>
	</div>
</main>

<?php get_footer(); ?>
