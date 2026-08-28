<?php
/**
 * Template: Page
 */
get_header();
?>

<main class="onp-main" id="main">
	<div class="onp-wrap">
		<?php while (have_posts()): the_post(); ?>
		<div class="onp-page-header">
			<h1 class="onp-page-header__title"><?php the_title(); ?></h1>
		</div>
		<div class="onp-content onp-content--narrow entry-content">
			<?php the_content(); ?>
		</div>
		<?php endwhile; ?>
	</div>
</main>

<?php get_footer(); ?>
